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

        return view('journal.public.news-index', compact('rows', 'type'));
    }

    public function newsShow(string $slug)
    {
        $row = JournalNewsItem::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return view('journal.public.news-show', compact('row'));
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
