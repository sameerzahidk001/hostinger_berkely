@php
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $heading = trim((string) ($cardConfig['title'] ?? 'Journal subscriptions'));
    $cardIntro = trim((string) ($cardConfig['description'] ?? ''));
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
    $activeTypeIds = [];
    $expiredTypeIds = [];
    try {
        if (auth()->check() && class_exists(\App\Models\JournalUserSubscription::class)) {
            \App\Models\JournalUserSubscription::ensureTable();
            $subscriptionRows = \App\Models\JournalUserSubscription::query()
                ->where('user_id', auth()->id())
                ->orderByDesc('id')
                ->get();
            $activeTypeIds = $subscriptionRows
                ->filter(fn ($row) => $row->isActive())
                ->pluck('subscription_type_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $expiredTypeIds = $subscriptionRows
                ->filter(function ($row) use ($activeTypeIds) {
                    $typeId = (int) $row->subscription_type_id;
                    if ($typeId <= 0 || in_array($typeId, $activeTypeIds, true)) {
                        return false;
                    }

                    return $row->status === 'active' || ($row->ends_at && $row->ends_at->isPast());
                })
                ->pluck('subscription_type_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();
        }
    } catch (\Throwable $e) {
        $activeTypeIds = [];
        $expiredTypeIds = [];
    }
@endphp
<style>
    .journal-sub-shell { width:100%; box-sizing:border-box; padding:8px 0 28px; text-align:center; }
    .journal-sub-shell h2 { text-align:center; }
    .journal-sub-grid {
        display:flex;
        flex-wrap:wrap;
        justify-content:center;
        align-items:stretch;
        gap:22px;
    }
    .journal-sub-card {
        width:100%;
        max-width:560px;
        background:#fff;
        border:1px solid #e5e7eb;
        border-radius:16px;
        box-shadow:0 10px 28px rgba(0,4,53,0.08);
        padding:24px 22px;
        box-sizing:border-box;
        text-align:center;
    }
    .journal-sub-card h3 { margin:0 0 8px; color:#000435; font-size:22px; text-align:center; }
    .journal-sub-price { color:#1c5fb8; font-weight:700; margin:0 0 12px; text-align:center; }
    .journal-sub-card a, .journal-sub-card button {
        display:inline-block;
        background:#000435;
        color:#fff;
        border:0;
        padding:8px 16px;
        text-decoration:none;
        cursor:pointer;
    }
    .journal-sub-active {
        display:inline-block;
        background:#0f7a3a;
        color:#fff;
        padding:8px 16px;
    }
</style>
<div class="journal-sub-shell">
    @if($heading !== '')
        <h2 class="text-xl font-semibold text-[#000435] mb-4">{{ $heading }}</h2>
    @endif
    @if($cardIntro !== '')
        <div class="mb-4 text-gray-600">{!! function_exists('render_cms_html') ? render_cms_html($cardIntro) : e($cardIntro) !!}</div>
    @endif
    <div class="journal-sub-grid">
        @forelse($types as $type)
            <article class="journal-sub-card">
                <h3>{{ $type->name }}</h3>
                <p class="journal-sub-price">
                    {{ strtoupper((string) ($type->currency ?: 'GBP')) }}
                    {{ number_format((float) $type->price, 2) }}
                </p>
                @if(trim((string) $type->features) !== '')
                    <div style="color:#374151;margin-bottom:14px;text-align:center;">{!! $type->features !!}</div>
                @endif
                @if(in_array((int) $type->id, $activeTypeIds, true))
                    <span class="journal-sub-active">Active</span>
                @elseif(auth()->check() && function_exists('is_journal_user') && is_journal_user(auth()->user()))
                    <a href="{{ route('journal.subscriptions.checkout', $type->id) }}">{{ in_array((int) $type->id, $expiredTypeIds, true) ? 'Renew' : ((float) $type->price > 0 ? 'Subscribe' : 'Activate') }}</a>
                @else
                    <a href="{{ path_login_url('journal') }}">Sign in to subscribe</a>
                @endif
            </article>
        @empty
            <p class="text-gray-500">Subscription types will appear here.</p>
        @endforelse
    </div>
</div>
