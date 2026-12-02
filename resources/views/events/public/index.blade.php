@extends('layouts.app')
@section('title', 'Events')
@section('content')
<div class="container mx-auto px-4 pt-[88px] md:pt-[96px] pb-16 max-w-6xl">
    <h1 class="text-3xl font-bold text-[#000435] mb-2 scroll-mt-24">What’s On</h1>
    <p class="text-gray-600 mb-6">Upcoming and past Berkeley conferences — filter by type, year, topic, or location.</p>

    <form method="GET" action="{{ route('events.index') }}" class="border border-gray-200 bg-white p-4 mb-6 grid md:grid-cols-4 gap-3 text-sm">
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

    <div class="flex gap-3 mb-6 text-sm">
        <a href="{{ route('events.index', array_merge(request()->except('page'), ['tab' => 'upcoming'])) }}"
           class="px-4 py-2 border {{ $tab === 'upcoming' ? 'bg-[#000435] text-white border-[#000435]' : 'border-gray-300' }} no-underline">Upcoming</a>
        <a href="{{ route('events.index', array_merge(request()->except('page'), ['tab' => 'past'])) }}"
           class="px-4 py-2 border {{ $tab === 'past' ? 'bg-[#000435] text-white border-[#000435]' : 'border-gray-300' }} no-underline">Past</a>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 mb-12">
        @forelse($rows as $event)
            <a href="{{ route('events.show', $event->slug) }}"
               class="block border border-gray-200 bg-white overflow-hidden no-underline hover:shadow-md transition-shadow">
                @if($event->bannerUrl())
                    <img src="{{ $event->bannerUrl() }}" alt="{{ $event->title }}" class="w-full h-40 object-cover bg-[#eef2f7]">
                @else
                    <div class="w-full h-40 bg-[#eef2f7] flex items-center justify-center text-gray-400 text-xs uppercase tracking-wide">Featured image</div>
                @endif
                <div class="p-4">
                    <div class="text-xs uppercase tracking-wide text-gray-500 mb-1">{{ $event->eventTypeLabel() }}</div>
                    <h2 class="text-base font-semibold text-[#000435] mb-2 leading-snug">{{ $event->title }}</h2>
                    <p class="text-sm text-[#1c5fb8] mb-1">{{ $event->dateRangeLabel() }}</p>
                    <p class="text-sm text-gray-700 mb-1"><strong>Attendee fee:</strong> {{ $event->attendFeeLabel() }}</p>
                    @if($event->isPhysical())
                        <p class="text-xs text-gray-500 mb-0">Location: {{ $event->physicalLocationShort() }}</p>
                    @endif
                </div>
            </a>
        @empty
            <p class="text-gray-500 sm:col-span-2 lg:col-span-4">No {{ $tab }} events match these filters.</p>
        @endforelse
    </div>
    <div class="mb-12">{{ $rows->links() }}</div>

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
