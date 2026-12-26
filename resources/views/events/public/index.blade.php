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
</style>
@include('events.public._cms-sections', ['cmsSections' => $cmsSections ?? collect(), 'hasCmsBanner' => $hasCmsBanner ?? false])
@if(empty($hasEventCards))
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
            <select name="year" class="js-type-find w-full border p-2" data-placeholder="Type to find year">
                <option value="all" @selected(($yearMode ?? 'all')==='all')>All years</option>
                <option value="this" @selected(($yearMode ?? '')==='this')>This year ({{ $year ?? date('Y') }})</option>
                <option value="next" @selected(($yearMode ?? '')==='next')>Next year</option>
                <option value="last" @selected(($yearMode ?? '')==='last')>Last year ({{ ((int) ($year ?? date('Y'))) - 1 }})</option>
                <option value="custom" @selected(($yearMode ?? '')==='custom')>Custom range</option>
            </select>
        </div>
        <div class="min-w-[8.5rem] flex-1">
            <label class="block text-xs text-gray-500 mb-1">Type</label>
            <select name="type" class="js-type-find w-full border p-2" data-placeholder="Type to find type">
                @include('events.public._type-options', ['selectedType' => $typeFilter ?? ''])
            </select>
        </div>
        <div class="min-w-[8.5rem] flex-1">
            <label class="block text-xs text-gray-500 mb-1">Topic</label>
            <select name="topic" class="js-type-find w-full border p-2" data-placeholder="Type to find topic">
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
            <label class="block text-xs text-gray-500 mb-1">Fee</label>
            <select name="fee" class="js-type-find w-full border p-2" data-placeholder="Type to find fee">
                <option value="">Paid or free</option>
                <option value="paid" @selected(($feeFilter ?? '')==='paid')>Paid</option>
                <option value="free" @selected(($feeFilter ?? '')==='free')>Free</option>
            </select>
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

    <div class="events-four-grid mb-10">
        @forelse($rows as $event)
            @include('events.public._event-card', ['event' => $event])
        @empty
            <p class="text-gray-500 sm:col-span-2 lg:col-span-4">No {{ $tab }} events match these filters.</p>
        @endforelse
    </div>
    <div class="mb-10">{{ $rows->links() }}</div>
</div>
@endif

@if(empty($hasTopicCards))
    @include('events.public._topic-cards', ['topics' => $topics ?? collect()])
@endif
@include('journal.portal._type-find')
@endsection
