@extends('layouts.app')
@section('title', 'Publish')
@section('content')
@php
    $cmsSections = collect($cmsSections ?? []);
    $hasPackageCard = !empty($hasPackageCard);
@endphp
@if(!empty($hasCmsBanner) || $cmsSections->isNotEmpty())
    @include('events.public._cms-sections', ['cmsSections' => $cmsSections, 'hasCmsBanner' => !empty($hasCmsBanner)])
@endif
@if(empty($hasPublishCard))
    @if(empty($hasCmsBanner))
        <x-banner
            id="journal-publish-banner"
            :breadcrumb="[]"
            title="Publish"
            subtitle=""
            description=""
            backgroundColor="#000435"
            image=""
            altText="Publish"
            color="#ffffff"
            solidButtonUrl=""
            solidButtonText=""
            solidUrlTarget="1"
            outlineButtonUrl=""
            outlineButtonText=""
            outlineUrlTarget="1"
        />
    @endif
    <div class="container mx-auto px-4 {{ empty($hasCmsBanner) ? '' : 'pt-6' }} pb-8 max-w-4xl">
        @include('journal.public._publish-card', ['cardConfig' => ['title' => 'Publish', 'description' => 'Submit a manuscript for peer review.'], 'publishShowArticles' => false])
    </div>
@endif
@if(empty($hasPackageCard))
<div class="container mx-auto px-4 pb-8 max-w-6xl">
    @include('journal.public._publishing-package-cards')
</div>
@endif
@if(empty($hasPublishCard))
<div class="container mx-auto px-4 pb-16 max-w-6xl">
    <h2 class="text-2xl font-bold mb-4 text-[#000435]">Published articles</h2>
    <div class="journal-subject-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;">
        @forelse($published as $row)
            @include('journal.public._article-card', ['article' => $row])
        @empty
            <p class="text-gray-500">No published articles yet. Accepted manuscripts appear here after editorial publish.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $published->links() }}</div>
</div>
@endif
@endsection
