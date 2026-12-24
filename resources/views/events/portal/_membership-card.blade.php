@php
    $cardUser = $user ?? auth()->user();
    $cardName = trim((string) ($cardUser->name ?? '')) ?: 'Member';
    if (function_exists('display_person_name')) {
        $cardName = display_person_name($cardName) ?: $cardName;
    }
    $cardType = $cardUser && method_exists($cardUser, 'eventMembershipTypeLabel') ? $cardUser->eventMembershipTypeLabel() : 'Standard Member';
    $cardNumber = $cardUser && method_exists($cardUser, 'eventMembershipNumber') ? $cardUser->eventMembershipNumber() : '—';
    $cardExpiry = $cardUser && method_exists($cardUser, 'eventMembershipExpiryLabel') ? $cardUser->eventMembershipExpiryLabel() : '—';
    $cardPhoto = null;
    if ($cardUser && class_exists(\App\Models\EventSpeaker::class)) {
        $cardPhoto = \App\Models\EventSpeaker::resolvePhotoUrl($cardUser->image ?? null);
        if (! $cardPhoto) {
            $linkedSpeaker = \App\Models\EventSpeaker::query()->where('user_id', $cardUser->id)->orderByDesc('id')->first();
            $cardPhoto = $linkedSpeaker ? $linkedSpeaker->photoUrl() : null;
        }
    }
    $cardBackground = $cardUser && method_exists($cardUser, 'eventMembershipCardBackgroundUrl') ? $cardUser->eventMembershipCardBackgroundUrl() : null;
    $cardBackgroundLight = $cardUser && method_exists($cardUser, 'eventMembershipCardBackgroundIsLight') ? $cardUser->eventMembershipCardBackgroundIsLight() : false;
    $cardLogo = asset('images/events/berkeley-events-logo-wht.png') . '?v=20261224c';
    $cardBadge = $cardUser && method_exists($cardUser, 'eventMembershipBadgeUrl') ? $cardUser->eventMembershipBadgeUrl() : null;
@endphp
<style>
    .events-membership-card {
        position: relative;
        overflow: hidden;
        min-height: 286px;
        height: 100%;
        border-radius: 18px;
        background: #071428;
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        color: #fff;
        padding: 26px 24px 20px;
        box-sizing: border-box;
        display: grid;
        grid-template-columns: minmax(0, 1fr) 142px;
        gap: 16px 20px;
        align-items: start;
    }
    .events-membership-card-meta {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 14px;
        margin-top: 16px;
    }
    .events-membership-card-badge {
        width: 78px;
        height: 78px;
        object-fit: contain;
        display: block;
        flex: 0 0 auto;
    }
    .events-membership-card-meta-text {
        min-width: 0;
    }
    .events-membership-card-meta-text .events-membership-card-value {
        margin-bottom: 8px;
    }
    .events-membership-card-meta-text .events-membership-card-value:last-child {
        margin-bottom: 0;
    }
    .events-membership-card-waves {
        position: absolute;
        right: -36px;
        top: 18px;
        width: 210px;
        height: 210px;
        pointer-events: none;
        opacity: 0.55;
    }
    .events-membership-card-logo {
        display: block;
        height: 48px;
        width: auto;
        max-width: 200px;
        object-fit: contain;
        object-position: left center;
    }
    .events-membership-card.is-light-bg .events-membership-card-logo {
        background: rgba(7, 20, 40, 0.88);
        padding: 6px 8px;
        border-radius: 8px;
    }
    .events-membership-card-rule {
        width: 88%;
        max-width: 280px;
        height: 1px;
        background: #d4b15a;
        margin: 12px 0 12px;
        border: 0;
    }
    .events-membership-card-kicker {
        margin: 0 0 8px;
        color: #d4b15a;
        font-size: 11px;
        letter-spacing: 0.18em;
        font-weight: 600;
    }
    .events-membership-card-name {
        margin: 0 0 14px;
        font-family: Georgia, "Times New Roman", serif;
        font-size: 26px;
        line-height: 1.15;
        color: #fff;
        word-break: break-word;
    }
    .events-membership-card-label {
        margin: 0;
        color: #d4b15a;
        font-size: 10px;
        letter-spacing: 0.12em;
        font-weight: 700;
    }
    .events-membership-card-value {
        margin: 3px 0 12px;
        color: #fff;
        font-size: 15px;
        line-height: 1.3;
    }
    .events-membership-card-photo-wrap {
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
        align-items: stretch;
        padding-top: 8px;
    }
    .events-membership-card-photo {
        width: 142px;
        height: 176px;
        border: 1.5px solid #d4b15a;
        border-radius: 12px;
        background: #0b1c38;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #d4b15a;
        font-size: 12px;
        text-align: center;
        padding: 8px;
        box-sizing: border-box;
    }
    .events-membership-card-photo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .events-membership-card-expiry {
        margin-top: 10px;
        text-align: left;
    }
    .events-membership-card-expiry .events-membership-card-label {
        white-space: nowrap;
        font-size: 9px;
        letter-spacing: 0.08em;
    }
    .events-membership-card-expiry .events-membership-card-value {
        margin-bottom: 0;
        font-size: 13px;
        letter-spacing: 0.04em;
    }
    .events-membership-card.is-light-bg {
        color: #1a1208;
    }
    .events-membership-card.is-light-bg .events-membership-card-name,
    .events-membership-card.is-light-bg .events-membership-card-value {
        color: #1a1208;
    }
    .events-membership-card.is-light-bg .events-membership-card-kicker,
    .events-membership-card.is-light-bg .events-membership-card-label,
    .events-membership-card.is-light-bg .events-membership-card-photo {
        color: #5a3d0a;
    }
    .events-membership-card.is-light-bg .events-membership-card-rule {
        background: #5a3d0a;
    }
    .events-membership-card.is-light-bg .events-membership-card-photo {
        border-color: #5a3d0a;
        background: rgba(255,255,255,0.28);
    }
    .events-membership-card.has-custom-bg .events-membership-card-waves {
        display: none;
    }
    @media (max-width: 520px) {
        .events-membership-card {
            grid-template-columns: 1fr;
            min-height: 0;
        }
        .events-membership-card-photo-wrap {
            align-items: flex-start;
        }
    }
</style>
<article class="events-membership-card{{ $cardBackground ? ' has-custom-bg' : '' }}{{ $cardBackgroundLight ? ' is-light-bg' : '' }}" aria-label="Membership card"@if($cardBackground) style="background-image:url('{{ $cardBackground }}');"@endif>
    <svg class="events-membership-card-waves" viewBox="0 0 210 210" aria-hidden="true">
        <g fill="none" stroke="#1b3a68" stroke-width="1.2">
            <circle cx="150" cy="70" r="38"></circle>
            <circle cx="150" cy="70" r="54"></circle>
            <circle cx="150" cy="70" r="70"></circle>
            <circle cx="150" cy="70" r="86"></circle>
            <circle cx="150" cy="70" r="102"></circle>
            <circle cx="150" cy="70" r="118"></circle>
        </g>
    </svg>
    <div>
        <img src="{{ $cardLogo }}" alt="Berkeley Events" class="events-membership-card-logo">
        <hr class="events-membership-card-rule">
        <p class="events-membership-card-kicker">MEMBERSHIP CARD</p>
        <h2 class="events-membership-card-name">{{ $cardName }}</h2>
        <div class="events-membership-card-meta">
            @if($cardBadge)
                <img src="{{ $cardBadge }}" alt="{{ $cardType }} badge" class="events-membership-card-badge">
            @endif
            <div class="events-membership-card-meta-text">
                <p class="events-membership-card-label">MEMBERSHIP TYPE</p>
                <p class="events-membership-card-value">{{ $cardType }}</p>
                <p class="events-membership-card-label">MEMBERSHIP NUMBER</p>
                <p class="events-membership-card-value">{{ $cardNumber }}</p>
            </div>
        </div>
    </div>
    <div class="events-membership-card-photo-wrap">
        <div class="events-membership-card-photo">
            @if($cardPhoto)
                <img src="{{ $cardPhoto }}" alt="{{ $cardName }}">
            @else
                Your portrait
            @endif
        </div>
        <div class="events-membership-card-expiry">
            <p class="events-membership-card-label">MEMBERSHIP EXPIRY DATE</p>
            <p class="events-membership-card-value">{{ $cardExpiry }}</p>
        </div>
    </div>
</article>
