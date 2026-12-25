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
        justify-content: space-between;
        gap: 10px 18px;
        padding: 10px 1.5rem;
        color: #fff;
        font-size: 14px;
    }
    @media (min-width: 1200px) {
        .journal-portal-nav { padding-left: 72px; padding-right: 72px; }
    }
    .journal-portal-nav-links {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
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
    .journal-portal-identity {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-left: auto;
        color: #fff;
        font-weight: 700;
    }
    .journal-portal-identity a {
        color: #fff;
        text-decoration: none;
        border: 1px solid rgba(255,255,255,0.45);
        padding: 6px 12px;
        border-radius: 8px;
    }
</style>
<div class="journal-portal-nav-wrap">
    <div class="journal-portal-nav">
        <div class="journal-portal-nav-links">
            <a href="{{ route('journal.dashboard') }}" class="journal-portal-nav-link{{ $journalNavPath === 'journal/dashboard' ? ' is-active' : '' }}">Dashboard</a>
            <a href="{{ route('journal.profile.edit') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/profile') ? ' is-active' : '' }}">My profile</a>
            <a href="{{ route('journal.manuscripts.index') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/manuscripts') ? ' is-active' : '' }}">Manuscripts</a>
            <a href="{{ route('journal.subscriptions.index') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/my-subscriptions') ? ' is-active' : '' }}">Subscriptions</a>
            <a href="{{ route('journal.articles.search') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/articles') ? ' is-active' : '' }}">Browse articles</a>
        </div>
        <div class="journal-portal-identity">
            <span>{{ $journalNavName }}@if($journalNavCode !== '') · {{ $journalNavCode }}@endif</span>
            <a href="{{ route('journal.logout') }}">Log out</a>
        </div>
    </div>
</div>
