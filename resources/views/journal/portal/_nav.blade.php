@php
    $journalNavPath = trim(request()->path(), '/');
    $journalManuscriptsHref = route('journal.manuscripts.index');
    $journalUser = auth()->user();
    if ($journalUser && class_exists(\App\Services\JournalWorkflow::class)) {
        if (\App\Services\JournalWorkflow::isAuthor($journalUser)) {
            $journalManuscriptsHref = route('journal.manuscripts.index');
        } elseif (\App\Services\JournalWorkflow::isEditor($journalUser) || \App\Services\JournalWorkflow::isStaff($journalUser)) {
            $journalManuscriptsHref = route('journal.editorial.index');
        } elseif (\App\Services\JournalWorkflow::isReviewer($journalUser)) {
            $journalManuscriptsHref = route('journal.reviews.index');
        }
    }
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
</style>
<div class="journal-portal-nav-wrap">
    <nav class="journal-portal-nav">
        <a href="{{ route('journal.dashboard') }}" class="journal-portal-nav-link{{ $journalNavPath === 'journal/dashboard' ? ' is-active' : '' }}">Journal Dashboard</a>
        <a href="{{ route('journal.profile.edit') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/profile') ? ' is-active' : '' }}">My profile</a>
        <a href="{{ $journalManuscriptsHref }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/manuscripts') || str_starts_with($journalNavPath, 'journal/editorial') || str_starts_with($journalNavPath, 'journal/reviews') ? ' is-active' : '' }}">Manuscripts</a>
        @if($journalUser && class_exists(\App\Services\JournalWorkflow::class) && \App\Services\JournalWorkflow::isAuthor($journalUser) && (\App\Services\JournalWorkflow::isEditor($journalUser) || \App\Services\JournalWorkflow::isStaff($journalUser)))
            <a href="{{ route('journal.editorial.index') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/editorial') ? ' is-active' : '' }}">Editorial</a>
        @endif
        @if($journalUser && class_exists(\App\Services\JournalWorkflow::class) && \App\Services\JournalWorkflow::isReviewer($journalUser) && \App\Services\JournalWorkflow::isAuthor($journalUser))
            <a href="{{ route('journal.reviews.index') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/reviews') ? ' is-active' : '' }}">Reviews</a>
        @endif
        <a href="{{ route('journal.subscriptions.index') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/my-subscriptions') || str_contains($journalNavPath, 'journal/subscriptions/checkout') ? ' is-active' : '' }}">Subscriptions</a>
        <a href="{{ route('journal.articles.search') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/articles') ? ' is-active' : '' }}">Browse articles</a>
        <a href="{{ route('journal.history') }}" class="journal-portal-nav-link{{ str_starts_with($journalNavPath, 'journal/history') ? ' is-active' : '' }}">History</a>
        <a href="{{ route('journal.logout') }}" class="journal-portal-nav-link">Log Out</a>
        <span class="journal-portal-nav-switch">
            @include('layouts.partials.portal-dashboard-links', ['portalLinkClass' => 'journal-portal-nav-link', 'portalShow' => ['school', 'events', 'consulting'], 'portalNewTab' => true, 'portalSwitchLabel' => true, 'portalSwitchHeading' => 'Switch to', 'portalSwitchLabelStyle' => 'font-size:12px;color:#f0c36a;white-space:nowrap;'])
        </span>
    </nav>
</div>
