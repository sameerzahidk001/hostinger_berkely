@php
    $eventUser = auth()->user();
    $eventMembershipNumber = $eventUser && method_exists($eventUser, 'eventMembershipNumber') ? $eventUser->eventMembershipNumber() : '';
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
        background: #000435;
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
    .events-portal-nav-role {
        margin-left: auto;
        color: #c9a227;
        font-size: 13px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .events-portal-nav-badge {
        height: 22px;
        width: 22px;
        object-fit: contain;
        display: block;
    }
</style>
<div class="events-portal-nav-wrap">
    <nav class="events-portal-nav">
        <a href="{{ route('events.dashboard') }}" class="{{ $navLink }} {{ request()->routeIs('events.dashboard') ? 'is-active' : '' }}">Dashboard</a>
        <a href="{{ route('events.my-events') }}" class="{{ $navLink }} {{ request()->routeIs('events.my-events') ? 'is-active' : '' }}">My Events</a>
        <a href="{{ route('events.profile.edit') }}" class="{{ $navLink }} {{ request()->routeIs('events.profile.*') ? 'is-active' : '' }}">My profile</a>
        <a href="{{ route('events.speakers.show', auth()->id()) }}" class="{{ $navLink }}" target="_blank">Public profile</a>
        <a href="{{ route('events.index') }}" class="{{ $navLink }}">Browse events</a>
        @if($eventMembershipNumber !== '')
            <span class="events-portal-nav-role">
                @if($eventMembershipBadge)
                    <img src="{{ $eventMembershipBadge }}" alt="" class="events-portal-nav-badge">
                @endif
                {{ $eventMembershipNumber }} · {{ $eventMembershipType }}
            </span>
        @endif
    </nav>
</div>
