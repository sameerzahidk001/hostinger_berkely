@php
    $topicCards = $topics ?? null;
    if ($topicCards === null) {
        try {
            $topicCards = app(\App\Services\EventListingService::class)->topics();
        } catch (\Throwable $e) {
            $topicCards = collect();
        }
    }
    $topicCards = collect($topicCards);
    $topicHeading = trim((string) ($topicHeading ?? 'Topics'));
    $topicIntro = $topicIntro ?? '';
@endphp
@if($topicCards->isNotEmpty())
    <style>
        .events-topic-cards-shell { width:100%; box-sizing:border-box; padding:0 1.5rem 2.5rem; }
        @media (min-width: 1200px) {
            .events-topic-cards-shell { padding-left:72px; padding-right:72px; }
        }
    </style>
    <div class="events-topic-cards-shell">
        <section class="mb-2">
            @if($topicHeading !== '')
                <h2 class="text-xl font-semibold text-[#000435] mb-4">{{ $topicHeading }}</h2>
            @endif
            @if(trim(strip_tags((string) $topicIntro)) !== '')
                <div class="text-gray-700 mb-5">{!! render_cms_html($topicIntro) !!}</div>
            @endif
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                @foreach($topicCards as $topicCard)
                    @include('events.public._topic-card', ['topic' => $topicCard])
                @endforeach
            </div>
        </section>
    </div>
@endif
