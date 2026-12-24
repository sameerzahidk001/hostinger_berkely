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
    }
    .events-story-filters input { flex: 1 1 240px; }
    .events-story-filters button {
        border: 1px solid #000435;
        background: #000435;
        color: #fff;
        padding: 8px 16px;
        text-transform: uppercase;
        cursor: pointer;
    }
    .events-story-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 10px;
    }
    @media (min-width: 768px) {
        .events-story-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1100px) {
        .events-story-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    .events-story-card {
        background: #fff;
        border: 2px solid #8b1e1e;
        min-height: 100%;
    }
    .events-story-card-head {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 10px 10px 0;
    }
    .events-story-card-photo {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 999px;
        flex: 0 0 80px;
        background: #e5e7eb;
    }
    .events-story-card-meta { min-width: 0; flex: 1; }
    .events-story-card-meta h3 {
        margin: 0;
        color: #000435;
        font-size: 20px;
        line-height: 22px;
        font-weight: 700;
    }
    .events-story-card-meta .place,
    .events-story-card-meta .event-name,
    .events-story-card-meta .date {
        margin: 2px 0 0;
        color: #000435;
        font-size: 14px;
        line-height: 1.35;
        text-decoration: none;
        display: block;
    }
    .events-story-card-rating { margin-top: 4px; }
    .events-story-card-rating .fa-star { color: #9ca3af; }
    .events-story-card-rating .fa-star.is-on { color: #f59e0b; }
    .events-story-card-meta .date { color: #9ca3af; }
    .events-story-card-text {
        margin: 8px 10px 12px;
        color: #111827;
        font-size: 16px;
        line-height: 1.45;
        min-height: 220px;
        max-height: 280px;
        overflow-y: auto;
        white-space: pre-line;
    }
    .events-story-empty { color: #6b7280; margin: 8px 0 0; }
</style>
<x-banner
    id="events-testimonials"
    :breadcrumb="[['title' => 'Events', 'url' => route('events.index')], ['title' => 'Testimonials', 'url' => route('events.testimonials')]]"
    solidUrlTarget="1"
    outlineUrlTarget="1"
    title="Event Testimonials"
    subtitle="Berkeley Events"
    description="Stories from members who joined Berkeley Events. Read their experience of the conferences, speakers, and professional community."
    backgroundColor="#000435"
    :image="asset('images/events/conference-hero.jpg')"
    altText="Berkeley Events conference"
    color="#ffffff"
    :solidButtonUrl="route('events.index')"
    solidButtonText="Browse events"
    outlineButtonUrl=""
    outlineButtonText=""
/>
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
