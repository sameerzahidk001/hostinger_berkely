@extends('layouts.app')
@section('title', $topic->name)
@section('content')
<style>
    .events-topic-shell {
        width: 100%;
        box-sizing: border-box;
        padding: 88px 1.5rem 4rem;
    }
    @media (min-width: 1200px) {
        .events-topic-shell {
            padding-left: 72px;
            padding-right: 72px;
        }
    }
</style>
<div class="events-topic-shell">
    <p class="text-sm text-gray-500 mb-3">
        <a href="{{ route('events.index') }}" class="text-[#1c5fb8] underline">Events</a>
        <span class="mx-1">›</span> {{ $topic->name }}
    </p>
    <h1 class="text-3xl font-bold text-[#000435] mb-2">{{ $topic->name }}</h1>
    @if($topic->description)
        <p class="text-gray-600 mb-6">{{ $topic->description }}</p>
    @else
        <p class="text-gray-600 mb-6">Events related to this topic.</p>
    @endif

    <div class="flex gap-3 mb-8 text-sm">
        <a href="{{ route('events.topics.show', ['slug' => $topic->slug, 'tab' => 'upcoming']) }}"
           class="px-4 py-2 border no-underline {{ $tab === 'upcoming' ? 'bg-crimson text-white border-crimson' : 'border-crimson text-crimson bg-white' }}">Upcoming</a>
        <a href="{{ route('events.topics.show', ['slug' => $topic->slug, 'tab' => 'past']) }}"
           class="px-4 py-2 border no-underline {{ $tab === 'past' ? 'bg-crimson text-white border-crimson' : 'border-crimson text-crimson bg-white' }}">Past</a>
    </div>

    <div class="grid md:grid-cols-2 gap-5">
        @forelse($rows as $event)
            <article class="border border-gray-200 bg-white overflow-hidden flex flex-col">
                @if($event->bannerUrl())
                    <img src="{{ $event->bannerUrl() }}" alt="{{ $event->title }}" class="w-full h-auto object-contain bg-[#eef2f7]">
                @else
                    <div class="w-full h-40 bg-[#eef2f7] flex items-center justify-center text-gray-400 text-xs uppercase tracking-wide">Featured image</div>
                @endif
                <div class="p-5 flex flex-col flex-1">
                    <div class="text-xs uppercase tracking-wide text-gray-500 mb-2">{{ $event->eventTypeLabel() }}</div>
                    <h2 class="text-xl font-semibold text-[#000435] mb-2">{{ $event->title }}</h2>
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
                    <a href="{{ route('events.show', $event->slug) }}" class="mt-auto inline-block text-center bg-[#000435] text-white text-sm px-4 py-2 no-underline">Read more</a>
                </div>
            </article>
        @empty
            <p class="text-gray-500 md:col-span-2">No {{ $tab }} events in this topic yet.</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $rows->links() }}</div>
</div>
@endsection
