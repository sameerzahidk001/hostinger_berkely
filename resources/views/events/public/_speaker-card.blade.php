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
                    <a href="{{ $speaker->linkedin_url }}" target="_blank" rel="noopener" title="LinkedIn" class="text-[#0A66C2] text-sm no-underline">in</a>
                @endif
                @if($speaker->instagram_url)
                    <a href="{{ $speaker->instagram_url }}" target="_blank" rel="noopener" title="Instagram" class="text-pink-600 text-sm no-underline">IG</a>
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
