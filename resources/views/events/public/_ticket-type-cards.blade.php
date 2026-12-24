@php
    $ticketHeading = trim((string) ($ticketHeading ?? 'Ticket Types'));
    $ticketIntro = $ticketIntro ?? '';
    $ticketTypes = collect();
    try {
        if (class_exists(\App\Models\EventTicketType::class)) {
            \App\Models\EventTicketType::ensureTable();
            $ticketTypes = \App\Models\EventTicketType::query()->orderBy('name')->get();
        }
    } catch (\Throwable $e) {
        $ticketTypes = collect();
    }
@endphp
@if($ticketTypes->isNotEmpty())
    <style>
        .events-ticket-type-cards-shell { width:100%; box-sizing:border-box; padding:0 1.5rem 2.5rem; }
        @media (min-width: 1200px) {
            .events-ticket-type-cards-shell { padding-left:72px; padding-right:72px; }
        }
        .events-ticket-type-cards-grid {
            display:grid;
            grid-template-columns:1fr;
            gap:16px;
        }
        @media (min-width: 640px) {
            .events-ticket-type-cards-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        }
        @media (min-width: 1024px) {
            .events-ticket-type-cards-grid { grid-template-columns:repeat(4, minmax(0, 1fr)); }
        }
        .events-ticket-type-card {
            border:1px solid #e6e1dc;
            background:#fff;
            border-radius:16px;
            padding:18px 16px;
            box-shadow:0 10px 24px rgba(0,4,53,0.08);
            text-align:center;
        }
        .events-ticket-type-card img {
            display:block;
            width:auto;
            height:72px;
            max-width:160px;
            object-fit:contain;
            margin:0 auto 12px;
        }
        .events-ticket-type-card h3 {
            margin:0;
            color:#000435;
            font-size:18px;
            font-weight:700;
        }
    </style>
    <div class="events-ticket-type-cards-shell">
        <section class="mb-2">
            @if($ticketHeading !== '')
                <h2 class="text-xl font-semibold text-[#000435] mb-4">{{ $ticketHeading }}</h2>
            @endif
            @if(trim(strip_tags((string) $ticketIntro)) !== '')
                <div class="text-gray-700 mb-5">{!! render_cms_html($ticketIntro) !!}</div>
            @endif
            <div class="events-ticket-type-cards-grid">
                @foreach($ticketTypes as $ticketType)
                    <article class="events-ticket-type-card">
                        @if($ticketType->badgeUrl())
                            <img src="{{ $ticketType->badgeUrl() }}" alt="{{ $ticketType->name }}">
                        @endif
                        <h3>{{ $ticketType->name }}</h3>
                    </article>
                @endforeach
            </div>
        </section>
    </div>
@endif
