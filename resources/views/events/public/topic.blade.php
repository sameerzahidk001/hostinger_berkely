@extends('layouts.app')
@section('title', $topic->name)
@section('content')
<div class="container mx-auto px-4 pt-[100px] pb-16 max-w-5xl">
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
           class="px-4 py-2 border {{ $tab === 'upcoming' ? 'bg-[#000435] text-white border-[#000435]' : 'border-gray-300' }} no-underline">Upcoming</a>
        <a href="{{ route('events.topics.show', ['slug' => $topic->slug, 'tab' => 'past']) }}"
           class="px-4 py-2 border {{ $tab === 'past' ? 'bg-[#000435] text-white border-[#000435]' : 'border-gray-300' }} no-underline">Past</a>
    </div>

    <div class="grid md:grid-cols-2 gap-5">
        @forelse($rows as $event)
            <a href="{{ route('events.show', $event->slug) }}"
               class="block border border-gray-200 bg-white overflow-hidden no-underline hover:shadow-md transition-shadow">
                @if($event->bannerUrl())
                    <img src="{{ $event->bannerUrl() }}" alt="{{ $event->title }}" class="w-full h-40 object-cover bg-[#eef2f7]">
                @else
                    <div class="w-full h-40 bg-[#eef2f7] flex items-center justify-center text-gray-400 text-xs uppercase tracking-wide">Featured image</div>
                @endif
                <div class="p-5">
                    <div class="text-xs uppercase tracking-wide text-gray-500 mb-2">{{ $event->eventTypeLabel() }}</div>
                    <h2 class="text-xl font-semibold text-[#000435] mb-2">{{ $event->title }}</h2>
                    <p class="text-sm text-[#1c5fb8] mb-2">{{ $event->dateRangeLabel() }}</p>
                    <p class="text-xs text-gray-500 mb-2">
                        Location: {{ $event->isPhysical() ? $event->physicalLocationShort() : 'Online' }}
                    </p>
                    @if($event->summary)
                        <p class="text-sm text-gray-600 mb-0">{{ \Illuminate\Support\Str::limit($event->summary, 140) }}</p>
                    @endif
                </div>
            </a>
        @empty
            <p class="text-gray-500 md:col-span-2">No {{ $tab }} events in this topic yet.</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $rows->links() }}</div>
</div>
@endsection
