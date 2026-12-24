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
        .events-story-grid {
            display:grid;
            grid-template-columns:1fr;
            gap:10px;
        }
        @media (min-width: 768px) {
            .events-story-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        }
        @media (min-width: 1100px) {
            .events-story-grid { grid-template-columns:repeat(3, minmax(0, 1fr)); }
        }
        .events-story-card { background:#fff; border:2px solid #8b1e1e; min-height:100%; }
        .events-story-card-head { display:flex; align-items:flex-start; gap:14px; padding:10px 10px 0; }
        .events-story-card-photo { width:80px; height:80px; object-fit:cover; border-radius:999px; flex:0 0 80px; background:#e5e7eb; }
        .events-story-card-meta { min-width:0; flex:1; }
        .events-story-card-meta h3 { margin:0; color:#000435; font-size:20px; line-height:22px; font-weight:700; }
        .events-story-card-meta .place,
        .events-story-card-meta .event-name,
        .events-story-card-meta .date { margin:2px 0 0; color:#000435; font-size:14px; line-height:1.35; text-decoration:none; display:block; }
        .events-story-card-rating { margin-top:4px; }
        .events-story-card-rating .fa-star { color:#9ca3af; }
        .events-story-card-rating .fa-star.is-on { color:#f59e0b; }
        .events-story-card-meta .date { color:#9ca3af; }
        .events-story-card-text { margin:8px 10px 12px; color:#111827; font-size:16px; line-height:1.45; min-height:160px; max-height:240px; overflow-y:auto; white-space:pre-line; }
    </style>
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
