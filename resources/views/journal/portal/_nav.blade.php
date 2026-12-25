@php
    $journalNavUser = auth()->user();
    $journalNavName = trim((string) ($journalNavUser->name ?? '')) ?: 'Author';
    if (function_exists('display_person_name')) {
        $journalNavName = display_person_name($journalNavName) ?: $journalNavName;
    }
    $journalNavCode = function_exists('journal_author_code') ? journal_author_code($journalNavUser) : '';
    $journalNavPath = trim(request()->path(), '/');
@endphp
<style>
    .journal-portal-nav-wrap {
        position: sticky;
        top: 64px;
        z-index: 40;
        background: #000435;
        border-bottom: 3px solid #c9a227;
    }
    .journal-portal-nav {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 18px;
        padding: 10px 1.5rem;
        color: #fff;
        font-size: 14px;
    }
    @media (min-width: 1200px) {
        .journal-portal-nav { padding-left: 72px; padding-right: 72px; }
    }
    .journal-portal-nav-link {
        color: #fff;
        text-decoration: none;
        padding: 7px 12px;
        border-radius: 8px;
        background: transparent;
    }
    .journal-portal-nav-link:hover,
    .journal-portal-nav-link.is-active {
        background: #1c5fb8;
        color: #fff;
    }
    .journal-portal-nav-switch {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 14px;
        margin-left: 8px;
        padding-left: 14px;
        border-left: 1px solid rgba(255,255,255,0.35);
    }
    .journal-portal-identity {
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
    .journal-portal-identity-sep {
        font-weight: 600;
        opacity: 0.8;
    }
    @media (min-width: 1200px) {
        .journal-portal-identity {
            padding-left: 72px;
            padding-right: 72px;
        }
    }
</style>
<div class="journal-portal-nav-wrap">
    <nav class="journal-portal-nav">
        <a href="{{ route('journal.dashboard') }}" class="journal-portal-nav-link{{ $journalNavPath === 'journal/dashboard' ? ' is-active' : '' }}">Journal Dashboard</a>
        <a href="{{ route('journal.profile.edit') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/profile') ? ' is-active' : '' }}">My profile</a>
        <a href="{{ route('journal.manuscripts.index') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/manuscripts') ? ' is-active' : '' }}">Manuscripts</a>
        <a href="{{ route('journal.subscriptions.index') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/my-subscriptions') || str_contains($journalNavPath, 'journal/subscriptions/checkout') ? ' is-active' : '' }}">Subscriptions</a>
        <a href="{{ route('journal.articles.search') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/articles') ? ' is-active' : '' }}">Browse articles</a>
        <a href="{{ route('journal.logout') }}" class="journal-portal-nav-link">Log Out</a>
        <span class="journal-portal-nav-switch">
            @include('layouts.partials.portal-dashboard-links', ['portalLinkClass' => 'journal-portal-nav-link', 'portalShow' => ['school', 'events'], 'portalNewTab' => true, 'portalSwitchLabel' => true, 'portalSwitchHeading' => 'Switch to', 'portalSwitchLabelStyle' => 'font-size:12px;color:#f0c36a;white-space:nowrap;'])
        </span>
    </nav>
</div>
@if($journalNavUser)
    <p class="journal-portal-identity">
        @if($journalNavCode !== '')
            <span>{{ $journalNavCode }}</span>
            <span class="journal-portal-identity-sep">|</span>
        @endif
        <span>{{ $journalNavName }}</span>
    </p>
@endif
