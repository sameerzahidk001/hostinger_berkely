@php
    $consultingNavLink = 'consulting-portal-nav-link';
@endphp
<style>
    .consulting-portal-nav-wrap {
        position: sticky;
        top: 64px;
        z-index: 40;
        margin-top: 64px;
        background: #000435;
        border-bottom: 3px solid #c9a227;
    }
    .consulting-portal-nav {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 18px;
        padding: 10px 1.5rem;
        color: #fff;
        font-size: 14px;
    }
    @media (min-width: 1200px) {
        .consulting-portal-nav {
            padding-left: 72px;
            padding-right: 72px;
        }
    }
    .consulting-portal-nav-link {
        color: #fff;
        text-decoration: none;
        padding: 7px 12px;
        border-radius: 8px;
        background: transparent;
    }
    .consulting-portal-nav-link:hover,
    .consulting-portal-nav-link.is-active {
        background: #1c5fb8;
        color: #fff;
    }
    .consulting-portal-nav-switch {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 14px;
        margin-left: 8px;
        padding-left: 14px;
        border-left: 1px solid rgba(255,255,255,0.35);
    }
</style>
<div class="consulting-portal-nav-wrap">
    <nav class="consulting-portal-nav">
        <a href="{{ route('consulting.dashboard') }}" class="{{ $consultingNavLink }}{{ request()->routeIs('consulting.dashboard') ? ' is-active' : '' }}">Consulting Dashboard</a>
        <a href="{{ route('consulting.profile.edit') }}" class="{{ $consultingNavLink }}{{ request()->routeIs('consulting.profile.*') ? ' is-active' : '' }}">My Profile</a>
        <a href="{{ route('consulting.payments') }}" class="{{ $consultingNavLink }}{{ request()->routeIs('consulting.payments') ? ' is-active' : '' }}">Payments</a>
        <a href="{{ route('consulting.history') }}" class="{{ $consultingNavLink }}{{ request()->routeIs('consulting.history') ? ' is-active' : '' }}">History</a>
        <form method="POST" action="{{ route('logout') }}" class="m-0">
            @csrf
            <button type="submit" class="{{ $consultingNavLink }}" style="background:transparent;border:0;cursor:pointer;">Log Out</button>
        </form>
        <span class="consulting-portal-nav-switch">
            @include('layouts.partials.portal-dashboard-links', ['portalLinkClass' => $consultingNavLink, 'portalShow' => ['school', 'events', 'journal'], 'portalNewTab' => true, 'portalSwitchLabel' => true, 'portalSwitchHeading' => 'Switch to', 'portalSwitchLabelStyle' => 'font-size:12px;color:#f0c36a;white-space:nowrap;'])
        </span>
    </nav>
</div>
