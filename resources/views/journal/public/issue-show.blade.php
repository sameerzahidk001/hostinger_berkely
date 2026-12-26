@extends('layouts.app')
@section('title', $issue->title)
@section('sage-body')
    <p style="color:#4b5563;">
        {{ method_exists($issue, 'typeLabel') ? $issue->typeLabel() : 'Regular' }} issue
        @if(method_exists($issue, 'volumeNumberLabel') && $issue->volumeNumberLabel() !== '')
            · {{ $issue->volumeNumberLabel() }}
        @endif
        @if($issue->is_current)
            · Current issue
        @endif
        @if($issue->published_at)
            · Published {{ $issue->published_at->format('d M Y') }}
        @endif
    </p>
    @if(trim((string) $issue->description) !== '')
        <p>{{ $issue->description }}</p>
    @elseif(! (function_exists('journal_user_has_active_subscription') && journal_user_has_active_subscription()))
        <p>Browse published articles in this issue. Locked Access articles open after you subscribe.</p>
    @endif
    <h2 style="margin:28px 0 12px;color:#000435;font-size:22px;">Published articles</h2>
    @forelse($articles as $article)
        @include('journal.public._article-listing', ['article' => $article])
    @empty
        <p>Published articles for this issue will appear here.</p>
    @endforelse
    <div style="margin-top:18px;">{{ $articles->links() }}</div>
@endsection
@section('content')
@include('journal.public._sage-shell', [
    'banner' => $banner ?? null,
    'pageTitle' => $issue->title,
    'pageKicker' => 'Journal issue',
    'pageDate' => optional($issue->published_at)->format('d M Y'),
])
@endsection
