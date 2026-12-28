@php
    $listing = app(\App\Services\EventListingService::class);
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $filters = $listing->resolveFilters(request(), $cardConfig);
    $rows = $listing->paginate($filters);
    if (! isset($GLOBALS['berkeley_shown_event_card_ids']) || ! is_array($GLOBALS['berkeley_shown_event_card_ids'])) {
        $GLOBALS['berkeley_shown_event_card_ids'] = [];
    }
    $pageEventIds = collect($rows->items())->map(fn ($event) => (int) $event->id)->all();
    $freshEventIds = array_values(array_diff($pageEventIds, $GLOBALS['berkeley_shown_event_card_ids']));
    $skipDuplicateEventCards = $pageEventIds !== [] && $freshEventIds === [];
    if (! $skipDuplicateEventCards) {
        $GLOBALS['berkeley_shown_event_card_ids'] = array_values(array_unique(array_merge(
            $GLOBALS['berkeley_shown_event_card_ids'],
            $pageEventIds
        )));
    }
    $topics = $listing->topics();
    $allowedTopics = array_values(array_filter((array) ($filters['allowed_topics'] ?? [])));
    if ($allowedTopics !== []) {
        $topics = $topics->filter(fn ($topic) => in_array((string) $topic->slug, $allowedTopics, true))->values();
    }
    $showTypeFilter = ! empty($filters['show_type_filter']);
    $showTopicFilter = ! empty($filters['show_topic_filter']);
    $year = (int) now()->format('Y');
    $tab = $filters['tab'];
    $showTabs = ! empty($filters['show_tabs']);
    $showFilters = ! empty($filters['show_filters']);
    $onEventsListing = request()->routeIs('events.index', 'events.upcoming', 'events.past');
    $queryKeep = request()->except(['page', 'tab']);
    $currentUrl = url()->current();
    $tabUrl = function (string $nextTab) use ($onEventsListing, $queryKeep, $currentUrl) {
        if ($onEventsListing && $nextTab === 'all') {
            return route('events.index', array_merge($queryKeep, ['tab' => 'all']));
        }
        if ($onEventsListing && $nextTab === 'upcoming') {
            return route('events.upcoming', array_merge($queryKeep, ['tab' => 'upcoming']));
        }
        if ($onEventsListing && $nextTab === 'past') {
            return route('events.past', array_merge($queryKeep, ['tab' => 'past']));
        }

        return $currentUrl . '?' . http_build_query(array_merge($queryKeep, ['tab' => $nextTab]));
    };
    $resetUrl = $onEventsListing
        ? ($tab === 'past' ? route('events.past') : ($tab === 'all' ? route('events.index') : route('events.upcoming')))
        : $currentUrl;
    $heading = $filters['title'] !== '' ? $filters['title'] : ($cardConfig['title'] ?? '');
    $emptyLabel = $tab === 'all' ? 'events' : $tab . ' events';
    $needsOffset = ! empty($needsOffset);
@endphp
<style>
    .events-listing-shell {
        width: 100%;
        box-sizing: border-box;
        padding: 20px 1.5rem 1.25rem;
    }
    .events-listing-shell.is-offset {
        padding-top: 88px;
    }
    @media (min-width: 1200px) {
        .events-listing-shell {
            padding-left: 72px;
            padding-right: 72px;
        }
    }
    .events-four-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
    }
    @media (min-width: 640px) {
        .events-four-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 1024px) {
        .events-four-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
</style>
@if(empty($skipDuplicateEventCards))
<div class="events-listing-shell {{ $needsOffset ? 'is-offset' : '' }}">
    @if($heading !== '')
        <h2 class="text-3xl font-bold text-[#000435] mb-5">{{ $heading }}</h2>
    @endif
    @if(! empty($filters['description']))
        <div class="text-gray-700 mb-5">{!! render_cms_html($filters['description']) !!}</div>
    @endif

    @if($showTabs)
        <div class="flex flex-wrap gap-3 mb-5 text-sm">
            @if(($filters['scope'] ?? '') === 'all')
                <a href="{{ $tabUrl('all') }}"
                   class="px-4 py-2 border no-underline {{ $tab === 'all' ? 'bg-crimson text-white border-crimson' : 'border-crimson text-crimson bg-white' }}">All</a>
            @endif
            <a href="{{ $tabUrl('upcoming') }}"
               class="px-4 py-2 border no-underline {{ $tab === 'upcoming' ? 'bg-crimson text-white border-crimson' : 'border-crimson text-crimson bg-white' }}">Upcoming</a>
            <a href="{{ $tabUrl('past') }}"
               class="px-4 py-2 border no-underline {{ $tab === 'past' ? 'bg-crimson text-white border-crimson' : 'border-crimson text-crimson bg-white' }}">Past</a>
        </div>
    @endif

    @if($showFilters || $showTypeFilter || $showTopicFilter)
        <form method="GET" action="{{ $currentUrl }}"
              class="mb-8 border border-gray-200 bg-white p-3 flex flex-col lg:flex-row lg:flex-nowrap lg:items-end gap-3 text-sm overflow-x-auto">
            @if($showFilters)
            <div class="min-w-[8.5rem] flex-1">
                <label class="block text-xs text-gray-500 mb-1">When</label>
                <select name="year" class="js-type-find w-full border p-2" data-placeholder="Type to find year">
                    <option value="all" @selected(($filters['year'] ?? 'all')==='all')>All years</option>
                    <option value="this" @selected(($filters['year'] ?? '')==='this')>This year ({{ $year }})</option>
                    <option value="next" @selected(($filters['year'] ?? '')==='next')>Next year</option>
                    <option value="last" @selected(($filters['year'] ?? '')==='last')>Last year ({{ ((int) $year) - 1 }})</option>
                    <option value="custom" @selected(($filters['year'] ?? '')==='custom')>Custom range</option>
                </select>
            </div>
            @endif
            @if($showTypeFilter)
            <div class="min-w-[8.5rem] flex-1">
                <label class="block text-xs text-gray-500 mb-1">Type</label>
                <select name="type" class="js-type-find w-full border p-2" data-placeholder="Type to find type">
                    @include('events.public._type-options', ['selectedType' => $filters['type'] ?? '', 'allowedTypes' => $filters['allowed_types'] ?? []])
                </select>
            </div>
            @endif
            @if($showTopicFilter)
            <div class="min-w-[8.5rem] flex-1">
                <label class="block text-xs text-gray-500 mb-1">Topic</label>
                <select name="topic" class="js-type-find w-full border p-2" data-placeholder="Type to find topic">
                    @if($allowedTopics === [] || $topics->count() !== 1)
                        <option value="">All topics</option>
                    @endif
                    @foreach($topics as $topic)
                        <option value="{{ $topic->slug }}" @selected(($filters['topic'] ?? '')===$topic->slug)>{{ $topic->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif
            @if($showFilters)
            <div class="min-w-[9rem] flex-1">
                <label class="block text-xs text-gray-500 mb-1">Location</label>
                <input name="location" class="w-full border p-2" value="{{ $filters['location'] ?? '' }}" placeholder="City or country">
            </div>
            <div class="min-w-[8.5rem] flex-1">
                <label class="block text-xs text-gray-500 mb-1">Fee</label>
                <select name="fee" class="js-type-find w-full border p-2" data-placeholder="Type to find fee">
                    <option value="">Paid or free</option>
                    <option value="paid" @selected(($filters['fee'] ?? '')==='paid')>Paid</option>
                    <option value="free" @selected(($filters['fee'] ?? '')==='free')>Free</option>
                </select>
            </div>
            <div class="min-w-[8.5rem] flex-1">
                <label class="block text-xs text-gray-500 mb-1">From</label>
                <input type="date" name="from" class="w-full border p-2" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="min-w-[8.5rem] flex-1">
                <label class="block text-xs text-gray-500 mb-1">To</label>
                <input type="date" name="to" class="w-full border p-2" value="{{ $filters['to'] ?? '' }}">
            </div>
            @endif
            <div class="flex items-end gap-2 shrink-0 pb-0.5">
                <button class="bg-[#000435] text-white px-4 py-2">Filter</button>
                <a href="{{ $resetUrl }}" class="border px-4 py-2 no-underline text-[#000435]">Reset</a>
            </div>
        </form>
    @endif

    <div class="events-four-grid mb-4">
        @forelse($rows as $event)
            @include('events.public._event-card', ['event' => $event])
        @empty
            <p class="text-gray-500 sm:col-span-2 lg:col-span-4">No {{ $emptyLabel }} match these filters.</p>
        @endforelse
    </div>
    <div class="mb-4">{{ $rows->links() }}</div>
</div>
@include('journal.portal._type-find')
@endif
