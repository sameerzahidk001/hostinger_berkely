@auth
@php
    $popupUser = auth()->user();
    $popupCurrent = null;
    $popupUpgradeTypes = collect();
    $popupTypeLabel = $popupUser && method_exists($popupUser, 'eventMembershipTypeLabel')
        ? $popupUser->eventMembershipTypeLabel()
        : 'Standard Member';
    try {
        if (class_exists(\App\Models\EventMembershipType::class)) {
            \App\Models\EventMembershipType::ensureTable();
            $popupCurrent = \App\Models\EventMembershipType::typeForUser($popupUser);
            $popupTypeLabel = optional($popupCurrent)->name ?: $popupTypeLabel;
            $popupUpgradeTypes = \App\Models\EventMembershipType::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->filter(function ($type) use ($popupCurrent) {
                    return ! $popupCurrent || \App\Services\EventMembershipService::compareTypes($type, $popupCurrent) > 0;
                })
                ->values();
        }
    } catch (\Throwable $e) {
        $popupUpgradeTypes = collect();
    }
    $popupReturn = url()->current() . '#register';
    $popupOpenType = strtolower(trim((string) request('upgrade', '')));
@endphp
<style>
    .event-upgrade-popup {
        position: fixed;
        inset: 0;
        z-index: 120;
        background: rgba(0, 4, 53, 0.55);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        box-sizing: border-box;
    }
    .event-upgrade-popup[hidden] { display: none; }
    .event-upgrade-popup-dialog {
        width: min(1120px, 100%);
        max-height: calc(100vh - 32px);
        overflow: auto;
        background: #fff;
        border-radius: 18px;
        border-top: 4px solid #c9a227;
        box-shadow: 0 18px 48px rgba(0, 4, 53, 0.28);
        padding: 22px 22px 24px;
        box-sizing: border-box;
    }
    .event-upgrade-popup-head {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: flex-start;
        margin-bottom: 14px;
    }
    .event-upgrade-popup-head h2 {
        margin: 0 0 8px;
        color: #000435;
        font-size: 24px;
        line-height: 1.25;
    }
    .event-upgrade-popup-head p {
        margin: 0;
        color: #374151;
        font-size: 15px;
        line-height: 1.5;
    }
    .event-upgrade-popup-close {
        border: 0;
        background: #000435;
        color: #fff;
        width: 36px;
        height: 36px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 20px;
        line-height: 1;
        flex: 0 0 auto;
    }
    .event-upgrade-popup-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 18px;
        align-items: stretch;
    }
    @media (min-width: 900px) {
        .event-upgrade-popup-grid {
            grid-template-columns: minmax(280px, 420px) minmax(0, 1fr);
        }
    }
    .event-upgrade-popup-right h3 {
        margin: 0 0 12px;
        color: #000435;
        font-size: 18px;
    }
    .event-upgrade-popup-cards {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
    }
    @media (min-width: 700px) {
        .event-upgrade-popup-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .event-upgrade-popup .events-membership-upgrade-card {
        position: relative;
        border: 1px solid #c9a227;
        background: #fff;
        padding: 18px 16px 16px;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        min-height: 100%;
        border-radius: 18px;
        box-shadow: 0 10px 24px rgba(0, 4, 53, 0.08);
        overflow: hidden;
        box-sizing: border-box;
    }
    .event-upgrade-popup .events-membership-upgrade-card h3 {
        margin: 0 48px 8px 0;
        color: #000435;
        font-size: 22px;
        line-height: 1.2;
        font-weight: 700;
    }
    .event-upgrade-popup .events-membership-upgrade-badge {
        position: absolute;
        top: 12px;
        right: 12px;
        width: 42px;
        height: 42px;
        object-fit: contain;
    }
    .event-upgrade-popup .events-membership-upgrade-card .fee {
        color: #000435;
        font-weight: 700;
        margin-bottom: 10px;
        font-size: 15px;
    }
    .event-upgrade-popup .events-membership-upgrade-card .features { flex: 1; margin-bottom: 14px; width: 100%; }
    .event-upgrade-popup .events-membership-upgrade-card .features ul { list-style: disc outside; margin: 0; padding-left: 18px; }
    .event-upgrade-popup .events-membership-upgrade-card .features li { display: list-item; margin: 0; line-height: 1.3; }
    .event-upgrade-popup .events-membership-upgrade-card.is-standard {
        border-color: #2f6fbf;
        background: linear-gradient(165deg, #eaf3ff 0%, #8eb6ea 55%, #3d7cc4 100%);
    }
    .event-upgrade-popup .events-membership-upgrade-card.is-silver {
        border-color: #8e99a6;
        background: linear-gradient(165deg, #f7f8fa 0%, #d5dbe3 58%, #c3cad3 100%);
    }
    .event-upgrade-popup .events-membership-upgrade-card.is-gold {
        border-color: #c9a227;
        background: linear-gradient(165deg, #fff8e4 0%, #f3d27a 55%, #e0b84a 100%);
    }
    .event-upgrade-popup .events-membership-upgrade-card.is-platinum {
        border-color: #d7dee8;
        background: linear-gradient(165deg, #4b5565 0%, #2a3140 52%, #171c26 100%);
        color: #f4f7fb;
    }
    .event-upgrade-popup .events-membership-upgrade-card.is-platinum h3,
    .event-upgrade-popup .events-membership-upgrade-card.is-platinum .fee,
    .event-upgrade-popup .events-membership-upgrade-card.is-platinum .features,
    .event-upgrade-popup .events-membership-upgrade-card.is-platinum .features li {
        color: #f4f7fb;
    }
    .event-upgrade-popup .events-membership-upgrade-card button {
        background: #000435;
        color: #fff;
        border: 0;
        padding: 8px 14px;
        cursor: pointer;
        border-radius: 8px;
    }
    .event-upgrade-popup .events-membership-upgrade-card.is-platinum button {
        background: #d4b15a;
        color: #171c26;
        font-weight: 700;
    }
</style>
<div class="event-upgrade-popup" id="event-upgrade-popup" hidden>
    <div class="event-upgrade-popup-dialog" role="dialog" aria-modal="true" aria-labelledby="event-upgrade-popup-title">
        <div class="event-upgrade-popup-head">
            <div>
                <h2 id="event-upgrade-popup-title">Upgrade your membership to register</h2>
                <p>Your current membership is <strong>{{ $popupTypeLabel }}</strong>. This registration is available only for selected memberships. Please upgrade to continue.</p>
            </div>
            <button type="button" class="event-upgrade-popup-close" data-upgrade-popup-close aria-label="Close">&times;</button>
        </div>
        <div class="event-upgrade-popup-grid">
            <div>
                @include('events.portal._membership-card', ['user' => $popupUser])
            </div>
            <div class="event-upgrade-popup-right">
                <h3>Upgrade membership</h3>
                <div class="event-upgrade-popup-cards">
                    @forelse($popupUpgradeTypes as $type)
                        @php
                            $typeToneKey = strtolower(trim(($type->slug ?? '') . ' ' . ($type->name ?? '')));
                            $typeTone = 'default';
                            if (str_contains($typeToneKey, 'platinum')) {
                                $typeTone = 'platinum';
                            } elseif (str_contains($typeToneKey, 'gold')) {
                                $typeTone = 'gold';
                            } elseif (str_contains($typeToneKey, 'silver')) {
                                $typeTone = 'silver';
                            } elseif (str_contains($typeToneKey, 'standard')) {
                                $typeTone = 'standard';
                            }
                            $badgeUrl = method_exists($type, 'badgeUrl') ? $type->badgeUrl() : null;
                        @endphp
                        <div class="events-membership-upgrade-card{{ $typeTone !== 'default' ? ' is-' . $typeTone : '' }}">
                            @if($badgeUrl)
                                <img src="{{ $badgeUrl }}" alt="{{ $type->name }} badge" class="events-membership-upgrade-badge">
                            @endif
                            <h3>{{ $type->name }}</h3>
                            <div class="fee">{{ \App\Services\EventMembershipService::feeLabel($type) }} / year</div>
                            <div class="features">
                                @if($type->features)
                                    {!! $type->features !!}
                                @else
                                    <p class="text-gray-500 mb-0">Benefits will appear here.</p>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('events.membership.upgrade', $type->id) }}">
                                @csrf
                                <input type="hidden" name="return_to" value="{{ $popupReturn }}">
                                <button type="submit">Upgrade</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-gray-600 mb-0">No higher membership is available to upgrade to. Please contact the events team.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var popup = document.getElementById('event-upgrade-popup');
    if (!popup) return;
    function openPopup() {
        popup.hidden = false;
        document.body.style.overflow = 'hidden';
    }
    function closePopup() {
        popup.hidden = true;
        document.body.style.overflow = '';
    }
    document.querySelectorAll('[data-upgrade-register]').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.preventDefault();
            openPopup();
        });
    });
    popup.querySelectorAll('[data-upgrade-popup-close]').forEach(function (btn) {
        btn.addEventListener('click', closePopup);
    });
    popup.addEventListener('click', function (event) {
        if (event.target === popup) closePopup();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !popup.hidden) closePopup();
    });
    var openType = @json($popupOpenType);
    if (openType === 'attend' || openType === 'speak' || openType === 'award') {
        openPopup();
    }
})();
</script>
@endauth
