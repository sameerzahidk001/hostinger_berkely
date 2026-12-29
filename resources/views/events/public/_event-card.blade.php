<article class="events-public-card" style="border:1px solid #e6e1dc;background:#F5F3F1;overflow:hidden;display:flex;flex-direction:column;border-radius:16px;box-shadow:0 10px 24px rgba(0,4,53,0.12);">
    <div class="events-public-card-media" style="position:relative;">
        <a href="{{ route('events.show', $event->slug) }}" style="display:block;position:relative;text-decoration:none;color:inherit;">
            @if($event->bannerUrl())
                <img src="{{ $event->bannerUrl() }}" alt="{{ $event->title }}" class="w-full h-auto object-contain bg-[#eef2f7]" style="display:block;width:100%;height:auto;object-fit:contain;background:#eef2f7;">
            @else
                <div class="w-full h-40 bg-[#eef2f7] flex items-center justify-center text-gray-400 text-xs uppercase tracking-wide" style="height:160px;background:#eef2f7;display:flex;align-items:center;justify-content:center;color:#9ca3af;font-size:12px;letter-spacing:0.08em;text-transform:uppercase;">Featured image</div>
            @endif
            <span class="events-public-card-type" style="position:absolute;left:0;bottom:0;background:#e53935;color:#fff;font-weight:700;font-size:12px;line-height:1;padding:8px 12px;letter-spacing:0.04em;text-transform:uppercase;">{{ $event->eventTypeLabel() }}</span>
            @if(function_exists('event_registered_event_ids') && in_array((int) $event->id, event_registered_event_ids(), true))
                <span class="events-public-card-registered" style="position:absolute;top:10px;right:10px;background:#c00;color:#fff;font-weight:700;font-size:13px;line-height:1;padding:7px 12px;border-radius:2px;letter-spacing:0.01em;">Registered</span>
            @endif
        </a>
    </div>
    <div class="p-4 flex flex-col flex-1" style="padding:14px 16px 16px;display:flex;flex-direction:column;flex:1;background:#F5F3F1;">
        <h2 class="text-base font-semibold text-[#000435] mb-2 leading-snug" style="margin:0 0 4px;color:#000435;font-family:Georgia,'Times New Roman',serif;font-size:18px;font-weight:700;line-height:1.2;">{{ $event->title }}</h2>
        @if($event->cpdCreditsLabel())
            <p class="text-sm text-gray-800 mb-1" style="margin:0 0 4px;color:#1f2937;font-size:12px;font-weight:400;line-height:1.2;display:flex;align-items:center;gap:7px;">
                <img src="{{ asset('images/events/icon-cpd.svg') }}" alt="CPD" width="16" height="16" style="width:16px;height:16px;object-fit:contain;flex:0 0 16px;">
                <span style="font-weight:400;">CPD: {{ $event->cpdCreditsLabel() }}</span>
            </p>
        @endif
        <p class="text-sm text-gray-800 mb-1" style="margin:0 0 4px;color:#1f2937;font-size:14px;line-height:1.2;display:flex;align-items:center;gap:7px;">
            <img src="{{ asset('images/events/icon-calendar.svg') }}" alt="Date" width="18" height="18" style="width:18px;height:18px;object-fit:contain;flex:0 0 18px;">
            <span>{{ $event->listingDateLabel() }}</span>
        </p>
        <p class="text-sm text-gray-800 mb-1" style="margin:0 0 4px;color:#1f2937;font-size:14px;line-height:1.2;display:flex;align-items:center;gap:7px;">
            <img src="{{ asset('images/events/icon-time.svg') }}" alt="Time" width="18" height="18" style="width:18px;height:18px;object-fit:contain;flex:0 0 18px;">
            <span>{{ $event->listingTimeLabel() }}</span>
        </p>
        @if(method_exists($event, 'participantsLabel') && $event->participantsLabel())
            <p class="text-sm text-gray-800 mb-1" style="margin:0 0 4px;color:#1f2937;font-size:14px;line-height:1.2;display:flex;align-items:center;gap:7px;">
                <img src="{{ asset('images/events/icon-people.svg') }}" alt="Participants" width="18" height="18" style="width:18px;height:18px;object-fit:contain;flex:0 0 18px;">
                <span>{{ $event->participantsLabel() }}</span>
            </p>
        @endif
        @if($event->isPhysical() && $event->venueDisplayLabel() !== '')
            <p class="text-sm text-gray-900 mb-1" style="margin:0 0 4px;color:#111827;font-size:14px;line-height:1.2;display:flex;align-items:flex-start;gap:7px;">
                <img src="{{ asset('images/events/icon-location.svg') }}" alt="Venue" width="18" height="18" style="width:18px;height:18px;object-fit:contain;flex:0 0 18px;margin-top:1px;">
                <span>{{ $event->venueDisplayLabel() }}
                <a href="{{ route('events.show', $event->slug) }}#venue" class="text-[#1c5fb8] underline ml-1">(Map)</a></span>
            </p>
        @endif
        @if(! method_exists($event, 'showMemberJoiningFee') || $event->showMemberJoiningFee())
            @include('events.public._attend-fee', ['feeEvent' => $event, 'feeLabel' => 'Member Joining Fee'])
        @endif
        <a href="{{ route('events.show', $event->slug) }}"
           class="mt-auto inline-block text-center bg-[#000435] text-white text-sm px-4 py-2 no-underline"
           style="margin-top:auto;display:block;width:100%;box-sizing:border-box;text-align:center;background:#000435;color:#fff;font-size:14px;font-weight:700;letter-spacing:0.02em;padding:10px 16px;text-decoration:none;border-radius:8px;box-shadow:0 4px 10px rgba(0,4,53,0.18);">Read more</a>
    </div>
</article>
