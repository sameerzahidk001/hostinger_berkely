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
        .events-testimonial-cards-shell { width:100%; box-sizing:border-box; padding:0 1.5rem 2.5rem; }
        @media (min-width: 1200px) {
            .events-testimonial-cards-shell { padding-left:72px; padding-right:72px; }
        }
        .events-testimonial-cards-grid {
            display:grid;
            grid-template-columns:1fr;
            gap:16px;
        }
        @media (min-width: 768px) {
            .events-testimonial-cards-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        }
        @media (min-width: 1100px) {
            .events-testimonial-cards-grid { grid-template-columns:repeat(3, minmax(0, 1fr)); }
        }
        .events-testimonial-card {
            background:#fff;
            border:1px solid #e6e1dc;
            border-radius:16px;
            padding:16px;
            box-shadow:0 10px 24px rgba(0,4,53,0.08);
        }
        .events-testimonial-card h3 { margin:0; color:#000435; font-size:18px; font-weight:700; }
        .events-testimonial-card .meta { margin:2px 0 8px; color:#6b7280; font-size:13px; }
        .events-testimonial-card p { margin:0; color:#1f2937; line-height:1.45; }
    </style>
    <div class="events-testimonial-cards-shell">
        <section class="mb-2">
            @if($testimonialHeading !== '')
                <h2 class="text-xl font-semibold text-[#000435] mb-4">{{ $testimonialHeading }}</h2>
            @endif
            @if(trim(strip_tags((string) $testimonialIntro)) !== '')
                <div class="text-gray-700 mb-5">{!! render_cms_html($testimonialIntro) !!}</div>
            @endif
            <div class="events-testimonial-cards-grid">
                @foreach($eventTestimonials as $item)
                    <article class="events-testimonial-card">
                        <h3>{{ $item->name }}</h3>
                        <p class="meta">
                            {{ optional($item->event)->title ?: 'Event' }}
                            @if($item->rating)
                                · {{ $item->rating }}/5
                            @endif
                        </p>
                        <p>{{ $item->text }}</p>
                    </article>
                @endforeach
            </div>
            <p style="margin:16px 0 0;">
                <a href="{{ route('events.testimonials') }}" class="text-[#1c5fb8] underline">View all testimonials</a>
            </p>
        </section>
    </div>
@endif
