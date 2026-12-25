@extends('layouts.app')
@section('title', $journal->name)
@section('sage-body')
    <p style="color:#4b5563;">
        {{ optional($journal->discipline)->name ?: 'Discipline pending' }}
        · {{ $journal->name }}
        · {{ method_exists($journal, 'accessLabel') ? $journal->accessLabel() : 'Open access' }}
    </p>
    @if(trim((string) $journal->description) !== '')
        <p>{{ $journal->description }}</p>
    @else
        <p>Browse published articles in {{ $journal->name }}. PDF download requires sign in.</p>
    @endif
    <h2 style="margin:28px 0 12px;color:#000435;font-size:22px;">Published articles</h2>
    @forelse($articles as $article)
        <p style="margin:0 0 12px;padding-bottom:12px;border-bottom:1px solid #e5e7eb;">
            <a href="{{ route('journal.articles.show', $article->slug) }}" style="color:#1c5fb8;font-weight:600;text-decoration:none;">{{ $article->title }}</a>
            <span style="display:block;color:#6b7280;font-size:14px;margin-top:4px;">
                {{ method_exists($article, 'categoryLabel') ? $article->categoryLabel() : '' }}
                · {{ method_exists($article, 'accessLabel') ? $article->accessLabel() : 'Open access' }}
                · Published Date: {{ optional($article->published_at)->format('d M Y, H:i') ?: '—' }}
            </span>
        </p>
    @empty
        <p>Published articles will appear here.</p>
    @endforelse
    <div style="margin-top:18px;">{{ $articles->links() }}</div>
    <p style="margin-top:28px;"><a href="{{ route('journal.journals') }}" style="color:#1c5fb8;">← All journals</a></p>
@endsection
@section('content')
@include('journal.public._sage-shell', [
    'banner' => $banner ?? null,
    'pageTitle' => $journal->name,
    'pageKicker' => 'Journal',
    'pageDate' => null,
])
@endsection
