@php
    $packageHeading = trim((string) ($packageHeading ?? 'Sponsorship & exhibitor packages'));
    $packageIntro = $packageIntro ?? '';
    $packageKind = strtolower(trim((string) ($packageKind ?? 'both')));
    if (! in_array($packageKind, ['sponsor', 'exhibitor', 'both'], true)) {
        $packageKind = 'both';
    }
    $sponsorPackages = collect();
    $exhibitorPackages = collect();
    try {
        if (class_exists(\App\Models\EventPackage::class)) {
            \App\Models\EventPackage::ensureTable();
            $rows = \App\Models\EventPackage::query()
                ->where('is_template', true)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
            $sponsorPackages = $packageKind === 'exhibitor' ? collect() : $rows->where('kind', 'sponsor')->values();
            $exhibitorPackages = $packageKind === 'sponsor' ? collect() : $rows->where('kind', 'exhibitor')->values();
        }
    } catch (\Throwable $e) {
        $sponsorPackages = collect();
        $exhibitorPackages = collect();
    }
@endphp
@if($sponsorPackages->isNotEmpty() || $exhibitorPackages->isNotEmpty())
    <style>
        .events-package-cards-shell { width:100%; box-sizing:border-box; padding:0 1.5rem 2.5rem; }
        @media (min-width: 1200px) {
            .events-package-cards-shell { padding-left:72px; padding-right:72px; }
        }
        .events-package-cards-grid {
            display:grid;
            grid-template-columns:1fr;
            gap:16px;
        }
        @media (min-width: 768px) {
            .events-package-cards-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        }
        @media (min-width: 1100px) {
            .events-package-cards-grid { grid-template-columns:repeat(3, minmax(0, 1fr)); }
        }
        .events-package-card {
            border:1px solid #e6e1dc;
            background:#fff;
            border-radius:16px;
            padding:18px 18px 16px;
            box-shadow:0 10px 24px rgba(0,4,53,0.08);
            display:flex;
            flex-direction:column;
        }
        .events-package-card h3 {
            margin:0 0 6px;
            color:#000435;
            font-size:20px;
            line-height:1.25;
            font-weight:700;
        }
        .events-package-card .fee {
            margin:0 0 10px;
            color:#000435;
            font-weight:700;
        }
        .events-package-card .kind {
            margin:0 0 8px;
            color:#800000;
            font-size:12px;
            font-weight:700;
            letter-spacing:0.08em;
            text-transform:uppercase;
        }
    </style>
    <div class="events-package-cards-shell">
        <section class="mb-2">
            @if($packageHeading !== '')
                <h2 class="text-xl font-semibold text-[#000435] mb-4">{{ $packageHeading }}</h2>
            @endif
            @if(trim(strip_tags((string) $packageIntro)) !== '')
                <div class="text-gray-700 mb-5">{!! render_cms_html($packageIntro) !!}</div>
            @endif
            @if($sponsorPackages->isNotEmpty())
                @if($packageKind === 'both')
                    <h3 class="text-lg font-semibold text-[#000435] mb-3">Sponsorship packages</h3>
                @endif
                <div class="events-package-cards-grid mb-6">
                    @foreach($sponsorPackages as $pkg)
                        <article class="events-package-card">
                            <p class="kind">Sponsorship</p>
                            <h3>{{ $pkg->name }}</h3>
                            <p class="fee">{{ $pkg->feeLabel() }}</p>
                            @if($pkg->features)
                                @include('events.public._package-features', ['features' => $pkg->features])
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
            @if($exhibitorPackages->isNotEmpty())
                @if($packageKind === 'both')
                    <h3 class="text-lg font-semibold text-[#000435] mb-3">Exhibitor packages</h3>
                @endif
                <div class="events-package-cards-grid">
                    @foreach($exhibitorPackages as $pkg)
                        <article class="events-package-card">
                            <p class="kind">Exhibitor</p>
                            <h3>{{ $pkg->name }}</h3>
                            <p class="fee">{{ $pkg->feeLabel() }}</p>
                            @if($pkg->features)
                                @include('events.public._package-features', ['features' => $pkg->features])
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endif
