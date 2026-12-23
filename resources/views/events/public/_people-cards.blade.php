@php
    $people = app(\App\Services\EventPeopleCardService::class);
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $cards = $people->cardsFromConfig($cardConfig);
    $heading = trim((string) ($cardConfig['title'] ?? ''));
    $intro = (string) ($cardConfig['description'] ?? '');
@endphp
<style>
    .event-people-shell {
        width: 100%;
        box-sizing: border-box;
        padding: 28px 1.5rem 2.5rem;
    }
    @media (min-width: 1200px) {
        .event-people-shell {
            padding-left: 72px;
            padding-right: 72px;
        }
    }
    .event-people-icons {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 10px;
    }
    .event-people-icons a {
        display: inline-flex;
        width: 28px;
        height: 28px;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }
    .event-people-icons svg {
        width: 22px;
        height: 22px;
        display: block;
    }
</style>
<div class="event-people-shell">
    @if($heading !== '')
        <h2 class="text-3xl font-bold text-[#000435] mb-4">{{ $heading }}</h2>
    @endif
    @if(trim(strip_tags($intro)) !== '')
        <div class="text-gray-700 mb-6">{!! render_cms_html($intro) !!}</div>
    @endif
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($cards as $person)
            <article class="border border-gray-200 bg-white p-5">
                <div class="flex flex-col">
                    @if(!empty($person['photo']))
                        @if(!empty($person['profile_url']))
                            <a href="{{ $person['profile_url'] }}" class="shrink-0 mb-3 inline-block">
                                <img src="{{ $person['photo'] }}" alt="{{ $person['name'] }}" class="w-20 h-20 object-cover rounded-full">
                            </a>
                        @else
                            <img src="{{ $person['photo'] }}" alt="{{ $person['name'] }}" class="w-20 h-20 object-cover rounded-full mb-3 shrink-0">
                        @endif
                    @else
                        <div class="w-20 h-20 rounded-full bg-[#eef2f7] text-[#000435] flex items-center justify-center font-bold mb-3 shrink-0">
                            {{ mb_strtoupper(mb_substr($person['name'], 0, 1)) }}
                        </div>
                    @endif
                    @if(!empty($person['role']))
                        <div class="text-xs uppercase tracking-wide text-[#1c5fb8] mb-1">{{ $person['role'] }}</div>
                    @endif
                    <h3 class="text-lg font-semibold text-[#000435] mb-1">
                        @if(!empty($person['profile_url']))
                            <a href="{{ $person['profile_url'] }}" class="text-[#000435] underline hover:opacity-90">{{ $person['name'] }}</a>
                        @else
                            {{ $person['name'] }}
                        @endif
                    </h3>
                    @if(!empty($person['job_title']))
                        <p class="text-sm text-gray-600 mb-0">{{ $person['job_title'] }}</p>
                    @endif
                    @if(!empty($person['organisation']))
                        <p class="text-sm text-gray-500 mb-2">{{ $person['organisation'] }}</p>
                    @endif
                    @if(!empty($person['bio']))
                        <p class="text-sm text-gray-600 mb-2">{{ \Illuminate\Support\Str::limit(strip_tags($person['bio']), 140) }}</p>
                    @endif
                    <div class="event-people-icons">
                        @if(!empty($person['linkedin']))
                            <a href="{{ $person['linkedin'] }}" target="_blank" rel="noopener" title="LinkedIn" aria-label="LinkedIn">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#0A66C2" d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.63-1.85 3.36-1.85 3.6 0 4.27 2.37 4.27 5.45v6.29zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.79 0 0 .77 0 1.72v20.56C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.72V1.72C24 .77 23.2 0 22.22 0z"/></svg>
                            </a>
                        @endif
                        @if(!empty($person['profile_url']))
                            <a href="{{ $person['profile_url'] }}" title="Public profile" aria-label="Public profile">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#000435" d="M12 12a4.5 4.5 0 1 0-4.5-4.5A4.5 4.5 0 0 0 12 12zm0 2.25c-3.6 0-6.75 1.8-6.75 4.05V20h13.5v-1.7c0-2.25-3.15-4.05-6.75-4.05z"/></svg>
                            </a>
                        @endif
                        @if(!empty($person['instagram']))
                            <a href="{{ $person['instagram'] }}" target="_blank" rel="noopener" title="Instagram" aria-label="Instagram">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#E1306C" d="M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4zm10 1.8H7A2.2 2.2 0 0 0 4.8 7v10A2.2 2.2 0 0 0 7 19.2h10a2.2 2.2 0 0 0 2.2-2.2V7A2.2 2.2 0 0 0 17 4.8zM12 8.2A3.8 3.8 0 1 1 8.2 12 3.8 3.8 0 0 1 12 8.2zm0 1.6A2.2 2.2 0 1 0 14.2 12 2.2 2.2 0 0 0 12 9.8zm4.55-2.95a.95.95 0 1 1-.95.95.95.95 0 0 1 .95-.95z"/></svg>
                            </a>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <p class="text-gray-500 sm:col-span-2 lg:col-span-3">No speakers or members selected.</p>
        @endforelse
    </div>
</div>
