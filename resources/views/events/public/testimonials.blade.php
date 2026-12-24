@extends('layouts.app')
@section('title', 'Event testimonials')
@section('content')
<style>
    .events-testimonials-page { width:100%; box-sizing:border-box; padding:88px 1.5rem 4rem; }
    @media (min-width: 1200px) {
        .events-testimonials-page { padding-left:72px; padding-right:72px; }
    }
    .events-testimonials-grid {
        display:grid;
        grid-template-columns:1fr;
        gap:16px;
    }
    @media (min-width: 768px) {
        .events-testimonials-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1100px) {
        .events-testimonials-grid { grid-template-columns:repeat(3, minmax(0, 1fr)); }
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
    .events-testimonial-card p { margin:0; color:#1f2937; line-height:1.45; white-space:pre-line; }
</style>
<div class="events-testimonials-page">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">Event testimonials</h1>
    <p class="text-gray-600 mb-5">Stories from members who joined Berkeley Events.</p>
    <form method="GET" action="{{ route('events.testimonials') }}" style="margin:0 0 20px;">
        <select name="event" onchange="this.form.submit()" style="border:1px solid #d1d5db;border-radius:8px;padding:9px 12px;min-width:240px;">
            <option value="">All events</option>
            @foreach($events as $eventOption)
                <option value="{{ $eventOption->slug }}" @selected(optional($event)->slug === $eventOption->slug)>{{ $eventOption->title }}</option>
            @endforeach
        </select>
    </form>
    <div class="events-testimonials-grid">
        @forelse($testimonials as $item)
            <article class="events-testimonial-card">
                <h3>{{ $item->name }}</h3>
                <p class="meta">
                    @if(optional($item->event)->slug)
                        <a href="{{ route('events.testimonials', ['event' => $item->event->slug]) }}" class="text-[#1c5fb8] underline">{{ $item->event->title }}</a>
                    @else
                        Event
                    @endif
                    @if($item->rating)
                        · {{ $item->rating }}/5
                    @endif
                </p>
                <p>{{ $item->text }}</p>
            </article>
        @empty
            <p class="text-gray-500">No testimonials published yet.</p>
        @endforelse
    </div>
    <div style="margin-top:20px;">{{ $testimonials->links() }}</div>
</div>
@endsection
