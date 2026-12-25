@php
    $search = app(\App\Services\JournalSearchService::class)->results(request());
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $heading = trim((string) ($cardConfig['title'] ?? 'Search published articles'));
    $searchIntro = trim((string) ($cardConfig['description'] ?? ''));
    $searchAction = $searchAction ?? url()->current();
    $searchShowResults = $searchShowResults ?? true;
    $journals = $search['journals'];
    $articles = $search['articles'];
    $articleTotal = $articles->total();
    $journalTotal = $journals->count();
    $resultTotal = $articleTotal + $journalTotal;
@endphp
<style>
    .journal-search-shell {
        width: 100%;
        box-sizing: border-box;
        padding: 8px 0 28px;
    }
    .journal-search-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        box-shadow: 0 10px 28px rgba(0, 4, 53, 0.08);
        padding: 20px;
        margin-bottom: 28px;
    }
    .journal-search-card h2 {
        margin: 0 0 14px;
        color: #000435;
        font-size: 24px;
        line-height: 1.2;
    }
    .journal-search-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 10px;
    }
    @media (min-width: 768px) {
        .journal-search-grid {
            grid-template-columns: 1fr 1fr;
        }
    }
    .journal-search-grid input,
    .journal-search-grid select {
        width: 100%;
        border: 1px solid #d1d5db;
        padding: 8px 10px;
        background: #fff;
        box-sizing: border-box;
    }
    .journal-search-date-row {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 10px;
        grid-column: 1 / -1;
    }
    .journal-search-date-field {
        flex: 1 1 160px;
        min-width: 140px;
    }
    .journal-search-date-field label {
        display: block;
        margin: 0 0 6px;
        color: #000435;
        font-size: 13px;
        font-weight: 600;
    }
    .journal-search-date-row button,
    .journal-search-reset {
        width: auto;
        min-width: 110px;
        background: #000435;
        color: #fff;
        border: 0;
        padding: 10px 16px;
        cursor: pointer;
        text-decoration: none;
        text-align: center;
        box-sizing: border-box;
        line-height: 1.2;
    }
    .journal-search-reset {
        background: #fff;
        color: #000435;
        border: 1px solid #000435;
    }
    .journal-search-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        border-bottom: 1px solid #e5e7eb;
        padding-bottom: 12px;
        margin-bottom: 8px;
    }
    .journal-search-count {
        color: #4b5563;
        font-size: 14px;
    }
    .journal-search-sort {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
    }
    .journal-search-sort select {
        border: 1px solid #d1d5db;
        padding: 6px 8px;
        background: #fff;
    }
    .journal-result {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        box-shadow: 0 8px 20px rgba(0, 4, 53, 0.08);
        padding: 18px;
        margin: 0 0 14px;
    }
    .journal-result-meta {
        color: #4b5563;
        font-size: 14px;
        margin: 0 0 8px;
    }
    .journal-result-title {
        display: inline;
        color: #1c5fb8;
        font-size: 20px;
        line-height: 1.35;
        text-decoration: underline;
    }
    .journal-article-kicker {
        color: #111827;
        font-size: 16px;
        margin: 0 0 8px;
    }
    .journal-article-tags {
        color: #4b5563;
        font-size: 14px;
        margin: 0 0 8px;
    }
    .journal-article-authors {
        margin: 0 0 8px;
        color: #374151;
    }
    .journal-article-abstract {
        margin: 8px 0 0;
        color: #374151;
        font-size: 14px;
        line-height: 1.5;
    }
    .journal-article-actions {
        display: flex;
        justify-content: flex-end;
        margin-top: 12px;
    }
    .journal-article-pdf {
        display: inline-flex;
        align-items: center;
        border: 1px solid #9ca3af;
        color: #000435;
        text-decoration: none;
        padding: 8px 14px;
        background: #fff;
    }
</style>
<div class="journal-search-shell">
    <form method="GET" action="{{ $searchAction }}" class="journal-search-card">
        @if($heading !== '')
            <h2>{{ $heading }}</h2>
        @endif
        @if($searchIntro !== '')
            <div class="journal-search-intro" style="margin:0 0 14px;color:#4b5563;">{!! function_exists('render_cms_html') ? render_cms_html($searchIntro) : e($searchIntro) !!}</div>
        @endif
        <div class="journal-search-grid">
            <input name="q" value="{{ $search['q'] }}" placeholder="Keyword / author / title">
            <input name="doi" value="{{ $search['doi'] }}" placeholder="DOI">
            <select name="discipline_id" class="journal-search-discipline">
                <option value="">All main categories</option>
                @foreach(($search['disciplines'] ?? []) as $discipline)
                    <option value="{{ $discipline->id }}" {{ (string) ($search['disciplineId'] ?? '') === (string) $discipline->id ? 'selected' : '' }}>{{ $discipline->name }}</option>
                @endforeach
            </select>
            <select name="subject_id" class="journal-search-subject">
                <option value="">All subjects</option>
                @foreach($search['subjects'] as $subject)
                    <option value="{{ $subject->id }}" data-discipline="{{ $subject->discipline_id }}" {{ (string) $search['subjectId'] === (string) $subject->id ? 'selected' : '' }}>{{ $subject->name }}</option>
                @endforeach
            </select>
            <select name="sub_subject_id" class="journal-search-sub-subject" style="display:none;">
                <option value="">All sub-subjects</option>
                @foreach(($search['subSubjects'] ?? []) as $subSubject)
                    <option value="{{ $subSubject->id }}" data-subject="{{ $subSubject->subject_id }}" {{ (string) ($search['subSubjectId'] ?? '') === (string) $subSubject->id ? 'selected' : '' }}>{{ $subSubject->name }}</option>
                @endforeach
            </select>
            <div class="journal-search-date-row">
                <div class="journal-search-date-field">
                    <label for="journal-search-from">From date</label>
                    <input id="journal-search-from" type="date" name="from" value="{{ $search['from'] }}">
                </div>
                <div class="journal-search-date-field">
                    <label for="journal-search-to">To date</label>
                    <input id="journal-search-to" type="date" name="to" value="{{ $search['to'] }}">
                </div>
                <button type="submit">Search</button>
                <a class="journal-search-reset" href="{{ $searchAction }}">Reset</a>
            </div>
            <input type="hidden" name="sort" value="{{ $search['sort'] }}">
        </div>
    </form>

    @if($searchShowResults)
    <div class="journal-search-toolbar">
        <div class="journal-search-count">
            @if($resultTotal === 0)
                No public journals or articles match.
            @else
                {{ $resultTotal }} public {{ $resultTotal === 1 ? 'result' : 'results' }}
                @if($articleTotal > 0)
                    · articles {{ $articles->firstItem() }}-{{ $articles->lastItem() }} of {{ $articleTotal }}
                @endif
            @endif
        </div>
        <form method="GET" action="{{ $searchAction }}" class="journal-search-sort">
            <input type="hidden" name="q" value="{{ $search['q'] }}">
            <input type="hidden" name="doi" value="{{ $search['doi'] }}">
            <input type="hidden" name="discipline_id" value="{{ $search['disciplineId'] ?? '' }}">
            <input type="hidden" name="subject_id" value="{{ $search['subjectId'] }}">
            <input type="hidden" name="sub_subject_id" value="{{ $search['subSubjectId'] ?? '' }}">
            <input type="hidden" name="from" value="{{ $search['from'] }}">
            <input type="hidden" name="to" value="{{ $search['to'] }}">
            <label for="journal-search-sort">Sort by:</label>
            <select id="journal-search-sort" name="sort" onchange="this.form.submit()">
                <option value="date" {{ $search['sort'] === 'date' ? 'selected' : '' }}>Date</option>
                <option value="title" {{ $search['sort'] === 'title' ? 'selected' : '' }}>Title</option>
                <option value="name" {{ $search['sort'] === 'name' ? 'selected' : '' }}>Journal name</option>
            </select>
        </form>
    </div>

    @foreach($journals as $journal)
        <article class="journal-result">
            <p class="journal-result-meta">
                Public journal
                @if(optional($journal->discipline)->name)
                    · {{ $journal->discipline->name }}
                @endif
                · Published {{ (int) $journal->published_count }} {{ (int) $journal->published_count === 1 ? 'article' : 'articles' }}
                @if($journal->latest_published_at)
                    · Latest article published {{ $journal->latest_published_at->format('M d, Y') }}
                @endif
            </p>
            <a class="journal-result-title" href="{{ route('journal.journals.show', $journal->slug ?: $journal->id) }}">{{ $journal->name }}</a>
            @if(function_exists('journal_item_is_locked') && journal_item_is_locked($journal))
                <p class="journal-result-meta" style="margin-top:8px;">This journal is listed for everyone. Locked Access articles open after you subscribe.</p>
            @endif
        </article>
    @endforeach

    @foreach($articles as $article)
        @include('journal.public._article-listing', ['article' => $article])
    @endforeach

    @if($journals->isEmpty() && $articles->isEmpty())
        <p class="journal-search-count" style="padding:18px 0;">Only publicly available journals and articles are listed.</p>
    @endif

    @if($articles->hasPages())
        <div style="margin-top:18px;">{{ $articles->links() }}</div>
    @endif
    @endif
</div>
<script>
document.querySelectorAll('.journal-search-card').forEach(function (form) {
    var discipline = form.querySelector('.journal-search-discipline');
    var subject = form.querySelector('.journal-search-subject');
    var subSubject = form.querySelector('.journal-search-sub-subject');
    function filterSearchHierarchy() {
        var disciplineId = discipline ? discipline.value : '';
        var subjectId = subject ? subject.value : '';
        if (subject) {
            Array.prototype.forEach.call(subject.options, function (option) {
                if (!option.value) return;
                var match = !disciplineId || option.getAttribute('data-discipline') === disciplineId;
                option.hidden = !match;
                option.disabled = !match;
            });
            if (subject.selectedOptions[0] && subject.selectedOptions[0].disabled) {
                subject.value = '';
                subjectId = '';
            }
        }
        if (subSubject) {
            subSubject.style.display = subjectId ? 'block' : 'none';
            Array.prototype.forEach.call(subSubject.options, function (option) {
                if (!option.value) return;
                var match = !!subjectId && option.getAttribute('data-subject') === subjectId;
                option.hidden = !match;
                option.disabled = !match;
            });
            if (subSubject.selectedOptions[0] && subSubject.selectedOptions[0].disabled) {
                subSubject.value = '';
            }
        }
    }
    if (discipline) discipline.addEventListener('change', filterSearchHierarchy);
    if (subject) subject.addEventListener('change', filterSearchHierarchy);
    filterSearchHierarchy();
});
</script>
