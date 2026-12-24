@extends('layouts.app')
@section('title', 'Event testimonials')
@section('content')
<style>
    .events-story-shell {
        width: 100%;
        box-sizing: border-box;
        padding: 28px 1.5rem 3rem;
        background: #efefef;
    }
    @media (min-width: 1200px) {
        .events-story-shell { padding-left: 72px; padding-right: 72px; }
    }
    .events-story-filters {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        margin: 0 0 18px;
    }
    .events-story-filters input,
    .events-story-filters select {
        border: 1px solid #d1d5db;
        background: #fff;
        padding: 8px 12px;
        min-height: 40px;
        border-radius: 8px;
    }
    .events-story-filters input { flex: 1 1 240px; }
    .events-story-filters button {
        border: 1px solid #000435;
        background: #000435;
        color: #fff;
        padding: 8px 16px;
        text-transform: uppercase;
        cursor: pointer;
        border-radius: 8px;
    }
    .events-story-empty { color: #6b7280; margin: 8px 0 0; }
</style>
@include('events.public._testimonial-card-styles')
@include('events.public._cms-sections', ['cmsSections' => $cmsSections ?? collect(), 'hasCmsBanner' => $hasCmsBanner ?? false])
@if(empty($hasCmsBanner))
<x-banner
    id="events-testimonials"
    :breadcrumb="[['title' => 'Events', 'url' => route('events.index')], ['title' => 'Testimonials', 'url' => route('events.testimonials')]]"
    solidUrlTarget="1"
    outlineUrlTarget="1"
    title="Event Testimonials"
    subtitle="Berkeley Events"
    description="Stories from members who joined Berkeley Events. Read their experience of the conferences, speakers, and professional community."
    backgroundColor="#000435"
    image=""
    altText="Berkeley Events conference"
    color="#ffffff"
    solidButtonUrl=""
    solidButtonText=""
    outlineButtonUrl=""
    outlineButtonText=""
/>
@endif
<div class="events-story-shell">
    <form method="GET" action="{{ route('events.testimonials') }}" class="events-story-filters">
        <input type="text" name="search" value="{{ $search ?? request('search') }}" placeholder="Search testimonials...">
        <select name="sort">
            <option value="">Sort By</option>
            <option value="latest" @selected(($sort ?? request('sort')) === 'latest')>Latest First</option>
            <option value="oldest" @selected(($sort ?? request('sort')) === 'oldest')>Oldest First</option>
            <option value="rating_high" @selected(($sort ?? request('sort')) === 'rating_high')>Highest Rating</option>
            <option value="rating_low" @selected(($sort ?? request('sort')) === 'rating_low')>Lowest Rating</option>
        </select>
        @if(!empty($event))
            <input type="hidden" name="event" value="{{ $event->slug }}">
        @endif
        <button type="submit">Apply</button>
    </form>
    <div class="events-story-grid">
        @forelse($testimonials as $item)
            @include('events.public._testimonial-card', ['item' => $item])
        @empty
            <p class="events-story-empty">No testimonials published yet.</p>
        @endforelse
    </div>
    <div style="margin-top:20px;">{{ $testimonials->links() }}</div>
</div>
@endsection
