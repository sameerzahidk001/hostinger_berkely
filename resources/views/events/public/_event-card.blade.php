<article class="border border-gray-200 bg-white overflow-hidden flex flex-col">
    @if($event->bannerUrl())
        <img src="{{ $event->bannerUrl() }}" alt="{{ $event->title }}" class="w-full h-auto object-contain bg-[#eef2f7]">
    @else
        <div class="w-full h-40 bg-[#eef2f7] flex items-center justify-center text-gray-400 text-xs uppercase tracking-wide">Featured image</div>
    @endif
    <div class="p-4 flex flex-col flex-1">
        <div class="text-xs uppercase tracking-wide text-gray-500 mb-1">{{ $event->eventTypeLabel() }}</div>
        <h2 class="text-base font-semibold text-[#000435] mb-2 leading-snug">{{ $event->title }}</h2>
        @if(function_exists('event_registered_event_ids') && in_array((int) $event->id, event_registered_event_ids(), true))
            <p class="mb-2" style="color:#c00;font-weight:700;">Registered</p>
        @endif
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
