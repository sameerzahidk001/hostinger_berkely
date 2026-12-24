@php
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $journalHeading = trim((string) ($cardConfig['title'] ?? 'Journals'));
    $journalCards = collect();
    try {
        if (class_exists(\App\Models\JournalSubject::class)) {
            \App\Models\JournalSubject::ensureTable();
            $journalCards = \App\Models\JournalSubject::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        }
    } catch (\Throwable $e) {
        $journalCards = collect();
    }
@endphp
@if($journalCards->isNotEmpty())
    <style>
        .journal-cards-shell { width:100%; box-sizing:border-box; padding:0 1.5rem 2.5rem; }
        @media (min-width: 1200px) {
            .journal-cards-shell { padding-left:72px; padding-right:72px; }
        }
        .journal-cards-grid {
            display:grid;
            grid-template-columns:1fr;
            gap:16px;
        }
        @media (min-width: 700px) {
            .journal-cards-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        }
        @media (min-width: 1100px) {
            .journal-cards-grid { grid-template-columns:repeat(3, minmax(0, 1fr)); }
        }
        .journal-cards-item {
            display:block;
            background:#fff;
            border:1px solid #e5e7eb;
            border-radius:16px;
            padding:18px;
            text-decoration:none;
            color:#000435;
            font-weight:700;
            min-height:72px;
            box-shadow:0 8px 20px rgba(0,4,53,0.08);
        }
    </style>
    <div class="journal-cards-shell">
        @if($journalHeading !== '')
            <h2 class="text-xl font-semibold text-[#000435] mb-4">{{ $journalHeading }}</h2>
        @endif
        <div class="journal-cards-grid">
            @foreach($journalCards as $journalCard)
                <a href="{{ route('journal.journals.show', $journalCard->slug ?: $journalCard->id) }}" class="journal-cards-item">{{ $journalCard->name }}</a>
            @endforeach
        </div>
    </div>
@endif
