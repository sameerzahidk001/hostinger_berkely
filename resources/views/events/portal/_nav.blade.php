@php
    $eventRoles = auth()->user()?->roles()->pluck('name')->map(fn ($n) => normalize_role_key($n))->filter(fn ($n) => is_event_role_name($n))->values() ?? collect();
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
    }
</style>
<div class="events-portal-nav-wrap">
    <nav class="events-portal-nav">
        <a href="{{ route('events.dashboard') }}" class="{{ $navLink }} {{ request()->routeIs('events.dashboard') ? 'is-active' : '' }}">Dashboard</a>
        <a href="{{ route('events.profile.edit') }}" class="{{ $navLink }} {{ request()->routeIs('events.profile.*') ? 'is-active' : '' }}">My profile</a>
        <a href="{{ route('events.speakers.show', auth()->id()) }}" class="{{ $navLink }}" target="_blank">Public profile</a>
        <a href="{{ route('events.index') }}" class="{{ $navLink }}">Browse events</a>
        @if($eventRoles->isNotEmpty())
            <span class="events-portal-nav-role">{{ $eventRoles->map(fn ($r) => \App\Services\EventRoleService::label($r))->implode(', ') }}</span>
        @endif
    </nav>
</div>
