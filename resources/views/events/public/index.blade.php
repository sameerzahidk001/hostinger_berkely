@extends('layouts.app')
@section('title', 'Events')
@section('content')
@php
    $listingQuery = request()->except(['page', 'tab']);
    $upcomingUrl = route('events.upcoming', $listingQuery);
    $pastUrl = route('events.past', $listingQuery);
    $listingAction = route($listingRoute ?? ($tab === 'past' ? 'events.past' : 'events.index'));
    $resetUrl = route($tab === 'past' ? 'events.past' : 'events.upcoming');
@endphp
<style>
    .events-listing-shell {
        width: 100%;
        box-sizing: border-box;
        padding: 28px 1.5rem 4rem;
    }
    .events-listing-shell.is-offset {
        padding-top: 88px;
    }
    @media (min-width: 1200px) {
        .events-listing-shell {
            padding-left: 72px;
            padding-right: 72px;
        }
    }
</style>
@include('events.public._cms-sections', ['cmsSections' => $cmsSections ?? collect()])
<div class="events-listing-shell {{ !empty($hasCmsBanner) ? '' : 'is-offset' }}">
    <h1 class="text-3xl font-bold text-[#000435] mb-5">What’s On</h1>

    <div class="flex gap-3 mb-5 text-sm">
        <a href="{{ $upcomingUrl }}"
           class="px-4 py-2 border no-underline {{ $tab === 'upcoming' ? 'bg-crimson text-white border-crimson' : 'border-crimson text-crimson bg-white' }}">Upcoming</a>
        <a href="{{ $pastUrl }}"
           class="px-4 py-2 border no-underline {{ $tab === 'past' ? 'bg-crimson text-white border-crimson' : 'border-crimson text-crimson bg-white' }}">Past</a>
    </div>

    <form method="GET" action="{{ $listingAction }}"
          class="mb-8 border border-gray-200 bg-white p-3 flex flex-col lg:flex-row lg:flex-nowrap lg:items-end gap-3 text-sm overflow-x-auto">
        <div class="min-w-[8.5rem] flex-1">
            <label class="block text-xs text-gray-500 mb-1">When</label>
            <select name="year" class="w-full border p-2">
                <option value="all" @selected(($yearMode ?? 'all')==='all')>All years</option>
                <option value="this" @selected(($yearMode ?? '')==='this')>This year ({{ $year ?? date('Y') }})</option>
                <option value="next" @selected(($yearMode ?? '')==='next')>Next year</option>
                <option value="custom" @selected(($yearMode ?? '')==='custom')>Custom range</option>
            </select>
        </div>
        <div class="min-w-[8.5rem] flex-1">
            <label class="block text-xs text-gray-500 mb-1">Type</label>
            <select name="type" class="w-full border p-2">
                <option value="">All types</option>
                <option value="physical_conference" @selected(($typeFilter ?? '')==='physical_conference')>Physical conference</option>
                <option value="online_conference" @selected(($typeFilter ?? '')==='online_conference')>Online conference</option>
            </select>
        </div>
        <div class="min-w-[8.5rem] flex-1">
            <label class="block text-xs text-gray-500 mb-1">Topic</label>
            <select name="topic" class="w-full border p-2">
                <option value="">All topics</option>
                @foreach(($topics ?? []) as $topic)
                    <option value="{{ $topic->slug }}" @selected(($topicSlug ?? '')===$topic->slug)>{{ $topic->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-[9rem] flex-1">
            <label class="block text-xs text-gray-500 mb-1">Location</label>
            <input name="location" class="w-full border p-2" value="{{ $location ?? '' }}" placeholder="City or country">
        </div>
        <div class="min-w-[8.5rem] flex-1">
            <label class="block text-xs text-gray-500 mb-1">From</label>
            <input type="date" name="from" class="w-full border p-2" value="{{ $from ?? '' }}">
        </div>
        <div class="min-w-[8.5rem] flex-1">
            <label class="block text-xs text-gray-500 mb-1">To</label>
            <input type="date" name="to" class="w-full border p-2" value="{{ $to ?? '' }}">
        </div>
        <div class="flex items-end gap-2 shrink-0 pb-0.5">
            <button class="bg-[#000435] text-white px-4 py-2">Filter</button>
            <a href="{{ $resetUrl }}" class="border px-4 py-2 no-underline text-[#000435]">Reset</a>
        </div>
    </form>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 mb-10">
        @forelse($rows as $event)
            <article class="border border-gray-200 bg-white overflow-hidden flex flex-col">
                @if($event->bannerUrl())
                    <img src="{{ $event->bannerUrl() }}" alt="{{ $event->title }}" class="w-full h-auto object-contain bg-[#eef2f7]">
                @else
                    <div class="w-full h-40 bg-[#eef2f7] flex items-center justify-center text-gray-400 text-xs uppercase tracking-wide">Featured image</div>
                @endif
                <div class="p-4 flex flex-col flex-1">
                    <div class="text-xs uppercase tracking-wide text-gray-500 mb-1">{{ $event->eventTypeLabel() }}</div>
                    <h2 class="text-base font-semibold text-[#000435] mb-2 leading-snug">{{ $event->title }}</h2>
                    @if($event->cpdCreditsLabel())
                        <p class="text-sm text-gray-800 mb-1"><strong>CPD:</strong> {{ $event->cpdCreditsLabel() }}</p>
                    @endif
                    <p class="text-sm text-gray-800 mb-1"><strong>Date:</strong> {{ $event->listingDateLabel() }}</p>
                    <p class="text-sm text-gray-800 mb-1"><strong>Time:</strong> {{ $event->listingTimeLabel() }}</p>
                    @if($event->isPhysical() && $event->venueDisplayLabel() !== '')
                        <p class="text-sm text-gray-900 mb-1">
                            <strong>Venue:</strong> {{ $event->venueDisplayLabel() }}
                            <a href="{{ route('events.show', $event->slug) }}#venue" class="text-[#1c5fb8] underline ml-1">(Map)</a>
                        </p>
                    @endif
                    <p class="text-sm text-gray-800 mb-3"><strong>Joining fee:</strong> {{ $event->attendFeeLabel() }}</p>
                    <a href="{{ route('events.show', $event->slug) }}"
                       class="mt-auto inline-block text-center bg-[#000435] text-white text-sm px-4 py-2 no-underline">Read more</a>
                </div>
            </article>
        @empty
            <p class="text-gray-500 sm:col-span-2 lg:col-span-4">No {{ $tab }} events match these filters.</p>
        @endforelse
    </div>
    <div class="mb-10">{{ $rows->links() }}</div>

    @if(($topics ?? collect())->isNotEmpty())
        <section class="mb-4">
            <h2 class="text-xl font-semibold text-[#000435] mb-4">Topics</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($topics as $topic)
                    <a href="{{ route('events.topics.show', $topic->slug) }}"
                       class="block border border-gray-200 bg-white p-5 no-underline hover:shadow-md transition-shadow">
                        <h3 class="text-lg font-semibold text-[#000435] mb-2">{{ $topic->name }}</h3>
                        @if($topic->description)
                            <p class="text-sm text-gray-600 mb-3">{{ \Illuminate\Support\Str::limit($topic->description, 110) }}</p>
                        @endif
                        <p class="text-xs text-[#1c5fb8] mb-0">{{ (int) ($topic->upcoming_events_count ?? 0) }} upcoming event(s)</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
