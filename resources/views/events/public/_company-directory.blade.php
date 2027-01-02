@php
    $directory = app(\App\Services\EventDirectoryCardService::class)->companies();
    $cards = $directory['cards'];
    $heading = trim((string) ($directoryHeading ?? 'Companies'));
    $intro = (string) ($directoryIntro ?? '');
    $companyBoxStyle = 'border:1px solid #e0c98a;border-radius:16px;padding:18px 16px;background:#fff;box-sizing:border-box;';
@endphp
<style>
    .event-directory-shell {
        width: 100%;
        box-sizing: border-box;
        padding: 28px 1.5rem 2.5rem;
    }
    @media (min-width: 1200px) {
        .event-directory-shell { padding-left: 72px; padding-right: 72px; }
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
    .event-company-directory-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }
    @media (min-width: 800px) {
        .event-company-directory-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (min-width: 1100px) {
        .event-company-directory-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    .event-directory-empty { color: #6b7280; }
</style>
<div class="event-directory-shell" data-event-directory="companies">
    @if($heading !== '')
        <h2 class="text-3xl font-bold text-[#000435] mb-4">{{ $heading }}</h2>
    @endif
    @if(trim(strip_tags($intro)) !== '')
        <div class="text-gray-700 mb-6">{!! render_cms_html($intro) !!}</div>
    @endif
    <form class="event-directory-filters" data-directory-filters onsubmit="return false;">
        <div>
            <label for="company-directory-name">Name</label>
            <input id="company-directory-name" type="search" data-filter-name placeholder="Search by name">
        </div>
        <div>
            <label for="company-directory-country">Country</label>
            <select id="company-directory-country" data-filter-country>
                <option value="">All countries</option>
                @foreach($directory['countries'] as $country)
                    <option value="{{ $country }}">{{ $country }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="company-directory-event">Events</label>
            <select id="company-directory-event" data-filter-event>
                <option value="">All events</option>
                @foreach($directory['events'] as $event)
                    <option value="{{ $event['id'] }}">{{ $event['title'] }}</option>
                @endforeach
            </select>
        </div>
        <button type="button" data-filter-clear>Clear</button>
    </form>
    <div class="event-company-directory-grid" data-directory-grid>
        @forelse($cards as $company)
            <div class="event-company-box flex flex-col items-center text-center" style="{{ $companyBoxStyle }}" data-directory-card
                data-name="{{ mb_strtolower($company['name']) }}"
                data-countries="{{ mb_strtolower(implode('|', $company['countries'] ?? [])) }}"
                data-events="{{ implode(',', $company['event_ids'] ?? []) }}">
                @if(!empty($company['logo']))
                    @if(!empty($company['website']))
                        <a href="{{ $company['website'] }}" target="_blank" rel="noopener noreferrer" class="block mb-3 no-underline">
                            <img src="{{ $company['logo'] }}" alt="{{ $company['name'] }}" class="max-h-16 max-w-full object-contain mx-auto">
                        </a>
                    @else
                        <img src="{{ $company['logo'] }}" alt="{{ $company['name'] }}" class="max-h-16 max-w-full object-contain mx-auto mb-3">
                    @endif
                @endif
                @if(!empty($company['website']))
                    <a href="{{ $company['website'] }}" target="_blank" rel="noopener noreferrer" class="text-[#000435] font-medium underline text-sm">{{ $company['name'] }}</a>
                @else
                    <span class="text-[#000435] font-medium text-sm">{{ $company['name'] }}</span>
                @endif
                @if(!empty($company['country_label']))
                    <div class="text-gray-600 text-xs mt-2">{{ $company['country_label'] }}</div>
                @endif
                @if(!empty($company['bio']))
                    <p class="text-gray-600 text-sm mt-2 mb-0 leading-snug">{{ $company['bio'] }}</p>
                @endif
            </div>
        @empty
            <p class="event-directory-empty">No companies yet.</p>
        @endforelse
    </div>
    <p class="event-directory-empty" data-directory-empty hidden>No companies match these filters.</p>
</div>
@include('events.public._directory-filter-script')
