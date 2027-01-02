@php
    $directory = app(\App\Services\EventDirectoryCardService::class)->speakers();
    $cards = $directory['cards'];
    $heading = trim((string) ($directoryHeading ?? 'Speakers'));
    $intro = (string) ($directoryIntro ?? '');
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
    .event-people-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    @media (min-width: 640px) {
        .event-people-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 900px) {
        .event-people-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (min-width: 1200px) {
        .event-people-grid {
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
        }
    }
    .event-people-card {
        background: #fff;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 10px 28px rgba(0, 4, 53, 0.08);
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .event-people-photo {
        position: relative;
        width: 100%;
        aspect-ratio: 1 / 1;
        background: #eef2f7;
        overflow: hidden;
    }
    .event-people-photo a.event-people-photo-link,
    .event-people-photo picture,
    .event-people-photo img,
    .event-people-fallback {
        display: block;
        width: 100%;
        height: 100%;
    }
    .event-people-photo img {
        object-fit: cover;
        object-position: center top;
    }
    .event-people-flags {
        position: absolute;
        left: 8px;
        bottom: 8px;
        display: flex;
        align-items: center;
        gap: 4px;
        z-index: 2;
    }
    .event-people-flags img {
        width: 28px;
        height: 20px;
        object-fit: cover;
        border-radius: 3px;
        background: #fff;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
    }
    .event-people-fallback {
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eef2f7;
        color: #000435;
        font-weight: 700;
        font-size: 40px;
    }
    .event-people-actions {
        position: absolute;
        right: 8px;
        bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
        z-index: 2;
    }
    .event-people-actions a {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18);
    }
    .event-people-actions a.event-people-linkedin { background: #0A66C2; }
    .event-people-actions a.event-people-instagram { background: #E1306C; }
    .event-people-actions a.event-people-profile { background: #1c7ed6; }
    .event-people-actions svg {
        width: 18px;
        height: 18px;
        display: block;
    }
    .event-people-body {
        padding: 12px 12px 14px;
        display: flex;
        flex-direction: column;
        flex: 1;
    }
    .event-people-name {
        font-family: Canela, canela, Georgia, serif;
        font-size: 20px;
        line-height: 1.15;
        font-weight: 700;
        color: #000435;
        margin: 0 0 6px;
    }
    .event-people-name a {
        color: inherit;
        text-decoration: none;
    }
    .event-people-summary {
        font-size: 13px;
        line-height: 1.35;
        color: #6b7280;
        margin: 0 0 2px;
    }
    .event-people-company {
        font-size: 13px;
        line-height: 1.35;
        color: #6b7280;
        margin: 0 0 10px;
    }
    .event-directory-filters {
        display: grid;
        grid-template-columns: 1fr;
        gap: 10px;
        margin: 0 0 22px;
    }
    @media (min-width: 800px) {
        .event-directory-filters { grid-template-columns: 1.4fr 1fr 1.4fr auto; align-items: end; }
    }
    .event-directory-filters label {
        display: block;
        font-size: 13px;
        color: #000435;
        margin-bottom: 4px;
        font-weight: 600;
    }
    .event-directory-filters input,
    .event-directory-filters select {
        width: 100%;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        padding: 8px 10px;
        background: #fff;
        color: #000435;
    }
    .event-directory-filters button {
        border: 0;
        border-radius: 8px;
        padding: 9px 14px;
        background: #000435;
        color: #fff;
        cursor: pointer;
    }
    .event-directory-empty { color: #6b7280; }
</style>
<div class="event-people-shell" data-event-directory="speakers" data-directory-page-size="60">
    @if($heading !== '')
        <h2 class="text-3xl font-bold text-[#000435] mb-4">{{ $heading }}</h2>
    @endif
    @if(trim(strip_tags($intro)) !== '')
        <div class="text-gray-700 mb-6">{!! render_cms_html($intro) !!}</div>
    @endif
    <form class="event-directory-filters" data-directory-filters onsubmit="return false;">
        <div>
            <label for="speaker-directory-name">Name</label>
            <input id="speaker-directory-name" type="search" data-filter-name placeholder="Search by name">
        </div>
        <div>
            <label for="speaker-directory-country">Country</label>
            <select id="speaker-directory-country" data-filter-country>
                <option value="">All countries</option>
                @foreach($directory['countries'] as $country)
                    <option value="{{ $country }}">{{ $country }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="speaker-directory-event">Events</label>
            @include('events.public._directory-event-find', ['eventInputId' => 'speaker-directory-event', 'events' => $directory['events']])
        </div>
        <button type="button" data-filter-clear>Clear</button>
    </form>
    <div class="event-people-grid" data-directory-grid>
        @forelse($cards as $person)
            @php
                $initial = mb_strtoupper(mb_substr((string) $person['name'], 0, 1));
                $jobTitle = trim((string) ($person['job_title'] ?? ''));
                $organisation = trim((string) ($person['organisation'] ?? ''));
                $hasLinks = !empty($person['linkedin']) || !empty($person['instagram']) || !empty($person['profile_url']);
            @endphp
            <article class="event-people-card" data-directory-card
                data-name="{{ mb_strtolower($person['name'] . ' ' . $jobTitle . ' ' . $organisation) }}"
                data-countries="{{ mb_strtolower(implode('|', $person['countries'] ?? [])) }}"
                data-events="{{ implode(',', $person['event_ids'] ?? []) }}">
                <div class="event-people-photo">
                    @if(!empty($person['photo']))
                        @if(!empty($person['profile_url']))
                            <a href="{{ $person['profile_url'] }}" class="event-people-photo-link">
                                <img src="{{ $person['photo'] }}" alt="{{ $person['name'] }}" width="480" height="480" onerror="var wrap=this.closest('.event-people-photo'); this.style.display='none'; if(this.parentNode&&this.parentNode.tagName==='A'){this.parentNode.style.display='none';} var fb=wrap&&wrap.querySelector('.event-people-fallback'); if(fb){fb.style.display='flex';}">
                            </a>
                        @else
                            <img src="{{ $person['photo'] }}" alt="{{ $person['name'] }}" width="480" height="480" onerror="var wrap=this.closest('.event-people-photo'); this.style.display='none'; var fb=wrap&&wrap.querySelector('.event-people-fallback'); if(fb){fb.style.display='flex';}">
                        @endif
                        <div class="event-people-fallback" style="display:none;">{{ $initial }}</div>
                    @else
                        <div class="event-people-fallback">{{ $initial }}</div>
                    @endif
                    @if(!empty($person['country_flags']))
                        <div class="event-people-flags">
                            @foreach($person['country_flags'] as $flag)
                                <img src="{{ $flag['url'] }}" alt="{{ $flag['name'] }}" title="{{ $flag['name'] }}" width="28" height="20" onerror="this.style.display='none';">
                            @endforeach
                        </div>
                    @endif
                    @if($hasLinks)
                        <div class="event-people-actions">
                            @if(!empty($person['linkedin']))
                                <a href="{{ $person['linkedin'] }}" class="event-people-linkedin" target="_blank" rel="noopener" title="LinkedIn" aria-label="LinkedIn">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.63-1.85 3.36-1.85 3.6 0 4.27 2.37 4.27 5.45v6.29zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.79 0 0 .77 0 1.72v20.56C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.72V1.72C24 .77 23.2 0 22.22 0z"/></svg>
                                </a>
                            @endif
                            @if(!empty($person['instagram']))
                                <a href="{{ $person['instagram'] }}" class="event-people-instagram" target="_blank" rel="noopener" title="Instagram" aria-label="Instagram">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4zm10 1.8H7A2.2 2.2 0 0 0 4.8 7v10A2.2 2.2 0 0 0 7 19.2h10a2.2 2.2 0 0 0 2.2-2.2V7A2.2 2.2 0 0 0 17 4.8zM12 8.2A3.8 3.8 0 1 1 8.2 12 3.8 3.8 0 0 1 12 8.2zm0 1.6A2.2 2.2 0 1 0 14.2 12 2.2 2.2 0 0 0 12 9.8zm4.55-2.95a.95.95 0 1 1-.95.95.95.95 0 0 1 .95-.95z"/></svg>
                                </a>
                            @endif
                            @if(!empty($person['profile_url']))
                                <a href="{{ $person['profile_url'] }}" class="event-people-profile" title="Public profile" aria-label="Public profile">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M13.2 5.2 20 12l-6.8 6.8-1.4-1.4 4.4-4.4H4v-2h12.2l-4.4-4.4 1.4-1.4z"/></svg>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
                <div class="event-people-body">
                    <h3 class="event-people-name">
                        @if(!empty($person['profile_url']))
                            <a href="{{ $person['profile_url'] }}">{{ $person['name'] }}</a>
                        @else
                            {{ $person['name'] }}
                        @endif
                    </h3>
                    @if($jobTitle !== '')
                        <p class="event-people-summary">{{ $jobTitle }}</p>
                    @endif
                    @if($organisation !== '')
                        <p class="event-people-company">{{ $organisation }}</p>
                    @endif
                </div>
            </article>
        @empty
            <p class="event-directory-empty">No active speakers yet.</p>
        @endforelse
    </div>
    <p class="event-directory-empty" data-directory-empty hidden>No speakers match these filters.</p>
    <div class="event-directory-pager" data-directory-pager hidden></div>
</div>
@include('events.public._directory-filter-script')
