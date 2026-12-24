@php
    $testimonialHeading = trim((string) ($testimonialHeading ?? 'Testimonials'));
    $testimonialIntro = $testimonialIntro ?? '';
    $eventTestimonials = collect();
    try {
        if (class_exists(\App\Models\EventTestimonial::class)) {
            \App\Models\EventTestimonial::ensureTable();
            $eventTestimonials = \App\Models\EventTestimonial::query()
                ->with(['event', 'user'])
                ->where('status', 'show')
                ->orderByRaw('ISNULL(priority), priority ASC')
                ->orderByDesc('id')
                ->limit(12)
                ->get();
        }
    } catch (\Throwable $e) {
        $eventTestimonials = collect();
    }
@endphp
@if($eventTestimonials->isNotEmpty())
    <style>
        .events-story-cards-shell { width:100%; box-sizing:border-box; padding:0 1.5rem 2.5rem; }
        @media (min-width: 1200px) {
            .events-story-cards-shell { padding-left:72px; padding-right:72px; }
        }
    </style>
    @include('events.public._testimonial-card-styles')
    <div class="events-story-cards-shell">
        <section class="mb-2">
            @if($testimonialHeading !== '')
                <h2 class="text-xl font-semibold text-[#000435] mb-4">{{ $testimonialHeading }}</h2>
            @endif
            @if(trim(strip_tags((string) $testimonialIntro)) !== '')
                <div class="text-gray-700 mb-5">{!! render_cms_html($testimonialIntro) !!}</div>
            @endif
            <div class="events-story-grid">
                @foreach($eventTestimonials as $item)
                    @include('events.public._testimonial-card', ['item' => $item])
                @endforeach
            </div>
            <p style="margin:16px 0 0;">
                <a href="{{ route('events.testimonials') }}" class="text-[#1c5fb8] underline">View all testimonials</a>
            </p>
        </section>
    </div>
@endif
