@php
    $issue = $issue ?? null;
    $issueType = $issue && method_exists($issue, 'typeLabel') ? $issue->typeLabel() : 'Regular';
    $issueVol = $issue && method_exists($issue, 'volumeNumberLabel') ? $issue->volumeNumberLabel() : '';
    $issueDate = optional($issue->published_at ?? null)->format('d M Y');
    $issueHref = $issue ? route('journal.issues.show', $issue->id) : '#';
    $issueCount = (int) ($issue->published_count ?? 0);
@endphp
@if($issue)
    <a href="{{ $issueHref }}" class="journal-issue-card{{ !empty($issue->is_current) ? ' is-current' : '' }}">
        <span class="journal-issue-kicker">
            {{ $issueType }} issue
            @if(!empty($issue->is_current))
                · Current
            @endif
        </span>
        <strong class="journal-issue-title">{{ $issue->title }}</strong>
        <span class="journal-issue-meta">
            @if($issueVol !== '')
                {{ $issueVol }}
            @endif
            @if($issueDate)
                {{ $issueVol !== '' ? ' · ' : '' }}Published {{ $issueDate }}
            @endif
        </span>
        @if(trim((string) ($issue->description ?? '')) !== '')
            <span class="journal-issue-desc">{{ \Illuminate\Support\Str::limit(trim(strip_tags((string) $issue->description)), 140) }}</span>
        @endif
        <span class="journal-issue-count">{{ $issueCount }} published {{ $issueCount === 1 ? 'article' : 'articles' }}</span>
    </a>
@endif
