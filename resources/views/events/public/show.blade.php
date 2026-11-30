@extends('layouts.app')
@section('title', $row->title)
@section('content')
<div class="bg-[#000435] text-white pt-[100px] pb-12 px-4 md:px-8 min-[1200px]:px-[72px]">
    <div class="max-w-5xl mx-auto">
        <p class="text-sm text-white/70 mb-3">
            <a href="{{ route('events.index') }}" class="text-white/80 underline">Events</a>
            <span class="mx-1">›</span> {{ $row->title }}
        </p>
        @if($row->subtitle)
            <p class="text-primary_orange text-lg mb-2">{{ $row->subtitle }}</p>
        @endif
        <h1 class="text-3xl md:text-4xl font-bold mb-3">{{ $row->title }}</h1>
        <p class="text-primary_orange text-sm uppercase tracking-wide mb-2">{{ $row->eventTypeLabel() }}</p>
        <p class="text-white/85 mb-1">{{ $row->dateRangeLabel() }}</p>
        <p class="text-white/75 mb-2">{{ $row->locationLabel() }}</p>
        @if($row->topics->isNotEmpty())
            <p class="text-white/80 text-sm mb-0">
                @foreach($row->topics as $topic)
                    <a href="{{ route('events.topics.show', $topic->slug) }}" class="text-white underline mr-3">{{ $topic->name }}</a>
                @endforeach
            </p>
        @endif
    </div>
</div>

<div class="container mx-auto px-4 py-12 max-w-5xl">
    @php $applyOptions = $row->enabledApplyOptions(); @endphp
    @if($applyOptions !== [])
        <section class="mb-12 border border-gray-200 bg-white p-5">
            <h2 class="text-2xl font-bold text-[#000435] mb-2">Apply</h2>
            <p class="text-gray-600 mb-4">
                @if($row->applicationsOpen())
                    Choose how you’d like to take part in this event.
                @else
                    Application window is closed for this event.
                @endif
            </p>
            <div class="flex flex-wrap gap-3">
                @foreach($applyOptions as $key => $label)
                    @if($row->applicationsOpen())
                        <a href="{{ route('events.apply', [$row->slug, $key]) }}"
                           class="inline-block bg-[#000435] text-white px-4 py-2 no-underline text-sm">{{ $label }}</a>
                    @else
                        <span class="inline-block border border-gray-300 text-gray-400 px-4 py-2 text-sm">{{ $label }}</span>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    @if($row->body || $row->summary)
        <section class="mb-12">
            <h2 class="text-2xl font-bold text-[#000435] mb-4">Overview</h2>
            @if($row->summary)
                <p class="text-gray-700 text-lg mb-4">{{ $row->summary }}</p>
            @endif
            @if($row->body)
                <div class="prose max-w-none">{!! $row->body !!}</div>
            @endif
        </section>
    @endif

    @if($row->show_speakers)
        <section class="mb-12" id="speakers">
            <h2 class="text-2xl font-bold text-[#000435] mb-6">Speakers</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse($row->publicSpeakers as $speaker)
                    @php $profileUrl = $speaker->user_id ? route('events.speakers.show', $speaker->user_id) : null; @endphp
                    <article class="border border-gray-200 bg-white p-5">
                        @if($speaker->photoUrl())
                            <img src="{{ $speaker->photoUrl() }}" alt="{{ $speaker->name }}" class="w-20 h-20 object-cover rounded-full mb-3">
                        @else
                            <div class="w-20 h-20 rounded-full bg-[#eef2f7] text-[#000435] flex items-center justify-center font-bold mb-3">
                                {{ mb_strtoupper(mb_substr($speaker->name, 0, 1)) }}
                            </div>
                        @endif
                        <h3 class="text-lg font-semibold text-[#000435] mb-1">
                            @if($profileUrl)
                                <a href="{{ $profileUrl }}" class="text-[#000435] no-underline hover:underline">{{ $speaker->name }}</a>
                            @else
                                {{ $speaker->name }}
                            @endif
                        </h3>
                        @if($speaker->job_title)
                            <p class="text-sm text-gray-600 mb-0">{{ $speaker->job_title }}</p>
                        @endif
                        @if($speaker->organisation)
                            <p class="text-sm text-gray-500 mb-2">{{ $speaker->organisation }}</p>
                        @endif
                        @if($speaker->bio)
                            <p class="text-sm text-gray-600 mb-0">{{ \Illuminate\Support\Str::limit($speaker->bio, 160) }}</p>
                        @endif
                        @if($profileUrl)
                            <a href="{{ $profileUrl }}" class="inline-block mt-3 text-sm text-[#1c5fb8] underline">View profile</a>
                        @endif
                    </article>
                @empty
                    <p class="text-gray-500 sm:col-span-2 lg:col-span-3">Speakers will be announced soon.</p>
                @endforelse
            </div>
        </section>
    @endif

    @if($row->show_agenda)
        <section class="mb-12" id="agenda">
            <h2 class="text-2xl font-bold text-[#000435] mb-6">Agenda</h2>
            @forelse($agendaByDay as $dayKey => $sessions)
                <div class="mb-8">
                    <h3 class="text-lg font-semibold text-[#1c5fb8] mb-3">
                        {{ $dayKey === 'undated' ? 'Programme' : \Carbon\Carbon::parse($dayKey)->format('l, d M Y') }}
                    </h3>
                    <div class="flex flex-col gap-3">
                        @foreach($sessions as $session)
                            <article class="border border-gray-200 bg-white p-4">
                                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                                    <div>
                                        @if($session->timeLabel())
                                            <div class="text-sm font-semibold text-[#000435] mb-1">{{ $session->timeLabel() }}</div>
                                        @endif
                                        <h4 class="text-base font-semibold text-[#222] mb-1">{{ $session->title }}</h4>
                                        @if($session->description)
                                            <p class="text-sm text-gray-600 mb-2">{{ $session->description }}</p>
                                        @endif
                                        @php $linked = $session->linkedSpeakers(); @endphp
                                        @if($linked->isNotEmpty())
                                            <p class="text-xs text-gray-500 mb-0">
                                                Speakers: {{ $linked->pluck('name')->implode(', ') }}
                                            </p>
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-500 shrink-0">
                                        @if($session->room)<div>{{ $session->room }}</div>@endif
                                        @if($session->track)<div>{{ $session->track }}</div>@endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-gray-500">Agenda will be published soon.</p>
            @endforelse
        </section>
    @endif

    <p class="text-sm"><a href="{{ route('events.index') }}" class="text-[#1c5fb8] underline">← All events</a></p>
</div>
@endsection
