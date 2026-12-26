@extends('layouts.app')
@section('title', $journal->name)
@section('sage-body')
    @php
        $journalSubscribed = function_exists('journal_user_has_active_subscription') && journal_user_has_active_subscription();
    @endphp
    @if(trim((string) $journal->description) !== '')
        <p>{{ $journal->description }}</p>
    @elseif(! $journalSubscribed)
        <p>Browse published articles in {{ $journal->name }}. Locked Access articles open after you subscribe.</p>
    @endif
    <h2 style="margin:28px 0 12px;color:#000435;font-size:22px;">Published articles</h2>
    <p style="color:#6b7280;font-style:italic;margin:0 0 8px;">Articles most recently published online for this journal.</p>
    @forelse($articles as $article)
        @include('journal.public._article-listing', ['article' => $article])
    @empty
        <p>Published articles will appear here.</p>
    @endforelse
    <div style="margin-top:18px;">{{ $articles->links() }}</div>
    <p style="margin-top:28px;"><a href="{{ route('journal.journals') }}" style="color:#1c5fb8;">← All journals</a></p>
@endsection
@section('content')
@php
    $mainCategory = trim((string) (optional($journal->discipline)->name ?? ''));
    $subSubjectNames = collect($subSubjects ?? [])->pluck('name')->filter()->values();
    $bannerBits = array_values(array_filter([
        $subSubjectNames->isNotEmpty() ? $subSubjectNames->implode(', ') : null,
    ]));
@endphp
@include('journal.public._sage-shell', [
    'banner' => $banner ?? null,
    'pageTitle' => $journal->name,
    'pageKicker' => $mainCategory !== '' ? $mainCategory : 'Journal',
    'bannerDescription' => implode(' · ', $bannerBits),
    'hideBodyHeading' => true,
])
@endsection
