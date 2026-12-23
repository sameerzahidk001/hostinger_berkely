@extends('layouts.app')
@section('title', $topic->name)
@section('content')
@php
    $bannerSection = $bannerSection ?? null;
    $bannerData = is_array($bannerSection->data ?? null) ? $bannerSection->data : [];
    $bannerBg = $bannerData['background_color'] ?? '#000000';
    $bannerColor = trim((string) ($bannerData['color'] ?? ''));
    if ($bannerColor === '' || strtolower(ltrim($bannerColor, '#')) === strtolower(ltrim((string) $bannerBg, '#'))) {
        $bannerColor = '#ffffff';
    }
    $topicDescription = trim((string) ($topic->description ?? '')) ?: 'Events related to this topic.';
@endphp
<style>
    .events-topic-shell {
        width: 100%;
        box-sizing: border-box;
        padding: 28px 1.5rem 4rem;
    }
    .events-four-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
    }
    @media (min-width: 640px) {
        .events-four-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 1024px) {
        .events-four-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
    @media (min-width: 1200px) {
        .events-topic-shell {
            padding-left: 72px;
            padding-right: 72px;
        }
    }
</style>
<x-banner
    id="topic-{{ $topic->id }}"
    :breadcrumb="[['title' => 'Events', 'url' => route('events.index')], ['title' => $topic->name, 'url' => route('events.topics.show', $topic->slug)]]"
    solidUrlTarget="1"
    outlineUrlTarget="1"
    :title="$topic->name"
    :subtitle="$bannerData['subtitle'] ?? 'Berkeley School of Business, Arts & Sciences'"
    :description="$topicDescription"
    :backgroundColor="$bannerBg"
    :image="$bannerSection ? cms_banner_image_url($bannerSection) : null"
    :altText="$topic->name"
    :color="$bannerColor"
    solidButtonUrl=""
    solidButtonText=""
    outlineButtonUrl=""
    outlineButtonText=""
/>
<div class="events-topic-shell">
    <div class="flex gap-3 mb-8 text-sm">
        <a href="{{ route('events.topics.show', ['slug' => $topic->slug, 'tab' => 'upcoming']) }}"
           class="px-4 py-2 border no-underline {{ $tab === 'upcoming' ? 'bg-crimson text-white border-crimson' : 'border-crimson text-crimson bg-white' }}">Upcoming</a>
        <a href="{{ route('events.topics.show', ['slug' => $topic->slug, 'tab' => 'past']) }}"
           class="px-4 py-2 border no-underline {{ $tab === 'past' ? 'bg-crimson text-white border-crimson' : 'border-crimson text-crimson bg-white' }}">Past</a>
    </div>

    <div class="events-four-grid">
        @forelse($rows as $event)
            @include('events.public._event-card', ['event' => $event])
        @empty
            <p class="text-gray-500">No {{ $tab }} events in this topic yet.</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $rows->links() }}</div>
</div>
@include('events.public._topic-cards', ['topics' => $topics ?? collect()])
@endsection
