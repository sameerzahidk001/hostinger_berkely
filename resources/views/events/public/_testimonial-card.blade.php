@php
    $photo = method_exists($item, 'imageUrl') ? $item->imageUrl() : null;
    $city = trim((string) ($item->city ?? ''));
    $country = trim((string) ($item->country ?? ''));
    $place = trim($city . ($city !== '' && $country !== '' ? ', ' : '') . $country);
    $eventTitle = optional($item->event)->title ?: 'Event';
    $eventSlug = optional($item->event)->slug;
    $rating = (int) ($item->rating ?? 0);
    $dateLabel = '';
    if (! empty($item->date)) {
        try {
            $dateLabel = \Carbon\Carbon::parse($item->date)->format('F j, Y');
        } catch (\Throwable $e) {
            $dateLabel = '';
        }
    }
@endphp
<article class="events-story-card">
    <div class="events-story-card-accent"></div>
    <div class="events-story-card-head">
        <img src="{{ $photo ?: asset('images/profiles/user.png') }}"
             alt="{{ $item->name }}"
             class="events-story-card-photo"
             onerror="this.onerror=null;this.src='{{ asset('images/profiles/user.png') }}';">
        <div class="events-story-card-meta">
            <h3>{{ $item->name }}</h3>
            @if($place !== '')
                <p class="place">{{ $place }}</p>
            @endif
            @if($eventSlug)
                <a href="{{ route('events.show', $eventSlug) }}" class="event-name">{{ $eventTitle }}</a>
            @else
                <span class="event-name" style="text-decoration:none;color:#000435;">{{ $eventTitle }}</span>
            @endif
            <div class="events-story-card-rating">
                @for($i = 1; $i <= 5; $i++)
                    <i class="fa fa-star {{ $i <= $rating ? 'is-on' : '' }}"></i>
                @endfor
            </div>
            @if($dateLabel !== '')
                <p class="date">{{ $dateLabel }}</p>
            @endif
        </div>
    </div>
    <div class="events-story-card-text">{{ $item->text }}</div>
</article>
