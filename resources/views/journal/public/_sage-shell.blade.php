@php
    $bannerData = is_array(optional($banner ?? null)->data) ? $banner->data : [];
    $bannerImage = !empty($banner) ? cms_banner_image_url($banner) : '';
    $bannerBg = $bannerData['background_color'] ?? '#000435';
    $bannerColor = trim((string) ($bannerData['color'] ?? ''));
    if ($bannerColor === '') {
        $bannerColor = '#ffffff';
    }
    $pageTitle = $pageTitle ?? '';
    $pageKicker = $pageKicker ?? '';
    $hideBodyHeading = ! empty($hideBodyHeading);
    $bannerDescription = trim((string) ($bannerDescription ?? ''));
    if (! empty($bannerImageOverride)) {
        $bannerImage = $bannerImageOverride;
    }
@endphp
<style>
    .journal-sage-shell {
        width: 100%;
        box-sizing: border-box;
        padding: 28px 1.5rem 4rem;
        background: #fff;
    }
    @media (min-width: 1200px) {
        .journal-sage-shell { padding-left: 72px; padding-right: 72px; }
    }
    .journal-sage-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 28px;
        max-width: 1120px;
        margin: 0 auto;
    }
    @media (min-width: 900px) {
        .journal-sage-grid { grid-template-columns: 240px minmax(0, 1fr); }
    }
    .journal-sage-side {
        border: 1px solid #e5e7eb;
        background: #f8fafc;
        padding: 16px;
        align-self: start;
    }
    .journal-sage-side h2 {
        margin: 0 0 12px;
        font-size: 15px;
        color: #000435;
    }
    .journal-sage-side a {
        display: block;
        color: #1c5fb8;
        text-decoration: none;
        padding: 6px 0;
        border-bottom: 1px solid #e5e7eb;
    }
    .journal-sage-main h1 {
        margin: 0 0 10px;
        color: #000435;
        font-size: 32px;
        line-height: 1.25;
    }
    .journal-sage-kicker {
        margin: 0 0 8px;
        color: #6b7280;
        font-size: 13px;
        letter-spacing: .04em;
        text-transform: uppercase;
    }
    .journal-sage-date {
        margin: 0 0 18px;
        color: #4b5563;
        font-size: 14px;
    }
    .journal-sage-body {
        color: #1f2937;
        font-size: 16px;
        line-height: 1.7;
    }
</style>
<x-banner
    :id="optional($banner ?? null)->id ?: 'journal-sage-banner'"
    :breadcrumb="[]"
    :title="$pageTitle"
    :subtitle="$pageKicker"
    :description="$bannerDescription"
    :backgroundColor="$bannerBg"
    :image="$bannerImage"
    :altText="$pageTitle"
    :color="$bannerColor"
    solidButtonUrl=""
    solidButtonText=""
    solidUrlTarget="1"
    outlineButtonUrl=""
    outlineButtonText=""
    outlineUrlTarget="1"
/>
<div class="journal-sage-shell">
    <div class="journal-sage-grid">
        <aside class="journal-sage-side">
            <h2>Journal</h2>
            <a href="{{ url('/journal') }}">Journal Home</a>
            <a href="{{ route('journal.journals') }}">Journals</a>
            <a href="{{ route('journal.news.index') }}">News &amp; events</a>
            <a href="{{ route('journal.articles.search') }}">Table of Contents</a>
            <a href="{{ route('journal.publish') }}">Publish</a>
        </aside>
        <article class="journal-sage-main">
            @unless($hideBodyHeading)
                @if($pageKicker !== '')
                    <p class="journal-sage-kicker">{{ $pageKicker }}</p>
                @endif
                <h1>{{ $pageTitle }}</h1>
                @if(!empty($pageDate))
                    <p class="journal-sage-date">Published Date: {{ $pageDate }}</p>
                @endif
            @endunless
            <div class="journal-sage-body">
                {{ $slot ?? '' }}
                @yield('sage-body')
            </div>
        </article>
    </div>
</div>
