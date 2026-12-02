@extends('layouts.app')
@section('title', 'Events')
@section('content')
<div class="container mx-auto px-4 site-content-offset pb-16 max-w-6xl">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">What’s On</h1>
    <p class="text-gray-600 mb-5">Upcoming and past Berkeley conferences — filter by type, year, topic, or venue.</p>

    <div class="flex gap-3 mb-6 text-sm">
        <a href="{{ route('events.index', array_merge(request()->except('page'), ['tab' => 'upcoming'])) }}"
           class="px-4 py-2 border no-underline {{ $tab === 'upcoming' ? 'bg-crimson text-white border-crimson' : 'border-crimson text-crimson bg-white' }}">Upcoming</a>
        <a href="{{ route('events.index', array_merge(request()->except('page'), ['tab' => 'past'])) }}"
           class="px-4 py-2 border no-underline {{ $tab === 'past' ? 'bg-crimson text-white border-crimson' : 'border-crimson text-crimson bg-white' }}">Past</a>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 mb-10">
        @forelse($rows as $event)
            <article class="border border-gray-200 bg-white overflow-hidden flex flex-col">
                @if($event->bannerUrl())
                    <img src="{{ $event->bannerUrl() }}" alt="{{ $event->title }}" class="w-full h-40 object-cover bg-[#eef2f7]">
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

    <details class="border border-gray-200 bg-white mb-10">
        <summary class="cursor-pointer px-4 py-3 font-semibold text-[#000435]">Filters</summary>
        <form method="GET" action="{{ route('events.index') }}" class="p-4 grid md:grid-cols-4 gap-3 text-sm border-t border-gray-100">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div>
                <label class="block text-xs text-gray-500 mb-1">When</label>
                <select name="year" class="w-full border p-2">
                    <option value="all" @selected(($yearMode ?? 'all')==='all')>All years</option>
                    <option value="this" @selected(($yearMode ?? '')==='this')>This year ({{ $year ?? date('Y') }})</option>
                    <option value="next" @selected(($yearMode ?? '')==='next')>Next year</option>
                    <option value="custom" @selected(($yearMode ?? '')==='custom')>Custom range</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Type</label>
                <select name="type" class="w-full border p-2">
                    <option value="">All types</option>
                    <option value="physical_conference" @selected(($typeFilter ?? '')==='physical_conference')>Physical conference</option>
                    <option value="online_conference" @selected(($typeFilter ?? '')==='online_conference')>Online conference</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Topic</label>
                <select name="topic" class="w-full border p-2">
                    <option value="">All topics</option>
                    @foreach(($topics ?? []) as $topic)
                        <option value="{{ $topic->slug }}" @selected(($topicSlug ?? '')===$topic->slug)>{{ $topic->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Location (physical)</label>
                <input name="location" class="w-full border p-2" value="{{ $location ?? '' }}" placeholder="City or country">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">From</label>
                <input type="date" name="from" class="w-full border p-2" value="{{ $from ?? '' }}">
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">To</label>
                <input type="date" name="to" class="w-full border p-2" value="{{ $to ?? '' }}">
            </div>
            <div class="md:col-span-2 flex items-end gap-2">
                <button class="bg-[#000435] text-white px-4 py-2">Filter</button>
                <a href="{{ route('events.index', ['tab' => $tab]) }}" class="border px-4 py-2 no-underline text-[#000435]">Reset</a>
            </div>
        </form>
    </details>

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
