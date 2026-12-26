@php
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $heading = trim((string) ($cardConfig['title'] ?? 'Search journal issues'));
    $searchIntro = trim((string) ($cardConfig['description'] ?? ''));
    $searchAction = $searchAction ?? url()->current();
    $q = trim((string) request('issue_q', ''));
    $volume = trim((string) request('issue_volume', ''));
    $number = trim((string) request('issue_number', ''));
    $type = (string) request('issue_type', '');
    if (! in_array($type, ['regular', 'special', 'previous'], true)) {
        $type = '';
    }
    $from = request('issue_from');
    $to = request('issue_to');
    $hasFilter = $q !== '' || $volume !== '' || $number !== '' || $type !== '' || ! empty($from) || ! empty($to);
    $issues = collect();
    try {
        if (class_exists(\App\Models\JournalIssue::class) && \App\Models\JournalIssue::ensureTable()) {
            $issueQuery = \App\Models\JournalIssue::query()
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($w) use ($q) {
                        $w->where('title', 'like', '%' . $q . '%')
                            ->orWhere('description', 'like', '%' . $q . '%')
                            ->orWhere('volume', 'like', '%' . $q . '%')
                            ->orWhere('number', 'like', '%' . $q . '%');
                    });
                })
                ->when($volume !== '', fn ($query) => $query->where('volume', 'like', '%' . $volume . '%'))
                ->when($number !== '', fn ($query) => $query->where('number', 'like', '%' . $number . '%'))
                ->when($type !== '', fn ($query) => $query->where('issue_type', $type))
                ->when($from, fn ($query) => $query->whereDate('published_at', '>=', $from))
                ->when($to, fn ($query) => $query->whereDate('published_at', '<=', $to))
                ->orderByDesc('is_current')
                ->orderByDesc('published_at')
                ->orderByDesc('id');
            if (\Illuminate\Support\Facades\Schema::hasTable('journal_manuscripts') && \Illuminate\Support\Facades\Schema::hasColumn('journal_manuscripts', 'issue_id')) {
                $issueQuery->withCount(['manuscripts as published_count' => function ($query) {
                    $query->where('status', 'published');
                }]);
            }
            $issues = $issueQuery->paginate(12)->withQueryString();
        }
    } catch (\Throwable $e) {
        $issues = collect();
    }
    $issueTotal = method_exists($issues, 'total') ? $issues->total() : $issues->count();
@endphp
<style>
    .journal-issue-search-shell { width:100%; box-sizing:border-box; padding:8px 0 28px; }
    .journal-issue-search-card {
        background:#fff;
        border:1px solid #e5e7eb;
        border-radius:16px;
        box-shadow:0 10px 28px rgba(0,4,53,0.08);
        padding:16px 18px;
        margin-bottom:22px;
    }
    .journal-issue-search-card h2 { margin:0 0 12px; color:#000435; font-size:22px; line-height:1.2; }
    .journal-issue-search-row { display:flex; flex-wrap:wrap; align-items:flex-end; gap:8px; }
    .journal-issue-search-field { flex:1 1 120px; min-width:110px; }
    .journal-issue-search-field.is-wide { flex:1.4 1 160px; }
    .journal-issue-search-field label {
        display:block;
        margin:0 0 5px;
        color:#000435;
        font-size:12px;
        font-weight:600;
    }
    .journal-issue-search-field input,
    .journal-issue-search-field select {
        width:100%;
        border:1px solid #d1d5db;
        padding:8px;
        background:#fff;
        box-sizing:border-box;
        margin:0;
    }
    .journal-issue-search-row button,
    .journal-issue-search-reset {
        width:auto;
        min-width:84px;
        background:#000435;
        color:#fff;
        border:0;
        padding:9px 14px;
        cursor:pointer;
        text-decoration:none;
        text-align:center;
        box-sizing:border-box;
        line-height:1.2;
    }
    .journal-issue-search-reset {
        background:#fff;
        color:#000435;
        border:1px solid #000435;
    }
    .journal-issue-search-count { color:#4b5563; font-size:14px; margin:0 0 14px; }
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
    .journal-issue-kicker { color:#1c5fb8; font-size:13px; font-weight:700; letter-spacing:0.02em; }
    .journal-issue-title { font-size:20px; line-height:1.3; color:#000435; }
    .journal-issue-meta,
    .journal-issue-desc,
    .journal-issue-count { color:#4b5563; font-size:14px; font-weight:500; line-height:1.45; }
    .journal-issue-count { margin-top:auto; color:#000435; }
</style>
<section class="journal-issue-search-shell" aria-label="Search journal issues">
    <form method="GET" action="{{ $searchAction }}" class="journal-issue-search-card">
        @if($heading !== '')
            <h2>{{ $heading }}</h2>
        @endif
        @if($searchIntro !== '')
            <div style="margin:0 0 14px;color:#4b5563;">{!! function_exists('render_cms_html') ? render_cms_html($searchIntro) : e($searchIntro) !!}</div>
        @endif
        <div class="journal-issue-search-row">
            <div class="journal-issue-search-field is-wide">
                <label for="journal-issue-q">Keyword</label>
                <input id="journal-issue-q" name="issue_q" value="{{ $q }}" placeholder="Title / volume / number">
            </div>
            <div class="journal-issue-search-field">
                <label for="journal-issue-volume">Volume</label>
                <input id="journal-issue-volume" name="issue_volume" value="{{ $volume }}" placeholder="Volume">
            </div>
            <div class="journal-issue-search-field">
                <label for="journal-issue-number">Number</label>
                <input id="journal-issue-number" name="issue_number" value="{{ $number }}" placeholder="Number">
            </div>
            <div class="journal-issue-search-field">
                <label for="journal-issue-type">Type</label>
                <select id="journal-issue-type" name="issue_type">
                    <option value="">All types</option>
                    <option value="regular" @selected($type === 'regular')>Regular</option>
                    <option value="special" @selected($type === 'special')>Special</option>
                    <option value="previous" @selected($type === 'previous')>Previous</option>
                </select>
            </div>
            <div class="journal-issue-search-field">
                <label for="journal-issue-from">From date</label>
                <input id="journal-issue-from" type="date" name="issue_from" value="{{ $from }}">
            </div>
            <div class="journal-issue-search-field">
                <label for="journal-issue-to">To date</label>
                <input id="journal-issue-to" type="date" name="issue_to" value="{{ $to }}">
            </div>
            <button type="submit">Search</button>
            <a class="journal-issue-search-reset" href="{{ $searchAction }}">Reset</a>
        </div>
    </form>
    <p class="journal-issue-search-count">
        @if($issueTotal === 0)
            {{ $hasFilter ? 'No journal issues match this search.' : 'Journal issues will appear here.' }}
        @else
            {{ $issueTotal }} {{ $issueTotal === 1 ? 'issue' : 'issues' }}
        @endif
    </p>
    @if($issueTotal > 0)
        <div class="journal-issue-grid">
            @foreach($issues as $issue)
                @include('journal.public._issue-card-item', ['issue' => $issue])
            @endforeach
        </div>
        @if(method_exists($issues, 'links'))
            <div style="margin-top:18px;">{{ $issues->links() }}</div>
        @endif
    @endif
</section>
