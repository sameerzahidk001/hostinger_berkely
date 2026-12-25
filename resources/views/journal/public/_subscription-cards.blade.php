@php
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $heading = trim((string) ($cardConfig['title'] ?? 'Journal subscriptions'));
    $types = collect();
    try {
        if (class_exists(\App\Models\JournalSubscriptionType::class)) {
            \App\Models\JournalSubscriptionType::ensureTable();
            $types = \App\Models\JournalSubscriptionType::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        }
    } catch (\Throwable $e) {
        $types = collect();
    }
@endphp
<style>
    .journal-sub-shell { width:100%; box-sizing:border-box; padding:8px 0 28px; }
    .journal-sub-grid { display:grid; grid-template-columns:1fr; gap:16px; }
    @media (min-width: 800px) { .journal-sub-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    .journal-sub-card {
        background:#fff;
        border:1px solid #e5e7eb;
        border-radius:16px;
        box-shadow:0 10px 28px rgba(0,4,53,0.08);
        padding:20px;
    }
    .journal-sub-card h3 { margin:0 0 8px; color:#000435; font-size:22px; }
    .journal-sub-price { color:#1c5fb8; font-weight:700; margin:0 0 12px; }
    .journal-sub-card a, .journal-sub-card button {
        display:inline-block;
        background:#000435;
        color:#fff;
        border:0;
        padding:8px 16px;
        text-decoration:none;
        cursor:pointer;
    }
</style>
<div class="journal-sub-shell">
    @if($heading !== '')
        <h2 class="text-xl font-semibold text-[#000435] mb-4">{{ $heading }}</h2>
    @endif
    <div class="journal-sub-grid">
        @forelse($types as $type)
            <article class="journal-sub-card">
                <h3>{{ $type->name }}</h3>
                <p class="journal-sub-price">
                    {{ strtoupper((string) ($type->currency ?: 'GBP')) }}
                    {{ number_format((float) $type->price, 2) }}
                    · {{ (int) ($type->duration_days ?: 365) }} days
                </p>
                @if(trim((string) $type->features) !== '')
                    <div style="color:#374151;margin-bottom:14px;">{!! $type->features !!}</div>
                @endif
                @auth
                    <form method="POST" action="{{ route('journal.subscriptions.store') }}">
                        @csrf
                        <input type="hidden" name="subscription_type_id" value="{{ $type->id }}">
                        <button type="submit">Request subscription</button>
                    </form>
                @else
                    <a href="{{ path_login_url('journal') }}">Sign in to subscribe</a>
                @endauth
            </article>
        @empty
            <p class="text-gray-500">Subscription types will appear here.</p>
        @endforelse
    </div>
</div>
