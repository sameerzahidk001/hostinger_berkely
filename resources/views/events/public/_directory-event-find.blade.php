<div class="event-directory-find" data-event-find>
    <input id="{{ $eventInputId }}" type="search" data-event-find-input placeholder="Type to find an event" autocomplete="off" aria-label="Type to find an event">
    <input type="hidden" data-filter-event value="">
    <div class="event-directory-find-list" data-event-find-list hidden>
        <button type="button" data-event-id="" data-event-title="All events">All events</button>
        @foreach($events as $event)
            <button type="button" data-event-id="{{ $event['id'] }}" data-event-title="{{ $event['title'] }}">{{ $event['title'] }}</button>
        @endforeach
    </div>
</div>
