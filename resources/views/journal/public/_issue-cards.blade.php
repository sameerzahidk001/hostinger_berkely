@php
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $heading = trim((string) ($cardConfig['title'] ?? 'Journal issues'));
    $cardIntro = trim((string) ($cardConfig['description'] ?? ''));
    $issues = collect();
    try {
        if (class_exists(\App\Models\JournalIssue::class) && \App\Models\JournalIssue::ensureTable()) {
            $issueQuery = \App\Models\JournalIssue::query()
                ->orderByDesc('is_current')
                ->orderByDesc('published_at')
                ->orderByDesc('id');
            if (\Illuminate\Support\Facades\Schema::hasTable('journal_manuscripts') && \Illuminate\Support\Facades\Schema::hasColumn('journal_manuscripts', 'issue_id')) {
                $issueQuery->withCount(['manuscripts as published_count' => function ($query) {
                    $query->where('status', 'published');
                }]);
            }
            $issues = $issueQuery->get();
        }
    } catch (\Throwable $e) {
        $issues = collect();
    }
@endphp
<style>
    .journal-issue-shell { width:100%; box-sizing:border-box; padding:8px 0 28px; }
    .journal-issue-shell h2 { margin:0 0 8px; color:#000435; font-size:26px; }
    .journal-issue-intro { margin:0 0 18px; color:#4b5563; }
    .journal-issue-grid {
        display:grid;
        grid-template-columns:1fr;
        gap:16px;
    }
    @media (min-width: 700px) {
        .journal-issue-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1100px) {
        .journal-issue-grid { grid-template-columns:repeat(3, minmax(0, 1fr)); }
    }
    .journal-issue-card {
        display:flex;
        flex-direction:column;
        gap:8px;
        background:#fff;
        border:1px solid #e5e7eb;
        border-radius:16px;
        box-shadow:0 10px 28px rgba(0,4,53,0.08);
        padding:20px 18px;
        text-decoration:none;
        color:#000435;
        min-height:148px;
        box-sizing:border-box;
    }
    .journal-issue-card.is-current {
        border-color:#c9a227;
        box-shadow:0 12px 30px rgba(201,162,39,0.18);
    }
    .journal-issue-kicker {
        color:#1c5fb8;
        font-size:13px;
        font-weight:700;
        letter-spacing:0.02em;
    }
    .journal-issue-title {
        font-size:20px;
        line-height:1.3;
        color:#000435;
    }
    .journal-issue-meta,
    .journal-issue-desc,
    .journal-issue-count {
        color:#4b5563;
        font-size:14px;
        font-weight:500;
        line-height:1.45;
    }
    .journal-issue-count { margin-top:auto; color:#000435; }
</style>
<section class="journal-issue-shell" aria-label="Journal issues">
    @if($heading !== '')
        <h2>{{ $heading }}</h2>
    @endif
    @if($cardIntro !== '')
        <div class="journal-issue-intro">{!! function_exists('render_cms_html') ? render_cms_html($cardIntro) : e($cardIntro) !!}</div>
    @endif
    @if($issues->isEmpty())
        <p class="journal-issue-intro">Journal issues will appear here.</p>
    @else
        <div class="journal-issue-grid">
            @foreach($issues as $issue)
                @include('journal.public._issue-card-item', ['issue' => $issue])
            @endforeach
        </div>
    @endif
</section>
