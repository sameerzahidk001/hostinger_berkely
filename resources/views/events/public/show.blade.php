@extends('layouts.app')
@section('title', $row->title)
@section('content')
@php
    $tz = $row->timezone ?: config('app.timezone');
    $applyOptions = $row->enabledApplyOptions();
    if (defined(\App\Models\Event::class . '::PUBLIC_APPLY_ORDER')) {
        $orderedApplyOptions = [];
        foreach (\App\Models\Event::PUBLIC_APPLY_ORDER as $applyKey) {
            if (array_key_exists($applyKey, $applyOptions)) {
                $orderedApplyOptions[$applyKey] = $applyOptions[$applyKey];
            }
        }
        foreach ($applyOptions as $applyKey => $applyLabel) {
            if (! array_key_exists($applyKey, $orderedApplyOptions)) {
                $orderedApplyOptions[$applyKey] = $applyLabel;
            }
        }
        $applyOptions = $orderedApplyOptions;
    }
    $open = $row->applicationsOpen();
    $myRegisteredApplyTypes = [];
    if (auth()->check()) {
        $myRegisteredApplyTypes = $row->applications
            ->where('user_id', auth()->id())
            ->filter(fn ($app) => in_array((string) $app->status, ['pending', 'approved'], true))
            ->pluck('apply_as')
            ->unique()
            ->values()
            ->all();
    }
    $eventStarted = $row->hasStarted();
    $sponsorCompanies = $row->sponsorCompanies();
    $exhibitorCompanies = $row->exhibitorCompanies();
    $paidSponsorNames = $row->paidCompanyNames('sponsor')->reject(function ($name) use ($sponsorCompanies) {
        return $sponsorCompanies->contains(fn ($company) => strcasecmp((string) $company->company_name, (string) $name) === 0);
    })->values();
    $paidExhibitorNames = $row->paidCompanyNames('exhibit')->reject(function ($name) use ($exhibitorCompanies) {
        return $exhibitorCompanies->contains(fn ($company) => strcasecmp((string) $company->company_name, (string) $name) === 0);
    })->values();
    $sponsorPackages = $row->uniqueActivePackages('sponsor');
    $exhibitorPackages = $row->uniqueActivePackages('exhibitor');
    $specialTickets = method_exists($row, 'specialTicketRows') ? $row->specialTicketRows() : [];
    $mySpecialTicketIds = [];
    if (auth()->check()) {
        $mySpecialTicketIds = $row->applications
            ->where('user_id', auth()->id())
            ->filter(fn ($app) => in_array((string) $app->status, ['pending', 'approved'], true))
            ->map(function ($app) {
                if (method_exists($app, 'specialTicketTypeId')) {
                    return $app->specialTicketTypeId();
                }

                return 0;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
    $showRegisterTab = method_exists($row, 'showPublicRegistration')
        ? $row->showPublicRegistration()
        : (($applyOptions !== [] || $specialTickets !== []) && ! $eventStarted);
    $showMemberFee = method_exists($row, 'showMemberJoiningFee') ? $row->showMemberJoiningFee() : ! $eventStarted;
    $showSponsorPackages = ! $eventStarted && $sponsorPackages->isNotEmpty();
    $showExhibitorPackages = ! $eventStarted && $exhibitorPackages->isNotEmpty();
    $showSponsorsTab = $sponsorCompanies->isNotEmpty() || $paidSponsorNames->isNotEmpty() || $showSponsorPackages;
    $showExhibitorsTab = $exhibitorCompanies->isNotEmpty() || $paidExhibitorNames->isNotEmpty() || $showExhibitorPackages;
    $showLivestreamTab = $row->showLivestreamGalleryTab();
    $livestreams = $showLivestreamTab ? $row->publicLivestreams : collect();
    $eventByGroups = $row->eventByPartnersGroupedBySection();
    $showEventBy = $eventByGroups->isNotEmpty();
    $sectionNo = 0;
    $sectionNumbers = [];
    $sectionNumbers['overview'] = ++$sectionNo;
    if ($row->show_agenda || $row->show_speakers) {
        $sectionNumbers['agenda'] = ++$sectionNo;
    }
    if ($row->isPhysical()) {
        $sectionNumbers['venue'] = ++$sectionNo;
    }
    if ($showRegisterTab) {
        $sectionNumbers['register'] = ++$sectionNo;
    }
    if ($showLivestreamTab) {
        $sectionNumbers['livestream'] = ++$sectionNo;
    }
    if ($row->show_gallery) {
        $sectionNumbers['gallery'] = ++$sectionNo;
    }
    if ($showSponsorsTab) {
        $sectionNumbers['sponsors'] = ++$sectionNo;
    }
    if ($showExhibitorsTab) {
        $sectionNumbers['exhibitors'] = ++$sectionNo;
    }
    if ($showEventBy) {
        $sectionNumbers['eventBy'] = ++$sectionNo;
    }
    $sectionNumbers['contact'] = ++$sectionNo;
    $sectionNumbers['reviews'] = ++$sectionNo;
    $upcomingEvents = collect($upcomingEvents ?? []);
    $relatedEvents = collect($relatedEvents ?? []);
    $showUpcomingEvents = $upcomingEvents->isNotEmpty();
    $showPastEvents = $relatedEvents->isNotEmpty();
@endphp
@php
    $tabBase = 'px-2 py-1 border no-underline whitespace-nowrap text-[10px] leading-none sm:text-[11px] font-semibold';
    $tabActive = $tabBase . ' bg-crimson text-white border-crimson';
    $tabIdle = $tabBase . ' border-white/80 text-white bg-transparent hover:bg-crimson hover:border-crimson hover:text-white';
    $sectionHeading = 'text-3xl md:text-4xl font-bold text-crimson mb-4';
    $goldStyle = 'color:#f8961f';
    $primaryTopic = $row->topics->first();
@endphp
<style>
    /* Inline heights — Tailwind arbitrary h-[96px] was compiling to 0 on live and collapsing the spacer */
    #event-hero-spacer {
        background: #000435;
        height: 64px;
    }
    .event-star-rating {
        display: inline-flex;
        flex-direction: row-reverse;
        gap: 2px;
    }
    .event-star-rating input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .event-star-rating label {
        cursor: pointer;
        font-size: 28px;
        line-height: 1;
        color: #d1d5db;
    }
    .event-star-rating input:checked ~ label,
    .event-star-rating label:hover,
    .event-star-rating label:hover ~ label {
        color: #f8961f;
    }
    #event-sticky-hero {
        background: rgba(0, 0, 0, 0.64);
        -webkit-backdrop-filter: blur(8px);
        backdrop-filter: blur(8px);
        position: relative;
        top: auto;
    }
    #event-hero-pin {
        display: none;
        height: 0;
    }
    .event-page-shell {
        width: 100%;
        box-sizing: border-box;
        padding-left: 1.5rem;
        padding-right: 1.5rem;
    }
    @media (min-width: 1200px) {
        .event-page-shell {
            padding-left: 72px;
            padding-right: 72px;
        }
    }
    #event-sticky-hero > div {
        padding-top: 12px;
        padding-bottom: 10px;
    }
    #event-section-tabs {
        flex-wrap: nowrap;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-top: 0;
        padding-top: 4px;
        gap: 6px;
    }
    .event-hero-layout {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 20px;
    }
    .event-hero-main {
        min-width: 0;
        flex: 1;
    }
    .event-countdown {
        flex: 0 0 auto;
        text-align: center;
        color: #fff;
        padding-top: 4px;
    }
    .event-countdown-caption {
        color: #f8961f;
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 6px;
        letter-spacing: .04em;
        text-transform: uppercase;
    }
    .event-countdown-units {
        display: flex;
        justify-content: center;
        gap: 8px;
    }
    .event-countdown-units div {
        min-width: 58px;
        background: #800000;
        border: 1px solid #800000;
        padding: 6px 4px 5px;
    }
    .event-countdown-units strong {
        display: block;
        font-size: 22px;
        line-height: 1.1;
        color: #fff;
    }
    .event-countdown-units span {
        display: block;
        margin-top: 2px;
        font-size: 10px;
        color: #fff;
        text-transform: uppercase;
    }
    @media (max-width: 767px) {
        .event-hero-layout {
            flex-direction: column;
            gap: 10px;
        }
        .event-countdown {
            width: 100%;
            text-align: center;
        }
        .event-countdown-units {
            justify-content: center;
        }
    }
    #event-section-tabs a {
        flex: 0 0 auto;
        font-size: 10px !important;
        line-height: 1.1 !important;
        padding: 4px 7px !important;
    }
    .event-tab-label-short {
        display: none;
    }
    .event-tab-label-full {
        display: inline;
    }
    @media (max-width: 767px) {
        #event-section-tabs {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            flex-wrap: wrap;
            overflow-x: visible;
            width: 100%;
        }
        #event-section-tabs a {
            flex: none;
            width: 100%;
            text-align: center;
            white-space: normal !important;
            font-size: 10px !important;
            line-height: 1.2 !important;
            padding: 7px 4px !important;
        }
        .event-tab-label-full {
            display: none;
        }
        .event-tab-label-short {
            display: inline;
        }
        #event-hero-pin {
            display: none;
            height: 0;
        }
    }
    #event-sticky-hero h1 {
        margin-bottom: 4px !important;
    }
    #agenda .agenda-slot {
        border: 1px solid #b5453c;
        background: #fff;
        margin-bottom: 14px;
    }
    #agenda .agenda-slot-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 16px;
        background: #c0453c;
        color: #fff;
        padding: 8px 12px;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.35;
    }
    #agenda .agenda-slot-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 16px;
        padding: 8px 12px 0;
        color: #1f2937;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.3;
    }
    #agenda .agenda-slot-meta span {
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    #agenda .agenda-slot-meta img {
        width: 18px;
        height: 18px;
        object-fit: contain;
        flex: 0 0 18px;
    }
    #agenda .agenda-slot-time { flex: 0 0 auto; }
    #agenda .agenda-slot-topic {
        flex: 1 1 220px;
        min-width: 0;
    }
    #agenda .agenda-slot-place { flex: 0 0 auto; margin-left: auto; text-align: right; }
    #agenda .agenda-slot-desc {
        padding: 7px 12px;
        border-bottom: 1px solid #b5453c;
        color: #222;
        font-size: 13px;
        line-height: 1.4;
    }
    #agenda .agenda-slot-desc strong { font-weight: 700; }
    #agenda .agenda-speaker-box {
        padding: 12px;
        border: 0;
    }
    #agenda .agenda-speaker-box + .agenda-speaker-box {
        border-top: 1px solid #ead4d2;
    }
    #agenda .agenda-speaker-box img,
    #agenda .agenda-speaker-box .agenda-speaker-fallback {
        border: 0;
        outline: 0;
    }
    #agenda .agenda-speaker {
        display: flex;
        flex-direction: row;
        align-items: flex-start;
        gap: 14px;
    }
    #agenda .agenda-speaker-photo,
    #agenda .agenda-speaker-photo a {
        display: block;
        width: 216px;
    }
    #agenda .agenda-speaker img,
    #agenda .agenda-speaker-fallback {
        width: 216px;
        height: 256px;
        object-fit: cover;
        object-position: top;
    }
    #agenda .agenda-speaker-fallback {
        min-height: 0;
        background: #eef2f7;
    }
    #agenda .agenda-speaker-role {
        margin-top: 6px;
        text-align: center;
        font-size: 13px;
        font-weight: 800;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: #111;
    }
    #agenda .agenda-speaker-name {
        font-size: 1.05rem;
        line-height: 1.25;
        font-weight: 700;
        color: #8b1e1e;
        margin-bottom: 4px;
    }
    #agenda .agenda-speaker-copy {
        flex: 1;
        min-width: 0;
        overflow-wrap: anywhere;
    }
    #agenda .agenda-speaker-copy ul {
        max-width: none;
    }
    @media (max-width: 639px) {
        #agenda .agenda-slot-head {
            flex-direction: column;
            align-items: flex-start;
        }
        #agenda .agenda-slot-topic {
            flex: 0 0 auto;
            width: 100%;
            padding-left: 0;
            padding-top: 6px;
            border-left: 0;
            border-top: 2px solid #f0c14b;
        }
        #agenda .agenda-slot-place {
            margin-left: 0;
            text-align: left;
        }
        #agenda .agenda-speaker {
            flex-direction: column;
        }
        #agenda .agenda-speaker-photo,
        #agenda .agenda-speaker-photo a,
        #agenda .agenda-speaker img,
        #agenda .agenda-speaker-fallback {
            width: 100%;
            height: auto;
        }
        #agenda .agenda-speaker img {
            max-height: none;
            object-fit: contain;
        }
        #agenda .agenda-speaker-name {
            font-size: 1.35rem;
        }
    }
    #register {
        border: 1px solid #d9e2f1;
        background: linear-gradient(180deg, #f7f9fd 0%, #eef3fa 100%);
        border-radius: 18px;
        box-shadow: 0 12px 28px rgba(0, 4, 53, 0.08);
        padding: 22px 22px 24px;
    }
    #register .event-register-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 18px;
        align-items: stretch;
    }
    #register.has-special-tickets .event-register-grid {
        grid-template-columns: minmax(0, 1.15fr) minmax(280px, 0.85fr);
    }
    #register .event-register-panel,
    #register .event-special-tickets-panel {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        padding: 18px 18px 16px;
        box-sizing: border-box;
    }
    #register .event-special-tickets-panel {
        background: #000435;
        border-color: #000435;
        color: #fff;
    }
    #register .event-register-kicker {
        margin: 0 0 6px;
        color: #800000;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
    #register .event-special-tickets-panel .event-register-kicker {
        color: #f0c36a;
    }
    #register .event-special-seats-note {
        margin: 0 0 12px;
        color: #e5e7eb;
        font-size: 13px;
        line-height: 1.45;
        font-weight: 400;
    }
    #register .event-register-panel h3,
    #register .event-special-tickets-panel h3 {
        margin: 0 0 12px;
        font-size: 22px;
        line-height: 1.2;
        font-weight: 700;
        color: #000435;
        font-family: Georgia, 'Times New Roman', serif;
    }
    #register .event-special-tickets-panel h3 {
        color: #fff;
    }
    #register .event-register-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }
    #register .event-register-actions a,
    #register .event-register-actions button,
    #register .event-register-actions span {
        display: inline-block;
        box-sizing: border-box;
        text-align: center;
        white-space: nowrap;
        font-size: 14px;
        line-height: 1.2;
        padding: 10px 16px;
        border-radius: 10px;
        font-weight: 700;
    }
    #register .event-special-ticket-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 12px;
        padding: 12px;
        margin: 0 0 10px;
    }
    #register .event-special-ticket-card:last-child {
        margin-bottom: 0;
    }
    #register .event-special-ticket-meta {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }
    #register .event-special-ticket-meta img {
        width: auto;
        height: 44px;
        max-width: 88px;
        object-fit: contain;
        flex: 0 0 auto;
        background: transparent;
        border-radius: 0;
        padding: 0;
        box-sizing: border-box;
    }
    #register .event-special-ticket-name {
        display: block;
        font-weight: 700;
        color: #fff;
        line-height: 1.2;
    }
    #register .event-special-ticket-fee {
        display: block;
        color: #f0c36a;
        font-size: 13px;
        margin-top: 2px;
    }
    #register .event-special-ticket-buy,
    #register .event-special-ticket-status {
        display: inline-block;
        box-sizing: border-box;
        text-align: center;
        white-space: nowrap;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.2;
        padding: 9px 14px;
        border-radius: 10px;
        text-decoration: none;
    }
    #register .event-special-ticket-buy {
        background: #f0c36a;
        color: #000435;
    }
    #register .event-special-ticket-status {
        background: rgba(255, 255, 255, 0.12);
        color: #d1d5db;
        cursor: not-allowed;
    }
    @media (max-width: 899px) {
        #register.has-special-tickets .event-register-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 767px) {
        #register {
            padding: 14px 12px;
        }
        #register .event-register-actions {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 6px;
        }
        #register .event-register-actions a,
        #register .event-register-actions button,
        #register .event-register-actions span {
            display: block;
            font-size: 10px;
            padding: 8px 3px;
        }
        #register .event-special-ticket-card {
            align-items: flex-start;
            flex-direction: column;
        }
        #register .event-special-ticket-buy,
        #register .event-special-ticket-status {
            width: 100%;
        }
    }
    @media (min-width: 768px) {
        #event-hero-spacer { height: 64px; }
        #event-sticky-hero { top: auto; }
    }
    /* Clear the fixed site nav when jumping to section tabs */
    #overview, #agenda, #venue, #register, #sponsors, #exhibitors,
    #livestream-gallery, #gallery, #event-by, #reviews, #contact, #upcoming-events, #related-events {
        scroll-margin-top: 80px;
    }
    .event-carousel {
        position: relative;
        padding: 0 46px;
    }
    .event-carousel-viewport {
        overflow: hidden;
    }
    .event-carousel-track {
        display: flex;
        gap: 20px;
        transition: transform 0.28s ease;
    }
    .event-carousel-slide {
        flex: 0 0 100%;
        min-width: 0;
    }
    @media (min-width: 768px) {
        .event-carousel-slide {
            flex-basis: calc((100% - 20px) / 2);
        }
    }
    @media (min-width: 1024px) {
        .event-carousel-slide {
            flex-basis: calc((100% - 40px) / 3);
        }
    }
    @media (min-width: 1280px) {
        .event-carousel--events .event-carousel-slide {
            flex-basis: calc((100% - 80px) / 5);
        }
    }
    .event-carousel-btn {
        position: absolute;
        top: 38%;
        width: 36px;
        height: 36px;
        border: 0;
        border-radius: 999px;
        background: #000435;
        color: #fff;
        font-size: 22px;
        line-height: 1;
        cursor: pointer;
        z-index: 2;
    }
    .event-carousel-btn[disabled] {
        opacity: 0.35;
        cursor: default;
    }
    .event-carousel-prev { left: 0; }
    .event-carousel-next { right: 0; }
    .event-carousel-slide .events-public-card { height: 100%; }
    .event-livestream-layout {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
        align-items: start;
    }
    .event-livestream-side {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }
    @media (min-width: 900px) {
        .event-livestream-layout {
            grid-template-columns: minmax(0, 1.7fr) minmax(220px, 0.72fr);
            gap: 24px;
            align-items: start;
        }
        .event-livestream-layout.is-single {
            grid-template-columns: 50%;
            justify-content: center;
        }
        .event-livestream-side {
            gap: 16px;
            justify-content: space-between;
            align-items: stretch;
        }
        .event-livestream-side .event-livestream-stage {
            display: flex;
            flex-direction: column;
            align-items: stretch;
            width: 100%;
        }
        .event-livestream-side .event-livestream-frame {
            padding-top: 0;
            width: 100%;
        }
        .event-livestream-side .event-livestream-meta {
            padding-top: 8px;
            width: 100%;
        }
        .event-livestream-side .event-livestream-meta p {
            margin-bottom: 4px;
        }
        .event-livestream-side .event-livestream-meta h3 {
            font-size: 14px;
            margin-bottom: 8px;
        }
        .event-livestream-side .event-livestream-frame span span {
            width: 48px !important;
            height: 48px !important;
            font-size: 20px !important;
        }
    }
    .event-livestream-stage {
        width: 100%;
        max-width: none;
        margin: 0;
        position: static;
        left: auto;
        transform: none;
    }
    .event-livestream-side .event-livestream-meta h3 {
        font-size: 15px;
        margin-bottom: 8px;
    }
    .event-livestream-side .event-livestream-meta a {
        padding: 6px 12px;
    }
    .event-livestream-frame {
        position: relative;
        width: 100%;
        padding-top: 56.25%;
        background: #0b1020;
        overflow: hidden;
    }
    .event-livestream-frame iframe,
    .event-livestream-frame img,
    .event-livestream-frame video {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        border: 0;
        display: block;
        object-fit: cover;
    }
    .event-livestream-side .event-livestream-frame img {
        object-fit: contain;
        background: #0b1020;
    }
    .event-livestream-meta {
        padding: 12px 0 0;
        text-align: center;
    }
    .event-package-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 18px;
    }
    @media (min-width: 768px) {
        .event-package-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1100px) {
        .event-package-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    .event-package-box {
        display: flex;
        flex-direction: column;
        height: 100%;
        box-sizing: border-box;
        background: #fff;
        border: 1px solid #e0c98a;
        border-radius: 16px;
        padding: 20px 18px 18px;
        box-shadow: 0 10px 24px rgba(0, 4, 53, 0.08);
    }
    .event-package-box h3 {
        margin: 0 0 8px;
        color: #000435;
        font-size: 18px;
        line-height: 1.3;
        font-weight: 700;
    }
    .event-package-fee {
        margin: 0 0 12px;
        color: #800000;
        font-size: 18px;
        font-weight: 700;
    }
    .event-package-box .event-package-features {
        flex: 1 1 auto;
        margin-bottom: 14px;
    }
    .event-package-action {
        margin-top: auto;
    }
    .event-package-action a,
    .event-package-action span {
        display: inline-block;
        padding: 8px 14px;
        font-size: 13px;
        text-decoration: none;
        border-radius: 6px;
    }
    .event-package-action a {
        background: #000435;
        color: #fff;
    }
    .event-package-action span {
        border: 1px solid #d1d5db;
        color: #9ca3af;
        background: #f3f4f6;
        cursor: not-allowed;
    }
</style>
{{-- Spacer clears fixed site nav; event header scrolls with the page --}}
<div id="event-hero-spacer" aria-hidden="true"></div>
<div id="event-hero-pin" aria-hidden="true"></div>
<div id="event-sticky-hero" class="text-white shadow-md w-full">
    <div class="event-page-shell pt-5 pb-5">
        <div class="event-hero-layout">
        <div class="event-hero-main">
            <p class="mb-2 flex flex-wrap items-center gap-x-2 gap-y-1" style="{{ $goldStyle }}; font-size:11px; font-weight:700; line-height:1.3;">
                <a href="{{ route('events.index') }}" class="underline" style="{{ $goldStyle }}">Events</a>
                @if($primaryTopic)
                    <span style="opacity:.7" aria-hidden="true">|</span>
                    <a href="{{ route('events.topics.show', $primaryTopic->slug) }}" class="underline" style="{{ $goldStyle }}">{{ $primaryTopic->name }}</a>
                @endif
                <span style="opacity:.7" aria-hidden="true">|</span>
                <a href="{{ route('events.index', ['tab' => 'all', 'type' => $row->resolvedEventType()]) }}" class="underline" style="{{ $goldStyle }}">{{ $row->eventTypeLabel() }}</a>
            </p>
            @php
                $subtitle = trim((string) ($row->subtitle ?? ''));
                $hideSubtitle = $subtitle === ''
                    || preg_match('/berkeley\s+school/i', $subtitle)
                    || preg_match('/business,\s*arts\s*&\s*sciences/i', $subtitle);
            @endphp
            @if(! $hideSubtitle)
                <p class="text-sm sm:text-base mb-2" style="{{ $goldStyle }}">{{ $subtitle }}</p>
            @endif
            <h1 class="text-2xl sm:text-3xl md:text-4xl font-bold mb-2 leading-tight">{{ $row->title }}</h1>

            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1 text-xs sm:text-sm mb-2" style="color:#ffffff;">
                @if($row->cpdCreditsLabel())
                    <span><strong class="font-semibold">CPD:</strong> {{ $row->cpdCreditsLabel() }}</span>
                    <span style="{{ $goldStyle }}" aria-hidden="true">|</span>
                @endif
                <span><strong class="font-semibold">Date:</strong> {{ $row->listingDateLabel() }}</span>
                <span style="{{ $goldStyle }}" aria-hidden="true">|</span>
                <span><strong class="font-semibold">Time:</strong> {{ $row->listingTimeLabel() }}</span>
                @if(method_exists($row, 'participantsLabel') && $row->participantsLabel())
                    <span style="{{ $goldStyle }}" aria-hidden="true">|</span>
                    <span><strong class="font-semibold">Participants:</strong> {{ $row->participantsCount() }}</span>
                @endif
                @if($row->isPhysical())
                    <span style="{{ $goldStyle }}" aria-hidden="true">|</span>
                    <span>
                        <strong class="font-semibold">Venue:</strong> {{ $row->venueDisplayLabel() !== '' ? $row->venueDisplayLabel() : 'Venue TBC' }}
                    </span>
                    <span style="{{ $goldStyle }}" aria-hidden="true">|</span>
                    <span>
                        <a href="#venue" data-event-scroll class="underline" style="color:#ffffff;">Map</a>
                    </span>
                @endif
                @if($showMemberFee)
                    <span style="{{ $goldStyle }}" aria-hidden="true">|</span>
                    <span><strong class="font-semibold">Member Joining Fee:</strong> {{ $row->attendFeeLabel() }}</span>
                @endif
            </div>

            <nav id="event-section-tabs" class="flex flex-nowrap gap-1.5 pt-1">
                <a href="#overview" data-event-tab class="{{ $tabActive }}">{{ $sectionNumbers['overview'] }}. Overview</a>
                @if($row->show_agenda || $row->show_speakers)<a href="#agenda" data-event-tab class="{{ $tabIdle }}"><span class="event-tab-label-full">{{ $sectionNumbers['agenda'] }}. Agenda &amp; speakers</span><span class="event-tab-label-short">{{ $sectionNumbers['agenda'] }}. Agenda</span></a>@endif
                @if($row->isPhysical())<a href="#venue" data-event-tab class="{{ $tabIdle }}">{{ $sectionNumbers['venue'] }}. Venue</a>@endif
                @if($showRegisterTab)<a href="#register" data-event-tab class="{{ $tabIdle }}">{{ $sectionNumbers['register'] }}. Register</a>@endif
                @if($showLivestreamTab)<a href="#livestream-gallery" data-event-tab class="{{ $tabIdle }}">{{ $sectionNumbers['livestream'] }}. Livestream Gallery</a>@endif
                @if($row->show_gallery)<a href="#gallery" data-event-tab class="{{ $tabIdle }}">{{ $sectionNumbers['gallery'] }}. Gallery</a>@endif
                @if($showSponsorsTab)<a href="#sponsors" data-event-tab class="{{ $tabIdle }}">{{ $sectionNumbers['sponsors'] }}. Sponsors</a>@endif
                @if($showExhibitorsTab)<a href="#exhibitors" data-event-tab class="{{ $tabIdle }}">{{ $sectionNumbers['exhibitors'] }}. Exhibitors</a>@endif
                @if($showEventBy)<a href="#event-by" data-event-tab class="{{ $tabIdle }}">{{ $sectionNumbers['eventBy'] }}. Event by</a>@endif
                <a href="#contact" data-event-tab class="{{ $tabIdle }}">{{ $sectionNumbers['contact'] }}. Contact</a>
                <a href="#reviews" data-event-tab class="{{ $tabIdle }}">{{ $sectionNumbers['reviews'] }}. Reviews</a>
            </nav>
        </div>
        @if($row->showCountdown())
            @php
                $countdownTz = $row->timezone ?: config('app.timezone');
                $countdownStart = $row->starts_at->copy()->timezone($countdownTz)->toIso8601String();
            @endphp
            <div id="event-countdown" class="event-countdown" data-start="{{ $countdownStart }}">
                <div class="event-countdown-caption">Starts in</div>
                <div class="event-countdown-units">
                    <div class="event-countdown-days"><strong data-unit="days">0</strong><span>Days</span></div>
                    <div><strong data-unit="hours">0</strong><span>Hours</span></div>
                    <div><strong data-unit="minutes">0</strong><span>Minutes</span></div>
                    <div><strong data-unit="seconds">0</strong><span>Seconds</span></div>
                </div>
            </div>
        @endif
        </div>
    </div>
</div>
<script>
(function () {
    var activeCls = @json($tabActive);
    var idleCls = @json($tabIdle);
    function navOffset() {
        return 64;
    }
    function setActive(hash) {
        document.querySelectorAll('#event-section-tabs [data-event-tab]').forEach(function (a) {
            var target = a.getAttribute('href');
            a.className = (target === hash) ? activeCls : idleCls;
        });
    }
    function softScroll(a) {
        var href = a.getAttribute('href') || '';
        if (href.charAt(0) !== '#') return;
        var el = document.getElementById(href.slice(1));
        if (!el) return;
        var targetTop = el.getBoundingClientRect().top + window.pageYOffset;
        var offset = navOffset() + 16;
        var dest = Math.max(0, targetTop - offset);
        window.scrollTo({ top: dest, behavior: 'smooth' });
        if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', window.location.pathname + window.location.search);
        }
        if (a.hasAttribute('data-event-tab')) {
            setActive(href);
        }
    }
    document.querySelectorAll('#event-section-tabs [data-event-tab], [data-event-scroll]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            softScroll(a);
        });
    });

})();
</script>
<script>
(function () {
    var box = document.getElementById('event-countdown');
    if (!box) return;
    var start = Date.parse(box.getAttribute('data-start') || '');
    if (!start) return;
    var caption = box.querySelector('.event-countdown-caption');
    function pad(n) { return n < 10 ? '0' + n : String(n); }
    function tick() {
        var diff = Math.max(0, start - Date.now());
        var days = Math.floor(diff / 86400000);
        var hours = Math.floor((diff % 86400000) / 3600000);
        var minutes = Math.floor((diff % 3600000) / 60000);
        var seconds = Math.floor((diff % 60000) / 1000);
        box.querySelector('[data-unit="days"]').textContent = pad(days);
        box.querySelector('[data-unit="hours"]').textContent = pad(hours);
        box.querySelector('[data-unit="minutes"]').textContent = pad(minutes);
        box.querySelector('[data-unit="seconds"]').textContent = pad(seconds);
        if (caption) caption.textContent = diff === 0 ? 'Started' : 'Starts in';
    }
    tick();
    setInterval(tick, 1000);
})();
</script>

<div class="event-page-shell pt-6 pb-12">
    <section class="mb-12" id="overview">
        <h2 class="{{ $sectionHeading }}">{{ $sectionNumbers['overview'] }}. Overview</h2>
        @if($row->summary)
            <div class="prose max-w-none mb-4">{!! $row->summary !!}</div>
        @endif
        @if($row->body)
            <div class="prose max-w-none mb-8">{!! $row->body !!}</div>
        @elseif(! $row->summary && $row->overviewPartners()->isEmpty())
            <p class="text-gray-500">Overview coming soon.</p>
        @endif

        @foreach($row->partnersGroupedBySection() as $sectionLabel => $partners)
            <div class="mt-8 mb-6">
                <h3 class="text-2xl font-bold text-crimson mb-4">{{ $sectionLabel }}</h3>
                @include('events.public._company-grid', ['companies' => $partners])
            </div>
        @endforeach

    </section>

    @if($row->show_agenda || $row->show_speakers)
        <section class="mb-12" id="agenda">
            <h2 class="{{ $sectionHeading }} mb-3">{{ $sectionNumbers['agenda'] }}. Agenda &amp; speakers</h2>
            @forelse($agendaByDay as $dayKey => $sessions)
                <div class="mb-8">
                    <div class="flex flex-col gap-3">
                        @foreach($sessions as $session)
                            @php
                                $linked = $session->linkedSpeakers();
                                $topicTitle = trim((string) $session->title);
                                $topicTitle = trim($topicTitle, " \t\n\r\0\x0B\"“”'");
                                $topicLabel = stripos($topicTitle, 'Topic:') === 0
                                    ? $topicTitle
                                    : 'Topic: "' . $topicTitle . '"';
                                $sessionDateLabel = method_exists($row, 'agendaDisplayDateLabel')
                                    ? $row->agendaDisplayDateLabel($session)
                                    : ($dayKey === 'undated' ? 'Date TBC' : \Carbon\Carbon::parse($dayKey)->format('l, d M Y'));
                                $sessionDescription = trim((string) $session->description);
                                $descriptionMentionsSpeaker = $linked->contains(fn ($sp) => trim((string) $sp->name) !== '' && stripos($sessionDescription, $sp->name) !== false);
                                $descriptionIsDuplicate = $sessionDescription !== '' && (
                                    stripos($sessionDescription, 'Topic:') === 0
                                    || ($topicTitle !== '' && $descriptionMentionsSpeaker && stripos($sessionDescription, $topicTitle) !== false)
                                );
                                $showDescription = $sessionDescription !== '' && ! $descriptionIsDuplicate;
                                $placeBits = array_values(array_filter([
                                    trim((string) $session->track),
                                    trim((string) $session->room),
                                ], fn ($v) => $v !== ''));
                            @endphp
                            <article class="agenda-slot">
                                <div class="agenda-slot-meta">
                                    <span>
                                        <img src="{{ asset('images/events/icon-calendar.svg') }}" alt="Date" width="18" height="18">
                                        {{ $sessionDateLabel }}
                                    </span>
                                    <span>
                                        <img src="{{ asset('images/events/icon-time.svg') }}" alt="Time" width="18" height="18">
                                        {{ $session->timeLabel() ?: 'TBC' }} {{ $tz }}
                                    </span>
                                </div>
                                <div class="agenda-slot-head">
                                    <div class="agenda-slot-topic">{{ $topicLabel }}</div>
                                    @if($placeBits !== [])
                                        <div class="agenda-slot-place">{{ implode(' | ', $placeBits) }}</div>
                                    @endif
                                </div>
                                @if($showDescription)
                                    <div class="agenda-slot-desc"><strong>Description:</strong> {{ $sessionDescription }}</div>
                                @endif
                                @if($linked->isNotEmpty())
                                    @foreach($linked as $sp)
                                        @php
                                            $profileUrl = $sp->publicProfileUrl();
                                            $affiliations = $sp->affiliationLines();
                                            $primaryTitle = $sp->primaryTitleLabel();
                                        @endphp
                                        <div class="agenda-speaker-box">
                                            <div class="agenda-speaker">
                                                <div class="agenda-speaker-photo">
                                                    @if($sp->photoUrl())
                                                        @if($profileUrl)
                                                            <a href="{{ $profileUrl }}">
                                                                <img src="{{ $sp->photoUrl() }}" alt="{{ $sp->name }}">
                                                            </a>
                                                        @else
                                                            <img src="{{ $sp->photoUrl() }}" alt="{{ $sp->name }}">
                                                        @endif
                                                    @else
                                                        <div class="agenda-speaker-fallback text-[#000435] flex items-center justify-center text-2xl font-bold">
                                                            {{ mb_strtoupper(mb_substr($sp->name, 0, 1)) }}
                                                        </div>
                                                    @endif
                                                    <div class="agenda-speaker-role">{{ $sp->agendaRoleLabel() }}</div>
                                                </div>
                                                <div class="agenda-speaker-copy text-left">
                                                    <div class="agenda-speaker-name">
                                                        @if($profileUrl)
                                                            <a href="{{ $profileUrl }}" class="text-[#8b1e1e] underline hover:opacity-90">{{ $sp->name }}</a>
                                                        @else
                                                            {{ $sp->name }}
                                                        @endif
                                                    </div>
                                                    @if($primaryTitle !== '')
                                                        <div class="text-sm font-bold text-[#111] mb-2">{{ $primaryTitle }}</div>
                                                    @endif
                                                    @if($affiliations !== [])
                                                        <ul class="text-left text-sm text-[#222] list-disc pl-5 mb-2 space-y-1">
                                                            @foreach($affiliations as $line)
                                                                <li>{{ $line }}</li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                    <div class="flex items-center gap-3 mt-1">
                                                        @if($sp->linkedin_url)
                                                            <a href="{{ $sp->linkedin_url }}" target="_blank" rel="noopener" title="LinkedIn" aria-label="LinkedIn" class="inline-flex no-underline">
                                                                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="#0A66C2" d="M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.63-1.85 3.36-1.85 3.6 0 4.27 2.37 4.27 5.45v6.29zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.79 0 0 .77 0 1.72v20.56C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.72V1.72C24 .77 23.2 0 22.22 0z"/></svg>
                                                            </a>
                                                        @endif
                                                        @if($profileUrl)
                                                            <a href="{{ $profileUrl }}" title="Public profile" aria-label="Public profile" class="inline-flex no-underline">
                                                                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="#000435" d="M12 12a4.5 4.5 0 1 0-4.5-4.5A4.5 4.5 0 0 0 12 12zm0 2.25c-3.6 0-6.75 1.8-6.75 4.05V20h13.5v-1.7c0-2.25-3.15-4.05-6.75-4.05z"/></svg>
                                                            </a>
                                                        @endif
                                                        @if($sp->instagram_url)
                                                            <a href="{{ $sp->instagram_url }}" target="_blank" rel="noopener" title="Instagram" aria-label="Instagram" class="inline-flex no-underline">
                                                                <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="#E1306C" d="M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4zm10 1.8H7A2.2 2.2 0 0 0 4.8 7v10A2.2 2.2 0 0 0 7 19.2h10a2.2 2.2 0 0 0 2.2-2.2V7A2.2 2.2 0 0 0 17 4.8zM12 8.2A3.8 3.8 0 1 1 8.2 12 3.8 3.8 0 0 1 12 8.2zm0 1.6A2.2 2.2 0 1 0 14.2 12 2.2 2.2 0 0 0 12 9.8zm4.55-2.95a.95.95 0 1 1-.95.95.95.95 0 0 1 .95-.95z"/></svg>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </article>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-gray-500">Agenda will be published soon. Link speakers to agenda sessions in the admin event editor.</p>
            @endforelse
        </section>
    @endif

    @if($row->isPhysical())
        <section class="mb-12" id="venue">
            <h2 class="{{ $sectionHeading }}">{{ $sectionNumbers['venue'] }}. Venue</h2>
            @if($row->venueDisplayLabel() !== '')
                <p class="text-gray-800 text-lg mb-4"><strong>{{ $row->venueDisplayLabel() }}</strong></p>
            @else
                <p class="text-gray-500 mb-4">Venue details will be published soon.</p>
            @endif
            @if($row->venueMapEmbedSrc())
                <div class="border border-gray-200 bg-white overflow-hidden">
                    <iframe
                        title="Venue map"
                        src="{{ $row->venueMapEmbedSrc() }}"
                        width="100%"
                        height="360"
                        style="border:0;display:block;"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen>
                    </iframe>
                </div>
            @endif
        </section>
    @endif

    @if($showRegisterTab)
        <section class="mb-12{{ $specialTickets !== [] ? ' has-special-tickets' : '' }}" id="register">
            @if(session('success'))
                <div class="mb-4 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>
            @endif
            <h2 class="{{ $sectionHeading }} mb-3">{{ $sectionNumbers['register'] }}. Register</h2>
            <div class="event-register-grid">
                <div class="event-register-panel">
                    <p class="event-register-kicker">Join this event</p>
                    @include('events.public._attend-fee', ['feeEvent' => $row, 'feeEachLine' => true, 'feeLabel' => 'Member Joining Fee'])
                    <h3>Registrations are open for:</h3>
                    @unless($open)
                        <p class="text-gray-600 mb-4">Registration is closed for this event.</p>
                    @endunless
                    <div class="event-register-actions">
                        @foreach($applyOptions as $key => $label)
                            @php
                                $alreadyRegistered = in_array($key, $myRegisteredApplyTypes, true);
                                $publicLabel = method_exists($row, 'publicApplyLabel') ? $row->publicApplyLabel($key) : $label;
                            @endphp
                            @if($alreadyRegistered)
                                <span class="border border-gray-300 text-gray-400" style="cursor:not-allowed;background:#f3f4f6;">{{ $publicLabel }}</span>
                            @elseif($open)
                                @php
                                    $needsUpgrade = auth()->check()
                                        && in_array($key, ['attend', 'speak', 'award'], true)
                                        && method_exists($row, 'membershipMayApply')
                                        && ! $row->membershipMayApply($key, auth()->user());
                                @endphp
                                @if($needsUpgrade)
                                    <button type="button" data-upgrade-register="{{ $key }}" class="bg-[#000435] text-white" style="border:0;cursor:pointer;">{{ $publicLabel }}</button>
                                @else
                                    <a href="{{ route('events.apply', [$row->slug, $key]) }}"
                                       target="_blank" rel="noopener"
                                       class="bg-[#000435] text-white no-underline">{{ $publicLabel }}</a>
                                @endif
                            @else
                                <span class="border border-gray-300 text-gray-400">{{ $publicLabel }}</span>
                            @endif
                        @endforeach
                    </div>
                </div>
                @if($specialTickets !== [])
                    <aside class="event-special-tickets-panel">
                        <p class="event-register-kicker">Special seats</p>
                        <p class="event-special-seats-note">If your membership does not include the privilege, you can still enjoy a premium experience by purchasing a seat.</p>
                        <h3>Buy a ticket</h3>
                        @foreach($specialTickets as $specialTicket)
                            <div class="event-special-ticket-card">
                                <div class="event-special-ticket-meta">
                                    @if(!empty($specialTicket['badge']))
                                        <img src="{{ $specialTicket['badge'] }}" alt="{{ $specialTicket['name'] }}">
                                    @endif
                                    <div>
                                        <span class="event-special-ticket-name">{{ $specialTicket['name'] }}</span>
                                        <span class="event-special-ticket-fee">{{ $specialTicket['fee'] }}</span>
                                    </div>
                                </div>
                                @if(in_array((int) $specialTicket['id'], $mySpecialTicketIds, true))
                                    <span class="event-special-ticket-status">Already registered</span>
                                @elseif($open)
                                    <a href="{{ route('events.apply', [$row->slug, 'special']) }}?ticket={{ $specialTicket['id'] }}"
                                       target="_blank" rel="noopener"
                                       class="event-special-ticket-buy">Buy</a>
                                @else
                                    <span class="event-special-ticket-status">Closed</span>
                                @endif
                            </div>
                        @endforeach
                    </aside>
                @endif
            </div>
        </section>
    @endif

    @if($showLivestreamTab)
        <section class="mb-12" id="livestream-gallery">
            <h2 class="{{ $sectionHeading }} mb-6" style="text-align:center;">{{ $sectionNumbers['livestream'] }}. Livestream Gallery</h2>
            @php
                $mainStream = $livestreams->first();
                $sideStreams = $livestreams->slice(1)->values();
            @endphp
            <div class="event-livestream-layout {{ $sideStreams->isEmpty() ? 'is-single' : '' }}">
                @if($mainStream)
                    <div class="event-livestream-main">
                        @include('events.public._livestream-card', ['stream' => $mainStream])
                    </div>
                @endif
                @if($sideStreams->isNotEmpty())
                    <div class="event-livestream-side">
                        @foreach($sideStreams as $stream)
                            @include('events.public._livestream-card', ['stream' => $stream])
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
        <script>
            (function () {
                document.querySelectorAll('[data-yt-play]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var card = btn.closest('[data-livestream-card]');
                        if (!card) return;
                        var wrap = card.querySelector('[data-yt-frame-wrap]');
                        var embed = btn.getAttribute('data-embed');
                        if (!wrap || !embed) return;
                        btn.style.display = 'none';
                        wrap.classList.remove('hidden');
                        wrap.style.display = 'block';
                        var iframe = document.createElement('iframe');
                        iframe.src = embed;
                        iframe.title = 'Livestream video';
                        iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share');
                        iframe.setAttribute('allowfullscreen', 'allowfullscreen');
                        iframe.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;border:0;display:block;';
                        wrap.innerHTML = '';
                        wrap.appendChild(iframe);
                    });
                });

                function syncLivestreamLayout() {
                    var layout = document.querySelector('.event-livestream-layout');
                    if (!layout) return;
                    var main = layout.querySelector('.event-livestream-main');
                    var side = layout.querySelector('.event-livestream-side');
                    if (!main || !side) return;
                    var stages = Array.prototype.slice.call(side.querySelectorAll('.event-livestream-stage'));
                    stages.forEach(function (stage) {
                        stage.style.height = '';
                        stage.style.width = '';
                        var frame = stage.querySelector('.event-livestream-frame');
                        var meta = stage.querySelector('.event-livestream-meta');
                        if (meta) meta.style.width = '';
                        if (!frame) return;
                        frame.style.width = '';
                        frame.style.height = '';
                        frame.style.paddingTop = '';
                        frame.style.margin = '';
                    });
                    side.style.height = '';
                    layout.style.gridTemplateColumns = '';
                    if (window.innerWidth < 900 || !stages.length) return;

                    var layoutGap = 24;
                    var sideGap = 16;
                    var count = stages.length;
                    var layoutW = layout.getBoundingClientRect().width;
                    var rightW = Math.round((layoutW - layoutGap) * (count === 1 ? 0.5 : 0.34));

                    function placeSideFrames(columnW) {
                        var leftW = Math.max(280, layoutW - layoutGap - columnW);
                        layout.style.gridTemplateColumns = leftW + 'px ' + columnW + 'px';
                        stages.forEach(function (stage) {
                            stage.style.width = '100%';
                            var frame = stage.querySelector('.event-livestream-frame');
                            var meta = stage.querySelector('.event-livestream-meta');
                            if (!frame) return;
                            frame.style.width = columnW + 'px';
                            frame.style.height = Math.round(columnW * 9 / 16) + 'px';
                            frame.style.paddingTop = '0';
                            frame.style.margin = '0';
                            if (meta) meta.style.width = '100%';
                        });
                    }

                    for (var pass = 0; pass < 6; pass++) {
                        placeSideFrames(rightW);
                        var measuredMainH = main.getBoundingClientRect().height;
                        var slotH = (measuredMainH - sideGap * (count - 1)) / count;
                        var nextW = Infinity;
                        stages.forEach(function (stage) {
                            var meta = stage.querySelector('.event-livestream-meta');
                            var metaH = meta ? meta.getBoundingClientRect().height : 0;
                            var fitted = Math.max(180, (slotH - metaH) * 16 / 9);
                            if (fitted < nextW) nextW = fitted;
                        });
                        var maxRight = (layoutW - layoutGap) * (count === 1 ? 0.5 : 0.46);
                        if (nextW > maxRight) nextW = maxRight;
                        if (Math.abs(nextW - rightW) < 1.5) {
                            rightW = nextW;
                            break;
                        }
                        rightW = nextW;
                    }

                    placeSideFrames(rightW);
                    var mainH = main.getBoundingClientRect().height;
                    side.style.height = mainH + 'px';
                    var cardH = (mainH - sideGap * (count - 1)) / count;
                    stages.forEach(function (stage) {
                        stage.style.height = cardH + 'px';
                        var meta = stage.querySelector('.event-livestream-meta');
                        var frame = stage.querySelector('.event-livestream-frame');
                        if (!frame) return;
                        var metaH = meta ? meta.getBoundingClientRect().height : 0;
                        var frameH = Math.max(72, cardH - metaH);
                        var frameW = frameH * 16 / 9;
                        if (frameW > rightW) {
                            frameW = rightW;
                            frameH = frameW * 9 / 16;
                        }
                        frame.style.width = frameW + 'px';
                        frame.style.height = frameH + 'px';
                        frame.style.paddingTop = '0';
                        frame.style.margin = '0 auto';
                        if (meta) meta.style.width = frameW + 'px';
                    });
                }
                window.addEventListener('resize', syncLivestreamLayout);
                window.addEventListener('load', syncLivestreamLayout);
                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(syncLivestreamLayout);
                }
                document.querySelectorAll('.event-livestream-side img').forEach(function (img) {
                    if (img.complete) return;
                    img.addEventListener('load', syncLivestreamLayout);
                });
                syncLivestreamLayout();
            })();
        </script>
    @endif

    @if($row->show_gallery)
        @include('events.public._gallery')
    @endif

    @if($showSponsorsTab)
        <section class="mb-12" id="sponsors">
            <h2 class="{{ $sectionHeading }}">{{ $sectionNumbers['sponsors'] }}. Sponsors</h2>
            @include('events.public._company-grid', ['companies' => $sponsorCompanies, 'gridClass' => 'mb-8'])
            @if($paidSponsorNames->isNotEmpty())
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 mb-8">
                    @foreach($paidSponsorNames as $companyName)
                        <div class="event-company-box flex flex-col items-center text-center" style="border:1px solid #e0c98a;border-radius:16px;padding:18px 16px;background:#fff;box-sizing:border-box;">
                            <span class="text-[#000435] font-medium text-sm">{{ $companyName }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
            @if($showSponsorPackages)
                <h3 class="text-2xl font-bold text-crimson mb-4 {{ $sponsorCompanies->isNotEmpty() ? 'mt-2' : '' }}">Sponsorship packages</h3>
                <div class="event-package-grid">
                    @foreach($sponsorPackages as $pkg)
                        <article class="event-package-box">
                            <h3>{{ $pkg->name }}</h3>
                            <p class="event-package-fee">{{ $pkg->feeLabel() }}</p>
                            @if($pkg->features)
                                @include('events.public._package-features', ['features' => $pkg->features])
                            @endif
                            @if(in_array('sponsor', $myRegisteredApplyTypes, true))
                                <div class="event-package-action"><span>Already registered</span></div>
                            @elseif($open && !empty($applyOptions['sponsor']))
                                <div class="event-package-action"><a href="{{ route('events.apply', [$row->slug, 'sponsor']) }}" target="_blank" rel="noopener">Apply as sponsor</a></div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if($showExhibitorsTab)
        <section class="mb-12" id="exhibitors">
            <h2 class="{{ $sectionHeading }}">{{ $sectionNumbers['exhibitors'] }}. Exhibitors</h2>
            @include('events.public._company-grid', ['companies' => $exhibitorCompanies, 'gridClass' => 'mb-8'])
            @if($paidExhibitorNames->isNotEmpty())
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 mb-8">
                    @foreach($paidExhibitorNames as $companyName)
                        <div class="event-company-box flex flex-col items-center text-center" style="border:1px solid #e0c98a;border-radius:16px;padding:18px 16px;background:#fff;box-sizing:border-box;">
                            <span class="text-[#000435] font-medium text-sm">{{ $companyName }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
            @if($showExhibitorPackages)
                <h3 class="text-2xl font-bold text-crimson mb-4 {{ $exhibitorCompanies->isNotEmpty() ? 'mt-2' : '' }}">Exhibitor packages</h3>
                <div class="event-package-grid">
                    @foreach($exhibitorPackages as $pkg)
                        <article class="event-package-box">
                            <h3>{{ $pkg->name }}</h3>
                            <p class="event-package-fee">{{ $pkg->feeLabel() }}</p>
                            @if($pkg->features)
                                @include('events.public._package-features', ['features' => $pkg->features])
                            @endif
                            @if(in_array('exhibit', $myRegisteredApplyTypes, true))
                                <div class="event-package-action"><span>Already registered</span></div>
                            @elseif($open && !empty($applyOptions['exhibit']))
                                <div class="event-package-action"><a href="{{ route('events.apply', [$row->slug, 'exhibit']) }}" target="_blank" rel="noopener">Apply as exhibitor</a></div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if($showEventBy)
        <section class="mb-12" id="event-by">
            @foreach($eventByGroups as $sectionLabel => $partners)
                <div class="{{ $loop->first ? '' : 'mt-8' }} mb-6">
                    <h2 class="{{ $sectionHeading }}">{{ $loop->first ? $sectionNumbers['eventBy'] . '. ' : '' }}{{ $sectionLabel }}</h2>
                    @include('events.public._company-grid', ['companies' => $partners])
                </div>
            @endforeach
        </section>
    @endif

    <section class="mb-12" id="contact">
        <h2 class="{{ $sectionHeading }}">{{ $sectionNumbers['contact'] }}. Contact</h2>
        @if($row->hasContactSection())
            @php $contactPeople = $row->contactPeople(); @endphp
            @if($contactPeople !== [])
                @include('events.public._contact-cards', ['contactPeople' => $contactPeople])
            @else
                <div class="border border-gray-200 bg-white p-5 space-y-3">
                    @if($row->contactName() !== '')
                        <p class="text-gray-800 text-lg mb-0"><strong>{{ $row->contactName() }}</strong></p>
                    @endif
                    @if($row->contactEmail() !== '')
                        <p class="mb-0">
                            <strong class="text-gray-700">Email:</strong>
                            <a href="mailto:{{ $row->contactEmail() }}" class="text-crimson underline">{{ $row->contactEmail() }}</a>
                        </p>
                    @endif
                    @if($row->contactPhone() !== '')
                        <p class="mb-0">
                            <strong class="text-gray-700">Phone:</strong>
                            <a href="tel:{{ preg_replace('/\s+/', '', $row->contactPhone()) }}" class="text-crimson underline">{{ $row->contactPhone() }}</a>
                        </p>
                    @endif
                    @if($row->contactWhatsappHref())
                        <p class="mb-0">
                            <strong class="text-gray-700">WhatsApp:</strong>
                            <a href="{{ $row->contactWhatsappHref() }}" target="_blank" rel="noopener noreferrer" class="text-crimson underline">{{ $row->contactWhatsapp() }}</a>
                        </p>
                    @endif
                </div>
            @endif
            @if($row->contactNotes() !== '')
                <p class="text-gray-600 whitespace-pre-line mb-0 mt-3">{{ $row->contactNotes() }}</p>
            @endif
        @else
            <p class="text-gray-500">Contact details will be published soon.</p>
        @endif
    </section>

    <section class="mb-12" id="reviews">
        <h2 class="{{ $sectionHeading }}">{{ $sectionNumbers['reviews'] }}. Reviews</h2>
        @if(session('status'))
            <div class="mb-4 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('status') }}</div>
        @endif
        @if($errors->has('review'))
            <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">{{ $errors->first('review') }}</div>
        @endif

        @php
            $editingReview = request()->boolean('edit_review') || $errors->has('stars') || $errors->has('comment') || old('comment') !== null;
            $reviewWhen = function ($review) use ($row) {
                $when = $review->updated_at ?: $review->created_at;
                if (! $when) {
                    return '—';
                }
                $tz = $row->timezone ?: config('app.timezone');
                return $when->timezone($tz)->format('d M Y, H:i') . ($row->timezone ? ' ' . $row->timezone : '');
            };
        @endphp

        @if(($canReview ?? false) && $myReview && ! $editingReview)
            @php
                $myReviewDisplay = $myReview;
                if ($myReview->hasPendingEdit()) {
                    $myReviewDisplay = clone $myReview;
                    $myReviewDisplay->stars = $myReview->submittedStars();
                    $myReviewDisplay->comment = $myReview->submittedComment();
                }
            @endphp
            <div class="border border-gray-200 bg-white p-5 mb-6">
                <p class="text-sm text-gray-700 mb-3">Your review has been submitted.</p>
                @if($myReview->isAwaitingApproval())
                    <p class="text-sm text-amber-800 bg-amber-50 border border-amber-200 p-2 mb-3">Your review is waiting for admin approval.</p>
                @endif
                @include('events.public._review-card', ['review' => $myReviewDisplay, 'eventRow' => $row, 'reviewWhen' => $reviewWhen])
                <a href="{{ route('events.show', $row->slug) }}?edit_review=1#reviews" class="inline-block bg-crimson text-white px-4 py-2 no-underline">Edit review</a>
            </div>
        @elseif(($canReview ?? false))
            <form method="POST" action="{{ route('events.reviews.store', $row->slug) }}" class="border border-gray-200 bg-white p-5 mb-6">
                @csrf
                <h3 class="text-lg font-semibold text-[#000435] mb-3">{{ $myReview ? 'Edit your review' : 'Leave a review' }}</h3>
                <fieldset class="mb-3" style="border:0;padding:0;margin:0 0 12px;">
                    <legend class="block text-sm mb-1">Star rating *</legend>
                    <div class="event-star-rating" role="radiogroup" aria-label="Star rating">
                        @for($i = 5; $i >= 1; $i--)
                            <input type="radio" id="event-star-{{ $i }}" name="stars" value="{{ $i }}" required @checked((int) old('stars', $editingReview ? optional($myReview)->submittedStars() : 0) === $i)>
                            <label for="event-star-{{ $i }}" title="{{ $i }} star{{ $i === 1 ? '' : 's' }}">★</label>
                        @endfor
                    </div>
                </fieldset>
                <label class="block text-sm mb-1" for="event-review-comment">Review comment *</label>
                <textarea id="event-review-comment" name="comment" rows="3" class="w-full border p-2 mb-3" maxlength="2000" required placeholder="Share your experience…">{{ old('comment', $editingReview ? optional($myReview)->submittedComment() : '') }}</textarea>
                <p class="text-xs text-gray-500 mb-3">Star rating and comment are required. Reviews appear publicly after admin approval.</p>
                <button class="bg-crimson text-white px-4 py-2 border-0 cursor-pointer">{{ $myReview ? 'Resubmit for approval' : 'Submit review' }}</button>
            </form>
        @elseif(!auth()->check())
            <p class="text-gray-600 mb-4"><a href="{{ path_login_url('events') }}" class="text-crimson underline">Sign in</a> to leave a star rating and review comment.</p>
        @endif

        @php
            $publishedReviews = collect($row->publishedReviews ?? []);
            if (($canReview ?? false) && $myReview) {
                $publishedReviews = $publishedReviews->reject(fn ($review) => (int) $review->user_id === (int) $myReview->user_id)->values();
            }
        @endphp
        @forelse($publishedReviews as $review)
            @include('events.public._review-card', ['review' => $review, 'eventRow' => $row, 'reviewWhen' => $reviewWhen])
        @empty
            @if(!(($canReview ?? false) && $myReview && $myReview->is_published))
                <p class="text-gray-500">No published reviews yet.</p>
            @endif
        @endforelse
    </section>

    @if($showUpcomingEvents)
    <section class="mb-12" id="upcoming-events">
        <h2 class="{{ $sectionHeading }}">Upcoming Events</h2>
        <div class="event-carousel event-carousel--events" data-event-carousel data-visible="5">
            <button type="button" class="event-carousel-btn event-carousel-prev" data-carousel-prev aria-label="Previous upcoming events">‹</button>
            <div class="event-carousel-viewport">
                <div class="event-carousel-track" data-carousel-track>
                    @foreach($upcomingEvents as $event)
                        <div class="event-carousel-slide">
                            @include('events.public._event-card', ['event' => $event])
                        </div>
                    @endforeach
                </div>
            </div>
            <button type="button" class="event-carousel-btn event-carousel-next" data-carousel-next aria-label="Next upcoming events">›</button>
        </div>
    </section>
    @endif

    @if($showPastEvents)
    <section class="mb-12" id="related-events">
        <h2 class="{{ $sectionHeading }}">Past Events</h2>
        <div class="event-carousel event-carousel--events" data-event-carousel data-visible="5">
            <button type="button" class="event-carousel-btn event-carousel-prev" data-carousel-prev aria-label="Previous past events">‹</button>
            <div class="event-carousel-viewport">
                <div class="event-carousel-track" data-carousel-track>
                    @foreach($relatedEvents as $event)
                        <div class="event-carousel-slide">
                            @include('events.public._event-card', ['event' => $event])
                        </div>
                    @endforeach
                </div>
            </div>
            <button type="button" class="event-carousel-btn event-carousel-next" data-carousel-next aria-label="Next past events">›</button>
        </div>
    </section>
    @endif

    <p class="text-sm"><a href="{{ route('events.index') }}" class="text-[#1c5fb8] underline">← All events</a></p>
</div>

@include('events.public._upgrade-register-popup', ['eventRow' => $row])

<script>
    (function () {
        function visibleCount(root) {
            var max = parseInt(root.getAttribute('data-visible') || '3', 10) || 3;
            if (window.innerWidth < 768) return 1;
            if (window.innerWidth < 1024) return Math.min(2, max);
            if (max >= 5 && window.innerWidth < 1280) return Math.min(3, max);
            return max;
        }

        function setupCarousel(root) {
            var track = root.querySelector('[data-carousel-track]');
            var prev = root.querySelector('[data-carousel-prev]');
            var next = root.querySelector('[data-carousel-next]');
            if (!track || !prev || !next) return;

            var index = 0;

            function slideStep() {
                var slide = track.querySelector('.event-carousel-slide');
                if (!slide) return 0;
                var gap = 20;
                return slide.getBoundingClientRect().width + gap;
            }

            function maxIndex() {
                return Math.max(0, track.querySelectorAll('.event-carousel-slide').length - visibleCount(root));
            }

            function render() {
                var max = maxIndex();
                if (index > max) index = max;
                if (index < 0) index = 0;
                track.style.transform = 'translateX(' + (-index * slideStep()) + 'px)';
                prev.disabled = index <= 0;
                next.disabled = index >= max;
            }

            prev.addEventListener('click', function () {
                index -= 1;
                render();
            });
            next.addEventListener('click', function () {
                index += 1;
                render();
            });
            window.addEventListener('resize', render);
            render();
        }

        document.querySelectorAll('[data-event-carousel]').forEach(setupCarousel);
    })();
</script>

@endsection
