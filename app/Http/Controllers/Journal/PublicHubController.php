<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalDiscipline;
use App\Models\JournalIssue;
use App\Models\JournalManuscript;
use App\Models\JournalNewsItem;
use App\Models\JournalPolicy;
use App\Models\JournalSubject;
use App\Models\JournalSubSubject;
use App\Services\JournalSearchService;
use App\Services\JournalSetupService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class PublicHubController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
        JournalNewsItem::ensureTable();
        JournalPolicy::ensureTable();
    }

    public function journals()
    {
        $search = app(JournalSearchService::class)->results(request());
        $disciplineId = $search['disciplineId'] ?? request('discipline_id');
        $subjectId = $search['subjectId'] ?? request('subject_id');
        $subSubjectId = $search['subSubjectId'] ?? request('sub_subject_id');

        $disciplines = JournalDiscipline::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        $subjectsQuery = JournalSubject::query()->where('is_active', true)->orderBy('name');
        if (Schema::hasTable('journal_disciplines')) {
            $subjectsQuery->with('discipline');
        }
        if ($disciplineId && Schema::hasColumn('journal_subjects', 'discipline_id')) {
            $subjectsQuery->where('discipline_id', (int) $disciplineId);
        }
        $subjects = $subjectsQuery->get();

        $subSubjects = collect();
        if ($subjectId && class_exists(JournalSubSubject::class) && JournalSubSubject::ensureTable()) {
            $subSubjects = JournalSubSubject::query()
                ->where('is_active', true)
                ->where('subject_id', (int) $subjectId)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->with('subject')
                ->get();
        }

        $recent = $search['articles'];
        $hasArticleFilter = trim((string) ($search['q'] ?? '')) !== ''
            || trim((string) ($search['doi'] ?? '')) !== ''
            || ! empty($disciplineId)
            || ! empty($subjectId)
            || ! empty($subSubjectId)
            || ! empty($search['from'])
            || ! empty($search['to']);

        $page = function_exists('resolve_public_page_by_path')
            ? resolve_public_page_by_path('journal/journals')
            : null;
        if ($page) {
            $page->load('sections');
            foreach ($page->sections as $section) {
                $decoded = is_string($section->data) ? json_decode($section->data, true) : $section->data;
                $section->data = is_array($decoded) ? $decoded : [];
                if (empty($section->section_type)) {
                    $section->section_type = $section->data['section_type'] ?? null;
                }
            }
        }

        return view('journal.public.journals', compact(
            'subjects',
            'recent',
            'page',
            'disciplines',
            'subSubjects',
            'disciplineId',
            'subjectId',
            'subSubjectId',
            'hasArticleFilter'
        ));
    }

    public function journalShow(string $slug)
    {
        JournalSubject::ensureTable();
        $journal = JournalSubject::query()
            ->with('discipline')
            ->where('is_active', true)
            ->where(function ($query) use ($slug) {
                $query->where('slug', $slug);
                if (ctype_digit($slug)) {
                    $query->orWhere('id', (int) $slug);
                }
            })
            ->firstOrFail();

        $articles = JournalManuscript::query()
            ->with(['subject.discipline', 'discipline', 'author'])
            ->where('status', 'published')
            ->where('subject_id', $journal->id)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12);

        $banner = $this->withJournalBannerImage($this->journalPageSections('journal'))->first(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });
        $subSubjects = collect();
        try {
            JournalSubSubject::ensureTable();
            $subSubjects = JournalSubSubject::query()
                ->where('subject_id', $journal->id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        } catch (\Throwable $e) {
            $subSubjects = collect();
        }

        return view('journal.public.journal-show', compact('journal', 'articles', 'banner', 'subSubjects'));
    }

    public function issueShow(string $id)
    {
        JournalIssue::ensureTable();
        $issue = JournalIssue::query()->findOrFail($id);

        $articles = JournalManuscript::query()
            ->with(['subject.discipline', 'discipline', 'author'])
            ->where('status', 'published')
            ->when(
                Schema::hasColumn('journal_manuscripts', 'issue_id'),
                fn ($query) => $query->where('issue_id', $issue->id),
                fn ($query) => $query->whereRaw('1 = 0')
            )
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12);

        $banner = $this->withJournalBannerImage($this->journalPageSections('journal'))->first(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });

        return view('journal.public.issue-show', compact('issue', 'articles', 'banner'));
    }

    public function publish()
    {
        $published = JournalManuscript::query()
            ->with(['author'])
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15);

        $canSubmit = Auth::check();
        $submitUrl = $canSubmit
            ? route('journal.manuscripts.create')
            : path_register_url('journal');

        $cmsSections = $this->withJournalBannerImage($this->journalPageSections('journal/publish'));
        $hasCmsBanner = $cmsSections->contains(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });
        $hasPublishCard = $cmsSections->contains(function ($section) {
            return ($section->section_type ?? '') === 'journal-publish';
        });
        $hasPackageCard = $cmsSections->contains(function ($section) {
            return ($section->section_type ?? '') === 'journal-publishing-packages';
        });

        return view('journal.public.publish', compact('published', 'canSubmit', 'submitUrl', 'cmsSections', 'hasCmsBanner', 'hasPublishCard', 'hasPackageCard'));
    }

    public function newsIndex()
    {
        $type = request('type');
        if (! in_array($type, ['news', 'event'], true)) {
            $type = '';
        }
        $q = trim((string) request('q', ''));
        $from = request('from');
        $to = request('to');

        $rows = JournalNewsItem::query()
            ->where('is_published', true)
            ->when($type !== '', fn ($query) => $query->where('type', $type))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('title', 'like', '%' . $q . '%')
                        ->orWhere('body', 'like', '%' . $q . '%');
                });
            })
            ->when($from, fn ($query) => $query->whereDate('published_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('published_at', '<=', $to))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $cmsSections = $this->withJournalBannerImage($this->journalPageSections('journal/news-events'));
        $hasCmsBanner = $cmsSections->contains(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });

        return view('journal.public.news-index', compact('rows', 'type', 'q', 'from', 'to', 'cmsSections', 'hasCmsBanner'));
    }

    public function newsShow(string $slug)
    {
        $row = JournalNewsItem::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $banner = $this->withJournalBannerImage($this->journalPageSections('journal/news-events'))->first(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });

        return view('journal.public.news-show', compact('row', 'banner'));
    }

    private function withJournalBannerImage($sections)
    {
        $sections = collect($sections);
        $needsImage = $sections->contains(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true)
                && ! $this->sectionHasBannerImage($section);
        });
        if (! $needsImage) {
            return $sections;
        }

        $hubImage = $this->journalHubBannerImage();
        if ($hubImage === null) {
            return $sections;
        }

        return $sections->map(function ($section) use ($hubImage) {
            if (! in_array($section->section_type ?? '', ['banner', 'hero-banner'], true) || $this->sectionHasBannerImage($section)) {
                return $section;
            }
            $data = is_array($section->data) ? $section->data : [];
            $data['image'] = $hubImage;
            $section->data = $data;

            return $section;
        })->values();
    }

    private function sectionHasBannerImage($section): bool
    {
        $image = cms_banner_image_url($section);
        if (! is_string($image) || trim($image) === '') {
            return false;
        }
        if (function_exists('displayable_media_url')) {
            $data = is_array($section->data ?? null) ? $section->data : [];

            return displayable_media_url($data['image'] ?? $data['banner_image'] ?? $data['background_image'] ?? null) !== null;
        }

        return true;
    }

    private function journalHubBannerImage(): ?string
    {
        $hubBanner = $this->journalPageSections('journal')->first(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });
        if (! $hubBanner || ! $this->sectionHasBannerImage($hubBanner)) {
            return null;
        }
        $data = is_array($hubBanner->data) ? $hubBanner->data : [];
        $image = $data['image'] ?? $data['banner_image'] ?? $data['background_image'] ?? null;

        return is_string($image) && trim($image) !== '' ? $image : null;
    }

    private function journalPageSections(string $path)
    {
        if (! function_exists('resolve_public_page_by_path')) {
            return collect();
        }

        $page = resolve_public_page_by_path($path);
        if (! $page) {
            return collect();
        }

        $page->load('sections');

        return $page->sections->map(function ($section) {
            $decoded = is_string($section->data) ? json_decode($section->data, true) : $section->data;
            $section->data = is_array($decoded) ? $decoded : [];
            if (empty($section->section_type)) {
                $section->section_type = $section->data['section_type'] ?? null;
            }
            if (! empty($section->section_type) && is_string($section->section_type) && function_exists('normalize_section_type_key')) {
                $section->section_type = normalize_section_type_key($section->section_type) ?? $section->section_type;
            }

            return $section;
        })->values();
    }

    public function policies()
    {
        $rows = JournalPolicy::query()
            ->where('is_published', true)
            ->orderBy('title')
            ->get();

        return view('journal.public.policies', compact('rows'));
    }
}
