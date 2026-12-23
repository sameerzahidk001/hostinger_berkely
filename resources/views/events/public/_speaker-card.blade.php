@php
    $large = !empty($large);
    $profileUrl = $speaker->publicProfileUrl();
@endphp
<article class="border border-gray-200 bg-white p-5 {{ $large ? 'md:p-6' : '' }}">
    <div class="flex {{ $large ? 'flex-col sm:flex-row gap-4' : 'flex-col' }}">
        @if($speaker->photoUrl())
            @if($profileUrl)
                <a href="{{ $profileUrl }}" class="shrink-0 mb-3 inline-block">
                    <img src="{{ $speaker->photoUrl() }}" alt="{{ $speaker->name }}"
                         class="{{ $large ? 'w-28 h-28' : 'w-20 h-20' }} object-cover rounded-full">
                </a>
            @else
                <img src="{{ $speaker->photoUrl() }}" alt="{{ $speaker->name }}"
                     class="{{ $large ? 'w-28 h-28' : 'w-20 h-20' }} object-cover rounded-full mb-3 shrink-0">
            @endif
        @else
            <div class="{{ $large ? 'w-28 h-28 text-2xl' : 'w-20 h-20' }} rounded-full bg-[#eef2f7] text-[#000435] flex items-center justify-center font-bold mb-3 shrink-0">
                {{ mb_strtoupper(mb_substr($speaker->name, 0, 1)) }}
            </div>
        @endif
        <div>
            @if($speaker->featured_role)
                <div class="text-xs uppercase tracking-wide text-[#1c5fb8] mb-1">{{ str_replace('_', ' ', $speaker->featured_role) }}</div>
            @endif
            <h3 class="{{ $large ? 'text-xl' : 'text-lg' }} font-semibold text-[#000435] mb-1 flex flex-wrap items-center gap-2">
                @if($profileUrl)
                    <a href="{{ $profileUrl }}" class="text-[#000435] underline hover:opacity-90">{{ $speaker->name }}</a>
                @else
                    {{ $speaker->name }}
                @endif
                @if($speaker->linkedin_url)
                    <a href="{{ $speaker->linkedin_url }}" target="_blank" rel="noopener" title="LinkedIn" aria-label="LinkedIn" class="inline-flex no-underline">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="#0A66C2" d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.63-1.85 3.36-1.85 3.6 0 4.27 2.37 4.27 5.45v6.29zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.79 0 0 .77 0 1.72v20.56C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.72V1.72C24 .77 23.2 0 22.22 0z"/></svg>
                    </a>
                @endif
                @if($profileUrl)
                    <a href="{{ $profileUrl }}" title="Public profile" aria-label="Public profile" class="inline-flex no-underline">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="#000435" d="M12 12a4.5 4.5 0 1 0-4.5-4.5A4.5 4.5 0 0 0 12 12zm0 2.25c-3.6 0-6.75 1.8-6.75 4.05V20h13.5v-1.7c0-2.25-3.15-4.05-6.75-4.05z"/></svg>
                    </a>
                @endif
                @if($speaker->instagram_url)
                    <a href="{{ $speaker->instagram_url }}" target="_blank" rel="noopener" title="Instagram" aria-label="Instagram" class="inline-flex no-underline">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="#E1306C" d="M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4zm10 1.8H7A2.2 2.2 0 0 0 4.8 7v10A2.2 2.2 0 0 0 7 19.2h10a2.2 2.2 0 0 0 2.2-2.2V7A2.2 2.2 0 0 0 17 4.8zM12 8.2A3.8 3.8 0 1 1 8.2 12 3.8 3.8 0 0 1 12 8.2zm0 1.6A2.2 2.2 0 1 0 14.2 12 2.2 2.2 0 0 0 12 9.8zm4.55-2.95a.95.95 0 1 1-.95.95.95.95 0 0 1 .95-.95z"/></svg>
                    </a>
                @endif
            </h3>
            @if($speaker->credentials)
                <p class="text-xs text-gray-500 mb-1">{{ $speaker->credentials }}</p>
            @endif
            @if($speaker->job_title)
                <p class="text-sm text-gray-600 mb-0">{{ $speaker->job_title }}</p>
            @endif
            @if($speaker->organisation)
                <p class="text-sm text-gray-500 mb-2">{{ $speaker->organisation }}</p>
            @endif
            @if($speaker->bio)
                <p class="text-sm text-gray-600 mb-2">{{ \Illuminate\Support\Str::limit(strip_tags($speaker->bio), $large ? 280 : 140) }}</p>
            @endif
            @if($profileUrl)
                <a href="{{ $profileUrl }}" class="text-xs text-[#1c5fb8] underline">View detailed profile</a>
            @endif
        </div>
    </div>
</article>
