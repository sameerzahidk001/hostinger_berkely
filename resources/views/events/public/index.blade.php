@extends('layouts.app')
@section('title', 'Events')
@section('content')
<div class="container mx-auto px-4 pt-[100px] pb-16 max-w-5xl">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">What’s On</h1>
    <p class="text-gray-600 mb-6">Browse Berkeley events. Open an event for speakers and agenda.</p>

    <div class="flex gap-3 mb-8 text-sm">
        <a href="{{ route('events.index', ['tab' => 'upcoming']) }}"
           class="px-4 py-2 border {{ $tab === 'upcoming' ? 'bg-[#000435] text-white border-[#000435]' : 'border-gray-300' }} no-underline">Upcoming</a>
        <a href="{{ route('events.index', ['tab' => 'past']) }}"
           class="px-4 py-2 border {{ $tab === 'past' ? 'bg-[#000435] text-white border-[#000435]' : 'border-gray-300' }} no-underline">Past</a>
    </div>

    <div class="grid md:grid-cols-2 gap-5">
        @forelse($rows as $event)
            <a href="{{ route('events.show', $event->slug) }}"
               class="block border border-gray-200 bg-white p-5 no-underline hover:shadow-md transition-shadow">
                <div class="text-xs uppercase tracking-wide text-gray-500 mb-2">{{ $event->eventTypeLabel() }} · {{ $event->locationLabel() }}</div>
                <h2 class="text-xl font-semibold text-[#000435] mb-2">{{ $event->title }}</h2>
                <p class="text-sm text-[#1c5fb8] mb-2">{{ $event->dateRangeLabel() }}</p>
                @if($event->summary)
                    <p class="text-sm text-gray-600 mb-2">{{ \Illuminate\Support\Str::limit($event->summary, 140) }}</p>
                @endif
                @php $opts = $event->enabledApplyOptions(); @endphp
                @if($opts !== [])
                    <p class="text-xs text-gray-500 mb-0">Apply: {{ collect($opts)->keys()->map(fn ($k) => \App\Models\EventApplication::typeLabel($k))->implode(' · ') }}</p>
                @endif
            </a>
        @empty
            <p class="text-gray-500 md:col-span-2">No {{ $tab }} events published yet.</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $rows->links() }}</div>
</div>
@endsection
