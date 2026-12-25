<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalManuscript;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PublicArticleController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function search(Request $request)
    {
        return view('journal.public.search');
    }

    public function show(string $slug)
    {
        $row = JournalManuscript::query()
            ->with(['subject.discipline', 'discipline', 'author', 'issue'])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        if (function_exists('journal_can_open_locked') && ! journal_can_open_locked($row)) {
            return journal_locked_login_redirect();
        }

        $row->increment('view_count');

        $banner = null;
        if (function_exists('resolve_public_page_by_path')) {
            $page = resolve_public_page_by_path('journal');
            if ($page) {
                $page->load('sections');
                $banner = $page->sections->first(function ($section) {
                    $decoded = is_string($section->data) ? json_decode($section->data, true) : $section->data;
                    $section->data = is_array($decoded) ? $decoded : [];
                    $type = $section->section_type ?: ($section->data['section_type'] ?? '');

                    return in_array($type, ['banner', 'hero-banner'], true);
                });
            }
        }

        return view('journal.public.article', compact('row', 'banner'));
    }

    public function downloadPdf(string $slug)
    {
        remember_path_auth_prefix('journal');

        if (! Auth::check()) {
            return redirect()
                ->guest(path_login_url('journal'))
                ->with('status', 'Journals are free to browse. Sign in or register to download PDFs.');
        }

        $row = JournalManuscript::query()
            ->with(['subject'])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        if (function_exists('journal_can_open_locked') && ! journal_can_open_locked($row)) {
            return journal_locked_login_redirect();
        }

        $rel = ltrim(str_replace('\\', '/', (string) $row->pdf_path), '/');
        if ($rel === '') {
            abort(404, 'PDF not available.');
        }

        $full = public_path($rel);
        if (! is_file($full)) {
            abort(404, 'PDF file missing.');
        }

        return response()->download($full, basename($full));
    }
}
