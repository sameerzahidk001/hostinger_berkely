<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalManuscript;
use App\Models\JournalNewsItem;
use App\Models\JournalPolicy;
use App\Models\JournalSubject;
use App\Services\JournalSetupService;
use Illuminate\Support\Facades\Auth;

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
        $subjects = JournalSubject::query()->where('is_active', true)->orderBy('name')->get();
        $recent = JournalManuscript::query()
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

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

        return view('journal.public.journals', compact('subjects', 'recent', 'page'));
    }

    public function publish()
    {
        $published = JournalManuscript::query()
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15);

        $canSubmit = Auth::check();
        $submitUrl = $canSubmit
            ? route('journal.manuscripts.create')
            : path_register_url('journal');

        return view('journal.public.publish', compact('published', 'canSubmit', 'submitUrl'));
    }

    public function newsIndex()
    {
        $type = request('type');
        if (! in_array($type, ['news', 'event'], true)) {
            $type = '';
        }

        $rows = JournalNewsItem::query()
            ->where('is_published', true)
            ->when($type !== '', fn ($query) => $query->where('type', $type))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $cmsSections = $this->journalPageSections('journal/news-events');
        $hasCmsBanner = $cmsSections->contains(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });

        return view('journal.public.news-index', compact('rows', 'type', 'cmsSections', 'hasCmsBanner'));
    }

    public function newsShow(string $slug)
    {
        $row = JournalNewsItem::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $banner = $this->journalPageSections('journal/news-events')->first(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });

        return view('journal.public.news-show', compact('row', 'banner'));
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
