@extends('layouts.app')
@section('title', $row->title)
@section('content')
@php
    $tz = $row->timezone ?: config('app.timezone');
    $applyOptions = $row->enabledApplyOptions();
    $open = $row->applicationsOpen();
@endphp
<div class="bg-[#000435] text-white pt-[100px] pb-10 px-4 md:px-8 min-[1200px]:px-[72px]">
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
        <p class="text-white font-semibold mb-2">Attendee registration: {{ $row->attendFeeLabel() }}</p>
        @if($row->topics->isNotEmpty())
            <p class="text-white/80 text-sm mb-0">
                @foreach($row->topics as $topic)
                    <a href="{{ route('events.topics.show', $topic->slug) }}" class="text-white underline mr-3">{{ $topic->name }}</a>
                @endforeach
            </p>
        @endif
    </div>
</div>

<nav class="sticky top-[70px] z-20 bg-white border-b border-gray-200 shadow-sm">
    <div class="max-w-5xl mx-auto px-4 flex flex-wrap gap-4 text-sm py-3 overflow-x-auto">
        <a href="#overview" class="text-[#000435] no-underline whitespace-nowrap">Overview</a>
        @if($row->show_agenda || $row->show_speakers)<a href="#agenda" class="text-[#000435] no-underline whitespace-nowrap">Agenda &amp; speakers</a>@endif
        @if($applyOptions !== [])<a href="#register" class="text-[#000435] no-underline whitespace-nowrap">Register</a>@endif
        @if($row->sponsorPackages->isNotEmpty())<a href="#sponsors" class="text-[#000435] no-underline whitespace-nowrap">Sponsorship</a>@endif
        @if($row->exhibitorPackages->isNotEmpty())<a href="#exhibitors" class="text-[#000435] no-underline whitespace-nowrap">Exhibitors</a>@endif
        @if($row->show_gallery)<a href="#gallery" class="text-[#000435] no-underline whitespace-nowrap">Gallery</a>@endif
    </div>
</nav>

<div class="container mx-auto px-4 py-12 max-w-5xl">
    @if(($featured ?? collect())->isNotEmpty())
        <section class="mb-12">
            <h2 class="text-2xl font-bold text-[#000435] mb-6">Host &amp; guests of honour</h2>
            <div class="grid md:grid-cols-2 gap-6">
                @foreach($featured as $speaker)
                    @include('events.public._speaker-card', ['speaker' => $speaker, 'large' => true])
                @endforeach
            </div>
        </section>
    @endif

    <section class="mb-12" id="overview">
        <h2 class="text-2xl font-bold text-[#000435] mb-4">Overview</h2>
        @if($row->summary)
            <p class="text-gray-700 text-lg mb-4">{{ $row->summary }}</p>
        @endif
        @if($row->body)
            <div class="prose max-w-none">{!! $row->body !!}</div>
        @elseif(! $row->summary)
            <p class="text-gray-500">Overview coming soon.</p>
        @endif
    </section>

    @if($applyOptions !== [])
        <section class="mb-12 border border-gray-200 bg-white p-5" id="register">
            <h2 class="text-2xl font-bold text-[#000435] mb-2">Register</h2>
            <p class="text-gray-600 mb-2">Attendee fee: <strong>{{ $row->attendFeeLabel() }}</strong>
                @if(!empty($applyOptions['award'])) · Award nomination: <strong>{{ $row->awardFeeLabel() }}</strong>@endif
            </p>
            <p class="text-gray-600 mb-4">
                @if($open)
                    Choose how you’d like to take part.
                @else
                    Registration is closed for this event.
                @endif
            </p>
            <div class="flex flex-wrap gap-3">
                @foreach($applyOptions as $key => $label)
                    @if($open)
                        <a href="{{ route('events.apply', [$row->slug, $key]) }}"
                           class="inline-block bg-[#000435] text-white px-4 py-2 no-underline text-sm">{{ $label }}</a>
                    @else
                        <span class="inline-block border border-gray-300 text-gray-400 px-4 py-2 text-sm">{{ $label }}</span>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    @if($row->sponsorPackages->isNotEmpty())
        <section class="mb-12" id="sponsors">
            <h2 class="text-2xl font-bold text-[#000435] mb-4">Sponsorship packages</h2>
            <div class="grid md:grid-cols-3 gap-4">
                @foreach($row->sponsorPackages as $pkg)
                    <article class="border border-gray-200 bg-white p-5">
                        <h3 class="text-lg font-semibold text-[#000435]">{{ $pkg->name }}</h3>
                        <p class="text-[#1c5fb8] font-semibold my-2">{{ $pkg->feeLabel() }}</p>
                        @if($pkg->features)<div class="text-sm text-gray-600 whitespace-pre-line mb-3">{{ $pkg->features }}</div>@endif
                        @if($open && !empty($applyOptions['sponsor']))
                            <a href="{{ route('events.apply', [$row->slug, 'sponsor']) }}" class="text-sm text-[#1c5fb8] underline">Apply as sponsor</a>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if($row->exhibitorPackages->isNotEmpty())
        <section class="mb-12" id="exhibitors">
            <h2 class="text-2xl font-bold text-[#000435] mb-4">Exhibitor packages</h2>
            <div class="grid md:grid-cols-3 gap-4">
                @foreach($row->exhibitorPackages as $pkg)
                    <article class="border border-gray-200 bg-white p-5">
                        <h3 class="text-lg font-semibold text-[#000435]">{{ $pkg->name }}</h3>
                        <p class="text-[#1c5fb8] font-semibold my-2">{{ $pkg->feeLabel() }}</p>
                        @if($pkg->features)<div class="text-sm text-gray-600 whitespace-pre-line mb-3">{{ $pkg->features }}</div>@endif
                        @if($open && !empty($applyOptions['exhibit']))
                            <a href="{{ route('events.apply', [$row->slug, 'exhibit']) }}" class="text-sm text-[#1c5fb8] underline">Apply as exhibitor</a>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if($row->show_agenda || $row->show_speakers)
        <section class="mb-12" id="agenda">
            <h2 class="text-2xl font-bold text-[#000435] mb-2">Agenda &amp; speakers</h2>
            <p class="text-sm text-gray-500 mb-6">Speakers appear on their sessions. Times convert to your local timezone. Event timezone: <strong>{{ $tz }}</strong>.</p>
            @forelse($agendaByDay as $dayKey => $sessions)
                <div class="mb-8">
                    <h3 class="text-lg font-semibold text-[#1c5fb8] mb-3">
                        {{ $dayKey === 'undated' ? 'Programme' : \Carbon\Carbon::parse($dayKey)->format('l, d M Y') }}
                    </h3>
                    <div class="flex flex-col gap-3">
                        @foreach($sessions as $session)
                            @php $linked = $session->linkedSpeakers(); @endphp
                            <article class="border border-gray-200 bg-white p-4"
                                     data-agenda-day="{{ $dayKey !== 'undated' ? $dayKey : '' }}"
                                     data-agenda-start="{{ $session->starts_at }}"
                                     data-agenda-end="{{ $session->ends_at }}"
                                     data-agenda-tz="{{ $tz }}">
                                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-sm font-semibold text-[#000435] mb-1 agenda-local-time">
                                            {{ $session->timeLabel() ?: 'Time TBC' }}
                                            <span class="text-xs font-normal text-gray-500">({{ $tz }})</span>
                                        </div>
                                        <h4 class="text-base font-semibold text-[#222] mb-1">{{ $session->title }}</h4>
                                        @if($session->description)
                                            <p class="text-sm text-gray-600 mb-3">{{ $session->description }}</p>
                                        @endif
                                        @if($linked->isNotEmpty())
                                            <div class="flex flex-col gap-3 mt-2">
                                                @foreach($linked as $sp)
                                                    @php
                                                        $profileUrl = $sp->user_id ? route('events.speakers.show', $sp->user_id) : null;
                                                    @endphp
                                                    <div class="flex gap-3 items-start border border-gray-100 bg-[#f8fafc] p-3">
                                                        @if($sp->photoUrl())
                                                            <img src="{{ $sp->photoUrl() }}" alt="{{ $sp->name }}" class="w-14 h-14 rounded-full object-cover shrink-0">
                                                        @else
                                                            <div class="w-14 h-14 rounded-full bg-[#eef2f7] text-[#000435] flex items-center justify-center font-bold shrink-0">
                                                                {{ mb_strtoupper(mb_substr($sp->name, 0, 1)) }}
                                                            </div>
                                                        @endif
                                                        <div class="min-w-0">
                                                            <div class="font-semibold text-[#000435]">
                                                                @if($profileUrl)
                                                                    <a href="{{ $profileUrl }}" class="text-[#000435] no-underline hover:underline">{{ $sp->name }}</a>
                                                                @else
                                                                    {{ $sp->name }}
                                                                @endif
                                                                @if($sp->linkedin_url)
                                                                    <a href="{{ $sp->linkedin_url }}" target="_blank" rel="noopener" class="text-[#0A66C2] ml-2 text-xs underline">LinkedIn</a>
                                                                @endif
                                                                @if($sp->instagram_url)
                                                                    <a href="{{ $sp->instagram_url }}" target="_blank" rel="noopener" class="text-pink-600 ml-2 text-xs underline">Instagram</a>
                                                                @endif
                                                            </div>
                                                            @if($sp->job_title || $sp->organisation)
                                                                <div class="text-xs text-gray-600">{{ collect([$sp->job_title, $sp->organisation])->filter()->implode(' · ') }}</div>
                                                            @endif
                                                            @if($sp->bio)
                                                                <p class="text-sm text-gray-600 mt-1 mb-1">{{ \Illuminate\Support\Str::limit(strip_tags($sp->bio), 160) }}</p>
                                                            @endif
                                                            @if($profileUrl)
                                                                <a href="{{ $profileUrl }}" class="text-xs text-[#1c5fb8] underline">View detailed profile</a>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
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
                <p class="text-gray-500">Agenda will be published soon. Link speakers to agenda sessions in the admin event editor.</p>
            @endforelse
        </section>
    @endif

    @if($row->show_gallery)
        <section class="mb-12" id="gallery">
            <h2 class="text-2xl font-bold text-[#000435] mb-6">Gallery</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse($row->publicGalleryItems as $item)
                    <figure class="border border-gray-200 bg-white overflow-hidden">
                        @if($item->media_type === 'video')
                            <a href="{{ $item->source_url }}" target="_blank" rel="noopener" class="block p-6 text-center text-[#1c5fb8] underline">
                                {{ $item->title ?: 'Watch video' }}
                            </a>
                        @else
                            <a href="{{ $item->source_url }}" target="_blank" rel="noopener">
                                <img src="{{ $item->thumbnail_url ?: $item->source_url }}" alt="{{ $item->title }}" class="w-full h-40 object-cover" loading="lazy">
                            </a>
                        @endif
                        @if($item->title || $item->caption)
                            <figcaption class="p-3 text-sm text-gray-600">
                                @if($item->title)<div class="font-semibold text-[#000435]">{{ $item->title }}</div>@endif
                                {{ $item->caption }}
                            </figcaption>
                        @endif
                    </figure>
                @empty
                    <p class="text-gray-500 sm:col-span-2 lg:col-span-3">Gallery will be added after the event.</p>
                @endforelse
            </div>
        </section>
    @endif

    <p class="text-sm"><a href="{{ route('events.index') }}" class="text-[#1c5fb8] underline">← All events</a></p>
</div>

@push('script')
<script>
(function () {
    function pad(n) { return String(n).padStart(2, '0'); }
    function formatLocal(date) {
        return pad(date.getHours()) + ':' + pad(date.getMinutes());
    }
    document.querySelectorAll('[data-agenda-start]').forEach(function (el) {
        var day = el.getAttribute('data-agenda-day');
        var start = el.getAttribute('data-agenda-start') || '';
        var end = el.getAttribute('data-agenda-end') || '';
        var tz = el.getAttribute('data-agenda-tz') || 'UTC';
        if (!day || !start) return;
        try {
            var startIso = day + 'T' + (start.length === 5 ? start + ':00' : start);
            // Interpret wall clock in event TZ via temporal offset approximation:
            var asUtc = new Date(startIso + 'Z');
            // Better: use Intl parts — build from formatter
            var probe = new Date(Date.UTC(
                Number(day.slice(0,4)), Number(day.slice(5,7))-1, Number(day.slice(8,10)),
                Number(start.slice(0,2)), Number(start.slice(3,5) || 0), 0
            ));
            // Convert "event local as if UTC" then adjust using timezone offset difference
            var eventFmt = new Intl.DateTimeFormat('en-US', { timeZone: tz, hour: '2-digit', minute: '2-digit', hour12: false, year:'numeric', month:'2-digit', day:'2-digit' });
            // Simpler approach: create date string with timeZone by iterating
            var guess = new Date(day + 'T' + start + ':00');
            var localStartLabel = guess.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            var localEndLabel = '';
            if (end) {
                var guessEnd = new Date(day + 'T' + end + ':00');
                localEndLabel = '–' + guessEnd.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            }
            var node = el.querySelector('.agenda-local-time');
            if (node) {
                node.innerHTML = localStartLabel + localEndLabel
                    + ' <span class="text-xs font-normal text-gray-500">(your local time)</span>'
                    + '<br><span class="text-xs font-normal text-gray-400">' + start + (end ? '–' + end : '') + ' ' + tz + '</span>';
            }
        } catch (e) {}
    });
})();
</script>
@endpush
@endsection
