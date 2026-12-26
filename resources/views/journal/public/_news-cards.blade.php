@php
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $heading = trim((string) ($cardConfig['title'] ?? 'News & events'));
    $type = $type ?? request('type');
    if (! in_array($type, ['news', 'event'], true)) {
        $type = '';
    }
    $q = trim((string) ($q ?? request('q', '')));
    $from = $from ?? request('from');
    $to = $to ?? request('to');
    $rows = $rows ?? null;
    if ($rows === null) {
        $rows = collect();
        try {
            if (class_exists(\App\Models\JournalNewsItem::class)) {
                \App\Models\JournalNewsItem::ensureTable();
                $rows = \App\Models\JournalNewsItem::query()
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
            }
        } catch (\Throwable $e) {
            $rows = collect();
        }
    }
    $filterAction = $filterAction ?? url()->current();
    $hasNewsFilter = $q !== '' || $type !== '' || ! empty($from) || ! empty($to);
@endphp
@include('journal.public._form-card-styles')
<style>
    .journal-news-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    @media (min-width: 700px) {
        .journal-news-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1100px) {
        .journal-news-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    .journal-news-card h2 {
        margin: 0 0 10px;
        font-size: 20px;
        line-height: 1.3;
        color: #1c5fb8;
    }
    .journal-news-excerpt {
        margin: 0 0 14px;
        color: #374151;
        font-size: 15px;
        line-height: 1.45;
    }
    .journal-news-date {
        margin: 0;
        color: #6b7280;
        font-size: 14px;
    }
    .journal-news-search-row {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 10px;
    }
    .journal-news-search-field {
        flex: 1 1 140px;
        min-width: 130px;
    }
    .journal-news-search-field input,
    .journal-news-search-field select {
        margin: 0 !important;
    }
    .journal-news-search-row button,
    .journal-news-search-reset {
        width: auto;
        min-width: 96px;
        margin: 0;
        padding: 10px 16px;
        box-sizing: border-box;
        line-height: 1.2;
        text-align: center;
        text-decoration: none;
    }
    .journal-news-search-reset {
        display: inline-block;
        background: #fff;
        color: #000435;
        border: 1px solid #000435;
        font-size: 14px;
    }
</style>
<section class="journal-form-shell" aria-label="News and events">
    @if($heading !== '')
        <h2 class="text-2xl font-bold mb-4 text-[#000435]">{{ $heading }}</h2>
    @endif
    <form method="GET" action="{{ $filterAction }}" class="journal-form-card">
        <h2 style="font-size:20px;">Search news &amp; events</h2>
        <div class="journal-news-search-row">
            <div class="journal-news-search-field">
                <label for="journal-news-q">Keyword</label>
                <input id="journal-news-q" type="text" name="q" value="{{ $q }}" placeholder="Keyword / title">
            </div>
            <div class="journal-news-search-field">
                <label for="journal-news-type">Type</label>
                <select id="journal-news-type" name="type">
                    <option value="">All</option>
                    <option value="news" @selected($type === 'news')>News</option>
                    <option value="event" @selected($type === 'event')>Events</option>
                </select>
            </div>
            <div class="journal-news-search-field">
                <label for="journal-news-from">From date</label>
                <input id="journal-news-from" type="date" name="from" value="{{ $from }}">
            </div>
            <div class="journal-news-search-field">
                <label for="journal-news-to">To date</label>
                <input id="journal-news-to" type="date" name="to" value="{{ $to }}">
            </div>
            <button type="submit">Search</button>
            <a class="journal-news-search-reset" href="{{ $filterAction }}">Reset</a>
        </div>
    </form>
    @if($rows->isEmpty())
        <p class="journal-form-note">{{ $hasNewsFilter ? 'No published items match this search.' : 'No published news or events yet.' }}</p>
    @else
        <div class="journal-news-grid">
            @foreach($rows as $row)
                @php $excerpt = method_exists($row, 'plainBody') ? $row->plainBody() : ''; @endphp
                <a href="{{ route('journal.news.show', $row->slug) }}" class="journal-news-card">
                    <h2>{{ $row->title }}</h2>
                    <p class="journal-news-excerpt">{{ $excerpt !== '' ? $excerpt : 'Details will be published soon.' }}</p>
                    <p class="journal-news-date">Published Date: {{ method_exists($row, 'publishedAtLabel') ? $row->publishedAtLabel() : (optional($row->published_at)->format('d M Y, H:i') ?: '—') }}</p>
                </a>
            @endforeach
        </div>
        @if(method_exists($rows, 'links'))
            <div class="mt-6">{{ $rows->links() }}</div>
        @endif
    @endif
</section>
