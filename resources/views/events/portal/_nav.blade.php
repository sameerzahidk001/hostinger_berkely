@php
    $eventUser = auth()->user();
    if ($eventUser && class_exists(\App\Services\EventMembershipService::class)) {
        \App\Services\EventMembershipService::sync($eventUser);
        $eventUser->refresh();
    }
    $eventMembershipNumber = $eventUser && method_exists($eventUser, 'eventMembershipNumber') ? $eventUser->eventMembershipNumber() : '';
    $eventMembershipRenew = $eventUser && class_exists(\App\Services\EventMembershipService::class)
        ? \App\Services\EventMembershipService::needsRenewalReminder($eventUser)
        : false;
    $eventMembershipExpiry = $eventUser && class_exists(\App\Services\EventMembershipService::class)
        ? \App\Services\EventMembershipService::expiryLabel($eventUser)
        : '';
    $eventMembershipType = $eventUser && method_exists($eventUser, 'eventMembershipTypeLabel') ? $eventUser->eventMembershipTypeLabel() : 'Standard Member';
    $eventMembershipBadge = $eventUser && method_exists($eventUser, 'eventMembershipBadgeUrl') ? $eventUser->eventMembershipBadgeUrl() : null;
    $navLink = 'events-portal-nav-link';
@endphp
<style>
    .events-portal-nav-wrap {
        position: sticky;
        top: 64px;
        z-index: 40;
        margin-top: 64px;
        background: #800000;
        border-bottom: 2px solid #c9a227;
    }
    .events-portal-nav {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 18px;
        padding: 10px 1.5rem;
        color: #fff;
        font-size: 14px;
    }
    @media (min-width: 1200px) {
        .events-portal-nav {
            padding-left: 72px;
            padding-right: 72px;
        }
    }
    .events-portal-nav-link {
        color: #fff;
        text-decoration: none;
        padding: 4px 0;
        border-bottom: 2px solid transparent;
    }
    .events-portal-nav-link:hover,
    .events-portal-nav-link.is-active {
        color: #f8961f;
        border-bottom-color: #f8961f;
    }
    .events-portal-nav-switch {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 14px;
        margin-left: 8px;
        padding-left: 14px;
        border-left: 1px solid rgba(255,255,255,0.35);
    }
    .events-portal-identity {
        margin: 0;
        padding: 14px 1.5rem 0;
        color: #8a6d1d;
        font-size: 22px;
        font-weight: 700;
        line-height: 1.3;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .events-portal-identity-badge {
        height: 28px;
        width: 28px;
        object-fit: contain;
        display: block;
    }
    .events-portal-identity-sep {
        font-weight: 600;
        opacity: 0.8;
    }
    @media (min-width: 1200px) {
        .events-portal-identity {
            padding-left: 72px;
            padding-right: 72px;
        }
    }
</style>
<div class="events-portal-nav-wrap">
    <nav class="events-portal-nav">
        <a href="{{ route('events.dashboard') }}" class="{{ $navLink }} {{ request()->routeIs('events.dashboard') ? 'is-active' : '' }}">Events Dashboard</a>
        <a href="{{ route('events.profile.edit') }}" class="{{ $navLink }} {{ request()->routeIs('events.profile.*') ? 'is-active' : '' }}">My profile</a>
        <a href="{{ route('events.membership') }}" class="{{ $navLink }} {{ request()->routeIs('events.membership*') ? 'is-active' : '' }}">Membership</a>
        <a href="{{ route('events.my-events') }}" class="{{ $navLink }} {{ request()->routeIs('events.my-events') ? 'is-active' : '' }}">My Events</a>
        <a href="{{ route('events.certificates') }}" class="{{ $navLink }} {{ request()->routeIs('events.certificates*') ? 'is-active' : '' }}">Certificates</a>
        <a href="{{ route('events.testimonials.mine') }}" class="{{ $navLink }} {{ request()->routeIs('events.testimonials.mine') ? 'is-active' : '' }}">Testimonials</a>
        <a href="{{ route('events.history') }}" class="{{ $navLink }} {{ request()->routeIs('events.history') ? 'is-active' : '' }}">History</a>
        <a href="{{ route('events.index') }}" class="{{ $navLink }}">Browse events</a>
        <a href="{{ route('events.logout') }}" class="{{ $navLink }}">Log Out</a>
        <span class="events-portal-nav-switch">
            @include('layouts.partials.portal-dashboard-links', ['portalLinkClass' => $navLink, 'portalShow' => ['school', 'journal', 'consulting'], 'portalNewTab' => true, 'portalSwitchLabel' => true, 'portalSwitchHeading' => 'Switch to', 'portalSwitchLabelStyle' => 'font-size:12px;color:#f0c36a;white-space:nowrap;'])
        </span>
    </nav>
</div>
@if($eventUser)
    @php
        $eventIdentityName = function_exists('display_person_name') ? display_person_name($eventUser->name) : $eventUser->name;
    @endphp
    <p class="events-portal-identity">
        @if($eventMembershipBadge)
            <img src="{{ $eventMembershipBadge }}" alt="" class="events-portal-identity-badge">
        @endif
        @if($eventMembershipNumber !== '')
            <span>{{ $eventMembershipNumber }}</span>
            <span class="events-portal-identity-sep">|</span>
        @endif
        <span>{{ $eventIdentityName }}</span>
    </p>
@endif
@if(!empty($eventMembershipRenew))
    <div class="events-membership-renew-banner">
        Your membership expires on {{ $eventMembershipExpiry }}. Please renew to keep your current membership.
        <a href="{{ route('events.membership') }}">Renew membership</a>
    </div>
    <div class="events-membership-renew-modal" id="events-membership-renew-modal" hidden>
        <div class="events-membership-renew-dialog" role="dialog" aria-modal="true" aria-labelledby="events-membership-renew-title">
            <h2 id="events-membership-renew-title">Renew membership</h2>
            <p>Your membership expires on {{ $eventMembershipExpiry }}. Please renew now. If it is not renewed, it will automatically change to Standard Member.</p>
            <div class="events-membership-renew-actions">
                <a href="{{ route('events.membership') }}">Renew membership</a>
                <button type="button" id="events-membership-renew-close">Close</button>
            </div>
        </div>
    </div>
    <style>
        .events-membership-renew-banner {
            background: #800000;
            color: #fff;
            text-align: center;
            padding: 10px 16px;
            font-size: 14px;
        }
        .events-membership-renew-banner a { color: #f0c36a; font-weight: 700; margin-left: 8px; }
        .events-membership-renew-modal {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.45);
            z-index: 80;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .events-membership-renew-modal[hidden] { display: none; }
        .events-membership-renew-dialog {
            background: #fff;
            max-width: 460px;
            width: 100%;
            padding: 22px;
            border-top: 4px solid #c9a227;
        }
        .events-membership-renew-dialog h2 { margin: 0 0 10px; color: #000435; font-size: 20px; }
        .events-membership-renew-actions { display: flex; gap: 10px; margin-top: 16px; }
        .events-membership-renew-actions a,
        .events-membership-renew-actions button {
            background: #000435;
            color: #fff;
            border: 0;
            padding: 8px 14px;
            text-decoration: none;
            cursor: pointer;
        }
        .events-membership-renew-actions button { background: #6b7280; }
    </style>
    <script>
        (function () {
            var modal = document.getElementById('events-membership-renew-modal');
            if (!modal) return;
            if (sessionStorage.getItem('eventsMembershipRenewClosed') === '1') return;
            modal.hidden = false;
            var closeBtn = document.getElementById('events-membership-renew-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', function () {
                    modal.hidden = true;
                    sessionStorage.setItem('eventsMembershipRenewClosed', '1');
                });
            }
        })();
    </script>
@endif
