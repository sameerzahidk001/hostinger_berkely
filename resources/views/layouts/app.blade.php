@php
    $docLang = $seoDocLang ?? seo_document_language();
    $htmlLang = $docLang['lang'];
    $htmlDir = $docLang['dir'];
    $hreflangLinks = $seoHreflangLinks ?? seo_hreflang_alternates();
@endphp
<!doctype html>
<html lang="{{ $htmlLang }}"@if($htmlDir) dir="{{ $htmlDir }}"@endif>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="format-detection" content="telephone=no">
    <link rel="icon" type="image/png" href="{{ asset('images/' . $settings->favicon ?? 'default.jpeg') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {!! SEOTools::generate() !!}
    @if(!empty($seoJsonLdGraphs) && is_array($seoJsonLdGraphs))
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => array_values($seoJsonLdGraphs)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
    @foreach($hreflangLinks as $hreflang => $href)
        <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}">
    @endforeach

    <link rel="preload" href="{{ asset('frontend/fonts/Trade_Gothic/Trade-Gothic.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('frontend/output.css') }}?v=20261205j">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css"></noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @font-face {
            font-family: "canela";
            src: url("{{ asset('frontend/fonts/CanelaDeckFamily/CanelaDeck-Regular-Trial.otf') }}") format("opentype");
            font-display: swap;
        }
        @font-face {
            font-family: "Canela";
            src: url("{{ asset('frontend/fonts/CanelaDeckFamily/CanelaDeck-Regular-Trial.otf') }}") format("opentype");
            font-display: swap;
        }
        @font-face {
            font-family: "trade-ghothic";
            src: url("{{ asset('frontend/fonts/Trade_Gothic/Trade-Gothic.woff2') }}") format("woff2"),
                 url("{{ asset('frontend/fonts/Trade_Gothic/Trade-Gothic-Regular.otf') }}") format("opentype");
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: "trade-ghothic";
            src: url("{{ asset('frontend/fonts/Trade_Gothic/Trade-Gothic-Bold.woff2') }}") format("woff2"),
                 url("{{ asset('frontend/fonts/Trade_Gothic/Trade-Gothic-Bold.otf') }}") format("opentype");
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: "trade-ghtic";
            src: url("{{ asset('frontend/fonts/Trade_Gothic/Trade-Gothic.woff2') }}") format("woff2"),
                 url("{{ asset('frontend/fonts/Trade_Gothic/Trade-Gothic-Regular.otf') }}") format("opentype");
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: "trade-ghtic";
            src: url("{{ asset('frontend/fonts/Trade_Gothic/Trade-Gothic-Bold.woff2') }}") format("woff2"),
                 url("{{ asset('frontend/fonts/Trade_Gothic/Trade-Gothic-Bold.otf') }}") format("opentype");
            font-weight: 700;
            font-style: normal;
            font-display: swap;
        }
        .font-canela {
            font-family: canela, "Segoe UI", Tahoma, "Noto Naskh Arabic", "Arial Unicode MS", sans-serif !important;
        }
        .font-ghothic {
            font-family: trade-ghothic, "Segoe UI", Tahoma, "Noto Naskh Arabic", sans-serif !important;
        }
        .arabic-copy {
            direction: rtl;
            unicode-bidi: isolate;
            text-align: right;
        }
        html[lang="ar"] .editor,
        html[lang="ar"] .section-heading,
        html[lang="ar"] .section-subheading {
            direction: rtl;
            unicode-bidi: isolate;
        }
        .header-quick-icon {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: #000435;
            line-height: 1;
            min-width: 44px;
        }
        .header-quick-icon-box {
            position: relative;
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: linear-gradient(180deg, #3b82f6 0%, #1d4ed8 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 15px;
            box-shadow: 0 1px 2px rgba(0,0,0,.18);
            overflow: hidden;
        }
        .header-quick-icon-box.has-photo {
            background: #e5e7eb;
        }
        .header-quick-icon-photo {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .header-quick-icon-label {
            font-size: 9px;
            font-weight: 600;
            margin-top: 3px;
            white-space: nowrap;
            color: #000435;
        }
        .header-quick-icon.is-signed-in .header-quick-icon-label {
            max-width: 92px;
            overflow: hidden;
            text-overflow: ellipsis;
            font-size: 11px;
        }
        .header-quick-icon-badge {
            position: absolute;
            top: -5px;
            right: -6px;
            min-width: 16px;
            height: 16px;
            padding: 0 4px;
            border-radius: 999px;
            background: #f8961f;
            color: #111;
            font-size: 9px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .header-quick-icons {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        #navbar {
            min-height: 64px;
            height: auto;
            padding-top: 6px;
            padding-bottom: 6px;
            padding-left: 1.5rem !important;
            padding-right: 1.5rem !important;
            align-items: center;
            overflow: visible;
        }
        @media (min-width: 1200px) {
            #navbar {
                padding-left: 72px !important;
                padding-right: 72px !important;
            }
        }
        #navbar > a {
            display: flex;
            align-items: center;
            max-height: none;
            overflow: visible;
            padding-top: 0;
            padding-bottom: 0;
        }
        #navbar > ul.site-header-menu {
            align-items: center;
            gap: 0;
        }
        #navbar > ul.site-header-menu > li.site-header-menu-item {
            display: flex;
            align-items: center;
        }
        #navbar > ul.site-header-menu > li.site-header-menu-item + li.site-header-menu-item::before {
            content: "|";
            color: #c9a227;
            font-weight: 600;
            padding: 0 10px;
            line-height: 1;
        }
        #navbar > ul.site-header-menu > li.site-header-menu-item {
            flex-shrink: 0;
        }
        #navbar > ul.site-header-menu > li.site-header-actions {
            margin-left: 18px;
            padding-left: 4px;
            flex-shrink: 0;
        }
        #navbar > a img,
        #navbar .header-brand-logo {
            /* Keep crest + wordmark fully inside the shorter bar */
            max-height: 42px !important;
            max-width: 200px !important;
            width: auto !important;
            height: auto !important;
            aspect-ratio: auto !important;
            min-height: 0 !important;
            object-fit: contain;
            object-position: left center;
        }
        @media (min-width: 768px) {
            #navbar > a img,
            #navbar .header-brand-logo {
                max-height: 46px !important;
                max-width: 220px !important;
            }
        }
        /* Fixed navbar overlays content — CMS banners only (course heroes use their own spacer) */
        .cms-banner-section {
            margin-top: 64px !important;
        }
        @media (min-width: 768px) {
            .cms-banner-section {
                margin-top: 64px !important;
            }
        }
        .cms-banner-copy-col {
            box-sizing: border-box;
            padding: 30px 24px;
        }
        @media (min-width: 768px) {
            .cms-banner-copy-col {
                padding-right: 48px;
            }
        }
        @media (min-width: 1200px) {
            .cms-banner-copy-col {
                padding-left: 72px;
            }
        }
        /* Image banners keep the tall split layout. Text-only banners follow the copy. */
        @media (min-width: 768px) {
            .cms-banner-section.cms-banner-has-image,
            .cms-banner-section:has(.cms-banner-media-col) {
                min-height: 491px;
            }
            .cms-banner-section.cms-banner-text-only,
            .cms-banner-section:not(:has(.cms-banner-media-col)) {
                min-height: 0;
            }
            .cms-banner-media-col {
                align-self: stretch;
                min-height: 491px;
            }
            .cms-banner-media-col img {
                position: absolute !important;
                inset: 0 !important;
                width: 100% !important;
                height: 100% !important;
                object-fit: cover !important;
                object-position: center !important;
            }
            .course-banner-media-col {
                align-self: stretch;
                min-height: 100%;
            }
            .course-banner-media-col img {
                position: absolute !important;
                inset: 0 !important;
                width: 100% !important;
                height: 100% !important;
                object-fit: cover !important;
                object-position: center !important;
            }
        }
        /* Keep the logo clear of the menu; full links only when the bar is wide enough */
        #navbar {
            gap: 12px;
        }
        #navbar > a {
            margin-right: 8px;
        }
        @media (max-width: 1199px) {
            #navbar > ul {
                display: none !important;
            }
            #menuButton {
                display: flex !important;
            }
        }
        @media (min-width: 1200px) {
            #navbar > ul {
                display: flex !important;
                margin-inline-start: auto;
            }
        }
        /* Mobile banners: full-width image, natural height (no object-cover crop) */
        @media (max-width: 767px) {
            .cms-banner-media-col,
            .course-banner-media-col {
                height: auto !important;
                min-height: 0 !important;
            }
            .cms-banner-media-col img,
            .course-banner-media-col img {
                position: static !important;
                width: 100% !important;
                height: auto !important;
                object-fit: contain !important;
            }
        }
        /* Stacked CMS content sections: stop double padding (was ~74px+74px+heading margin) */
        section.page-section {
            padding-top: 1rem !important;
            padding-bottom: 1rem !important;
        }
        section.page-section + section.page-section {
            padding-top: 0.35rem !important;
        }
        .cms-banner-section + section.page-section {
            padding-top: 1.25rem !important;
        }
        section.page-section .cms-html > :first-child {
            margin-top: 0 !important;
        }
        section.page-section .cms-html > :last-child {
            margin-bottom: 0 !important;
        }
        @media (min-width: 768px) {
            section.page-section {
                padding-top: 1.35rem !important;
                padding-bottom: 1.35rem !important;
            }
            section.page-section + section.page-section {
                padding-top: 0.5rem !important;
            }
            .cms-banner-section + section.page-section {
                padding-top: 1.75rem !important;
            }
        }
        /* Course Success Stories only: image 30% / text 70% */
        @media (min-width: 640px) {
            #nine.success-stories-section .success-stories-media {
                width: 30% !important;
                max-width: 30%;
                flex: 0 0 30%;
            }
            #nine.success-stories-section .success-stories-copy {
                width: 70% !important;
                max-width: 70%;
                flex: 0 0 70%;
            }
        }
        /* Beat Vite hashed CSS: .card-hidden {opacity:0} was winning over .show and hiding navy section titles */
        .card-hidden.show {
            opacity: 1 !important;
            filter: none !important;
            transform: none !important;
        }
        @media (prefers-reduced-motion: reduce) {
            .card-hidden {
                opacity: 1 !important;
                filter: none !important;
                transform: none !important;
            }
        }
        .site-content-offset {
            padding-top: 64px;
        }
        @media (min-width: 768px) {
            .site-content-offset {
                padding-top: 64px;
            }
        }
        .footer-copyright {
            display: block;
            width: 100%;
            text-align: left;
            font-weight: 700;
            font-size: 16px;
            line-height: 1.5;
        }
        .footer-copyright .ukprn-lock {
            white-space: nowrap;
        }
        @media (min-width: 768px) {
            .footer-copyright { text-align: center; }
        }
        /* CKEditor stores tables as figure.table. Tailwind .table sets display:table, so the figure grows to the table width and the page scrolls sideways on phones. */
        figure.table {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            overflow-x: auto !important;
        }
        figure.table .table-responsive {
            display: block;
            width: 100%;
            max-width: 100%;
            overflow-x: auto;
        }
        .header-quick-icons-desktop { display: none; }
        .header-quick-icons-mobile { display: flex; }
        @media (min-width: 980px) {
            .header-quick-icons-desktop { display: flex; }
            .header-quick-icons-mobile { display: none !important; }
        }
    </style>
    <script src="{{ asset('frontend/analytics.js') }}?v=20261126a" defer></script>
    <style>
        .accordion button {
            color: black;
            line-height: normal;
        }

        .accordion button::after {
            color: black;
            font-weight: 900;
            font-size: 16px;
        }

        .accordion [aria-expanded="true"]::after {
            color: black;
            font-weight: 900;
            font-size: 16px;
        }
    </style>
    @stack('style')


</head>
@php
    $settings = DB::table('site_settings')->first();
    $headerBrand = function_exists('site_header_branding')
        ? site_header_branding($settings)
        : [
            'logo_url' => asset('images/' . (($settings->header_logo ?? 'logo') == 'logo' ? ($settings->logo ?? '') : ($settings->white_logo ?? ''))),
            'menu_group' => (string) ($settings->header_menu ?? ''),
            'home_url' => url('/'),
            'branding' => null,
        ];
    $headerLogoUrl = $headerBrand['logo_url'] ?: asset('images/' . (($settings->header_logo ?? 'logo') == 'logo' ? ($settings->logo ?? '') : ($settings->white_logo ?? '')));
    $headerMenuGroup = $headerBrand['menu_group'] ?: (string) ($settings->header_menu ?? '');
    $headerHomeUrl = $headerBrand['home_url'] ?: url('/');
    $isPathSite = ! empty($headerBrand['branding']);
    $headerPathRoot = explode('/', trim(request()->path(), '/'))[0] ?? '';
    $isEventsSite = $isPathSite && $headerPathRoot === 'events';
    // Enquire / contact CTA is school-site only — hide on Journal / Events path sites.
    $showHeaderEnquire = ! $isPathSite && $settings && (string) ($settings->header_button ?? '') === '1';
@endphp

@php
    $pathRootForLayout = explode('/', trim(request()->path(), '/'))[0] ?? '';
    $isJournalPathLayout = $pathRootForLayout === 'journal' || $pathRootForLayout === 'academic-journal';
    $isEventsPathLayout = $pathRootForLayout === 'events';
    $isConsultingPathLayout = $pathRootForLayout === 'consulting';
@endphp
@php
    if (function_exists('public_menus_without_disabled_pages')) {
        $menus = public_menus_without_disabled_pages($menus ?? []);
    }
@endphp
<body class="min-h-screen flex flex-col{{ $isJournalPathLayout ? ' journal-path-layout' : '' }}{{ $isEventsPathLayout ? ' events-path-layout' : '' }}{{ $isConsultingPathLayout ? ' consulting-path-layout' : '' }}">
    @if($isJournalPathLayout)
    <link rel="stylesheet" href="{{ asset('css/journal-path-layout.css') }}?v=7">
    @endif
    @if($isEventsPathLayout)
    <link rel="stylesheet" href="{{ asset('css/events-path-layout.css') }}?v=1">
    @endif
    @if($isConsultingPathLayout)
    <link rel="stylesheet" href="{{ asset('css/consulting-path-layout.css') }}?v=1">
    @endif
    <header>
        {!! strip_waf_captcha_html($settings->header_settings ?? '') !!}

        {{-- <div id="toggleDiv"
            class="mt-[70px] md:mt-[70px] lg:mt-[72px] min-[1200px]:px-[72px] bg-[#000435]  flex items-center z-[999] flex-col justify-center w-full transition-all duration-500 ease-in-out opacity-0 max-h-0 overflow-hidden">
            <div class="min-h-[670px] flex justify-center items-center my-10">
                <div class="flex flex-col gap-8 justify-center items-center">
                    <h1
                        class="bg-black font-bold text-white text-[36px] sm:text-[36px] lg:text-[52px] xl:text-[76px] xl:leading-tight px-4">
                        SEARCH COURSES
                    </h1>
                    <div
                        class="flex p-1 sm:min-w-[470px] md:min-w-[600px] min-h-[70px] lg:min-h-[80px] xl:min-w-[806px] bg-white border-white ">
                        <input type="text" placeholder="Find your dream course..."
                            class="w-full outline-none text-[18px] px-2">
                        <button class="bg-primary_orange p-1 px-3">
                            <img src="{{ asset('frontend/images/svgs/magnifierg.svg') }}"
                                class="w-6 h-6 md:w-10 md:h-10 shrink-0 " alt="">
                        </button>
                    </div>
                </div>
            </div>
        </div> --}}
        <!-- Main Navigation Start -->
        <div id="navbar"
            class="flex fixed bg bg-white z-[999] w-full top-0 justify-between items-center px-4 md:px-8 lg:px-[30px] my-0 py-0 ">
            <a href="{{ $headerHomeUrl }}" class="self-center shrink-0">
                <img src="{{ $headerLogoUrl }}"
                    class="header-brand-logo max-w-[220px] lg:max-w-[240px] self-center object-contain"
                    width="240" height="72" decoding="async" fetchpriority="high"
                    alt="{{ optional($headerBrand['branding'])->name ?: config('app.name') }}"
                    style="aspect-ratio:auto">
            </a>
            <ul class="site-header-menu hidden list-none min-[980px]:flex font-ghothic text-[19px] gap-4">
                @php
                    $filteredMenus = collect($menus)->where('menu_group', $headerMenuGroup)->values();
                    if ($isPathSite) {
                        $filteredMenus = $filteredMenus->reject(function ($menu) {
                            return strcasecmp(trim((string) $menu->name), 'Enquire') === 0
                                || strcasecmp(trim((string) $menu->name), 'Enquirer') === 0;
                        })->values();
                    }
                    if (auth()->check()) {
                        $filteredMenus = $filteredMenus->reject(function ($menu) {
                            $name = strtolower(trim((string) $menu->name));
                            return in_array($name, ['login', 'register', 'sign in', 'sign up', 'log in'], true);
                        })->values();
                    }
                    if ($isEventsSite) {
                        $filteredMenus = $filteredMenus->reject(function ($menu) {
                            return strcasecmp(trim((string) $menu->name), 'Register') === 0;
                        })->values();
                    }
                    $eventsMenuHasVerify = $filteredMenus->contains(function ($menu) {
                        $name = strtolower(trim((string) $menu->name));
                        $link = strtolower((string) $menu->link);
                        return str_contains($name, 'verify') || str_contains($link, 'ecert-verify');
                    });
                @endphp
                @foreach($filteredMenus as $menu)
                    <li class="site-header-menu-item relative group flex items-center justify-center">
                        @php
                            $parentHref = seo_menu_parent_href($menu);
                        @endphp
                        @php
                            $menuPath = trim((string) (parse_url($parentHref, PHP_URL_PATH) ?? ''), '/');
                            $currentMenuPath = trim(request()->path(), '/');
                            $menuIsActive = $menuPath !== '' && ($currentMenuPath === $menuPath || ($menuPath !== 'journal' && str_starts_with($currentMenuPath, $menuPath . '/')));
                        @endphp
                        <a href="{{ $parentHref }}"
                            @if(menu_link_target($menu) === '_blank') target="_blank" rel="noopener" @endif
                            @if($menu->children->count() > 0) aria-haspopup="true" aria-label="{{ $menu->name }} menu" @endif
                            class="active:underline decoration-crimson underline-offset-4{{ $menuIsActive ? ' is-active-menu' : '' }}">{{ $menu->name }}</a>
                        @if ($menu->children->count() > 0)
                            {{-- Classic dropdown panel under the parent item --}}
                            <div
                                class="mega-menu-two absolute left-0 top-full z-[1000] hidden min-w-[280px] w-max max-w-[420px] group-hover:block bg-white shadow-lg border border-gray-100 border-t-2 border-t-primary">
                                <ul class="list-none m-0 p-0 py-2">
                                    @foreach ($menu->children->sortBy(fn ($child) => (int) $child->menu_order) as $child)
                                        <li>
                                            <a href="{{ public_menu_href($child->link) }}"
                                                @if(menu_link_target($child) === '_blank') target="_blank" rel="noopener" @endif
                                                class="flex gap-2 items-start text-black transition-colors duration-150 hover:bg-navy hover:text-white px-4 py-2 whitespace-normal">
                                                <span aria-hidden="true" class="shrink-0 leading-snug">•</span>
                                                <span class="text-[15px] leading-snug font-medium">{{ $child->name }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </li>
                @endforeach
                @if($isEventsSite && ! $eventsMenuHasVerify)
                    <li class="site-header-menu-item relative group flex items-center justify-center">
                        <a href="{{ url('/events/ecert-verify') }}" class="active:underline decoration-crimson underline-offset-4">Verify e-Certificate</a>
                    </li>
                @endif

                <li class="site-header-actions list-none relative flex items-center justify-center gap-3">
                    @if($showHeaderEnquire)
                        <a href="{{ $settings->header_button_url }}"
                            class="border px-4 py-1 w-full border-[{{ $settings->header_button_bg }}] bg-[{{ $settings->header_button_bg }}] transition-all delay-300 duration-300 content-center rounded uppercase"
                            style="color: {{ $settings->header_button_color }}">
                            {{ $settings->header_button_text }}
                        </a>
                    @endif
                    <div class="header-quick-icons header-quick-icons-desktop">
                        @include('layouts.partials.header-quick-icons')
                    </div>
                </li>
            </ul>

            <div class="flex min-[918px]:self-stretch gap-2 sm:gap-4 items-center shrink-0">
                <div class="flex items-center gap-3 sm:gap-4 font-ghothic text-[19px]">

                    @if(optional($settings)->header_search == '1' && !empty($settings->header_search_url))
                        <a href="{{ url($settings->header_search_url) }}"
                            aria-label="Search programmes"
                            class="flex cursor-pointer no-underline justify-center items-center py-2 gap-3 text-lg font-medium">
                            @if(!empty($settings->header_search_image))
                                <img src="{{ asset('images/' . $settings->header_search_image) }}" class="w-6 h-6 md:w-8 md:h-8"
                                    alt="Search Icon">
                            @endif
                        </a>
                    @endif

                    @guest
                        @if($settings && $settings->register == '1' && ! $isEventsSite)
                            <a href="{{ function_exists('path_register_url') ? path_register_url() : route('register') }}"
                                class="hidden min-[980px]:inline-flex items-center py-2 active:underline decoration-crimson underline-offset-4">
                                {{ $settings->register_text ?? 'Register' }}
                            </a>
                        @endif
                    @endguest

                </div>

                <div class="header-quick-icons header-quick-icons-mobile">
                    @include('layouts.partials.header-quick-icons')
                </div>

                <!-- mobile button -->
                <button id="menuButton" type="button" aria-label="Open menu" aria-controls="mobileMenu"
                    class="no-underline justify-center items-center py-2 gap-3 text-lg font-medium flex lg:hidden">
                    <div class="flex flex-col gap-1 text-lg font-medium">
                        <div class="w-5 h-0.5 bg-primary rounded-full"></div>
                        <div class="w-5 h-0.5 bg-primary rounded-full"></div>
                        <div class="w-5 h-0.5 bg-primary rounded-full"></div>
                    </div>
                </button>
            </div>

        </div>

        <!-- Mobile Side Menu -->
        <div id="mobileMenu"
            class="fixed top-[70px] right-0 w-3/4 max-w-xs bg-[#000435] h-full transform translate-x-full transition-transform duration-300 ease-in-out z-[999] overflow-y-auto max-h-screen">
            <div class="flex justify-end items-center w-full mt-3 px-4">
                <button id="closeMenu" class="text-white p-1" aria-label="Close menu">
                    <img src="{{ asset('frontend/images/svgs/cross.svg') }}" class="w-7 h-7" alt="Close">
                </button>
            </div>
            <div class="flex flex-col px-5 mb-20 text-[16px] leading-snug">
                @php
                    $filteredMenus = collect($menus)->where('menu_group', $headerMenuGroup)->values();
                    if ($isPathSite) {
                        $filteredMenus = $filteredMenus->reject(function ($menu) {
                            return strcasecmp(trim((string) $menu->name), 'Enquire') === 0
                                || strcasecmp(trim((string) $menu->name), 'Enquirer') === 0;
                        })->values();
                    }
                    if (auth()->check()) {
                        $filteredMenus = $filteredMenus->reject(function ($menu) {
                            $name = strtolower(trim((string) $menu->name));
                            return in_array($name, ['login', 'register', 'sign in', 'sign up', 'log in'], true);
                        })->values();
                    }
                    if ($isEventsSite) {
                        $filteredMenus = $filteredMenus->reject(function ($menu) {
                            return strcasecmp(trim((string) $menu->name), 'Register') === 0;
                        })->values();
                    }
                    $eventsMenuHasVerify = $filteredMenus->contains(function ($menu) {
                        $name = strtolower(trim((string) $menu->name));
                        $link = strtolower((string) $menu->link);
                        return str_contains($name, 'verify') || str_contains($link, 'ecert-verify');
                    });
                @endphp
                @foreach($filteredMenus as $key => $menu)

                    @if ($menu->children->count() > 0)
                        @php $keepOthersOpen = strcasecmp(trim((string) $menu->name), 'Others') === 0; @endphp
                        <div class="relative">
                            <button id="dropdownButton{{ $key }}"
                                class="text-white py-1.5 w-full text-left dropdownButton">{{ $menu->name }}</button>
                            <div id="dropdownMenu{{ $key }}"
                                class="{{ $keepOthersOpen ? '' : 'hidden ' }}bg-white px-3 py-2 mt-1 text-black rounded-md dropdownMenu text-[14px] leading-snug{{ $keepOthersOpen ? ' dropdown-keep-open' : '' }}">
                                @foreach ($menu->children as $child)
                                    <a href="{{ public_menu_href($child->link) }}" class="flex items-start gap-2 py-1.5" @if(menu_link_target($child) === '_blank') target="_blank" rel="noopener" @endif>
                                        <span aria-hidden="true" class="shrink-0">•</span>
                                        <span>{{ $child->name }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <a href="{{ public_menu_href($menu->link) }}" class="text-white py-1.5" @if(menu_link_target($menu) === '_blank') target="_blank" rel="noopener" @endif>{{ $menu->name }}</a>
                    @endif
                @endforeach
                @if($isEventsSite && ! $eventsMenuHasVerify)
                    <a href="{{ url('/events/ecert-verify') }}" class="text-white py-1.5">Verify e-Certificate</a>
                @endif
                @if($showHeaderEnquire)
                    <a href="{{ $settings->header_button_url }}"
                        class="text-white py-1.5">{{ $settings->header_button_text }}</a>
                @endif
                @guest
                    @php
                        $mobileMenuNames = $filteredMenus->map(fn ($m) => strtolower(trim((string) ($m->name ?? ''))))->all();
                        $mobileHasLogin = in_array('login', $mobileMenuNames, true);
                        $mobileHasRegister = in_array('register', $mobileMenuNames, true);
                    @endphp
                    @if($settings && $settings->login == '1' && ! $mobileHasLogin)
                        <a href="{{ function_exists('path_login_url') ? path_login_url() : route('login') }}" class="text-white py-1.5">Login</a>
                    @endif
                    @if($settings && $settings->register == '1' && ! $mobileHasRegister && ! $isEventsSite)
                        <a href="{{ function_exists('path_register_url') ? path_register_url() : route('register') }}" class="text-white py-1.5">{{ $settings->register_text ?? 'Register' }}</a>
                    @endif
                    <a href="{{ function_exists('path_login_url') ? path_login_url() : route('login') }}" class="text-white py-1.5">My Account</a>
                @else
                    @php
                        $pathRoot = explode('/', trim(request()->path(), '/'))[0] ?? '';
                        $myAccountHref = route('user.home');
                        if ($isPathSite && $pathRoot === 'journal') {
                            $myAccountHref = route('journal.dashboard');
                        } elseif ($isPathSite && $pathRoot === 'events') {
                            $myAccountHref = route('events.dashboard');
                        } elseif ($isPathSite && $pathRoot === 'consulting') {
                            $myAccountHref = route('consulting.dashboard');
                        } elseif (function_exists('is_consulting_user') && is_consulting_user(auth()->user()) && $pathRoot === 'consulting') {
                            $myAccountHref = route('consulting.dashboard');
                        } elseif (function_exists('is_event_user') && is_event_user(auth()->user())) {
                            $myAccountHref = route('events.dashboard');
                        } elseif (function_exists('is_journal_user') && is_journal_user(auth()->user())) {
                            $myAccountHref = route('journal.dashboard');
                        }
                    @endphp
                    @php
                        $drawerFullName = trim((string) (auth()->user()->name ?? ''));
                        $drawerFirstName = $drawerFullName !== '' ? (preg_split('/\s+/', $drawerFullName)[0] ?? $drawerFullName) : 'Account';
                    @endphp
                    <a href="{{ $myAccountHref }}" class="text-white py-1.5" title="{{ $drawerFullName !== '' ? $drawerFullName : 'Account' }}">{{ $drawerFirstName }}</a>
                    @if($pathRoot === 'journal')
                        <a href="{{ route('journal.logout') }}" class="text-white py-1.5">Log out</a>
                    @endif
                    @unless($isPathSite)
                    <a href="{{ route('cart.index') }}" class="text-white py-1.5">Cart ({{ cart_item_count() }})</a>
                    @endunless
                @endguest
            </div>
        </div>


    </header>
    <!-- Drawer End -->

    @if(!empty($isJournalPathLayout) && auth()->check())
        @include('journal.portal._nav')
    @endif
    @if(!empty($isConsultingPathLayout) && auth()->check())
        @include('consulting.portal._nav')
    @endif

    @yield('content')

    @php
        $page_faqs = get_page_faqs(request());
        $pageHasFaqSection = false;
        if ($page_faqs && isset($page_faqs->sections)) {
            $pageHasFaqSection = collect($page_faqs->sections)->contains(function ($section) {
                $type = function_exists('normalize_section_type_key')
                    ? (normalize_section_type_key((string) ($section->section_type ?? '')) ?? (string) ($section->section_type ?? ''))
                    : (string) ($section->section_type ?? '');

                return $type === 'faq';
            });
        }
    @endphp

    @if(! $pageHasFaqSection && $page_faqs && isset($page_faqs->faqs) && $page_faqs->faqs->isNotEmpty())
        <section class="flex flex-col min-h-[53px] px-6 bg-[#f5f5f5] py-[44px] items-center min-[1200px]:px-[72px]">

            <div class="w-[100%] md:w-[75%]">
                @foreach($page_faqs->faqs as $faq)
                    <div class="mx-auto grid mt-2 max-w-4xl divide-y divide-neutral-200 space-y-2">
                        <div class="p-4 bg-white">
                            <details class="group">
                                <summary class="flex cursor-pointer list-none items-center justify-between font-medium">
                                    <span> {!! $faq->question !!}</span>
                                    <span class="transition group-open:rotate-180">
                                        <svg fill="none" height="24" shape-rendering="geometricPrecision" stroke="currentColor"
                                            stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                            viewBox="0 0 24 24" width="24">
                                            <path d="M6 9l6 6 6-6"></path>
                                        </svg>
                                    </span>
                                </summary>
                                <p class="group-open:animate-fadeIn mt-3 text-neutral-600">
                                    {!! $faq->answer !!}
                                </p>
                            </details>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @php
        $pathBrand = function_exists('resolve_site_path_branding') ? resolve_site_path_branding() : null;
        // Path sites (journal/events) never inherit the school footer widgets / WhatsApp bar.
        $usePathFooter = (bool) $pathBrand;
        $whatsappIcon = data_get($settings, 'whatsapp_icon') ?: 'default.jpeg';
        $fallbackWa = data_get($settings, 'whatsapp_url');
        if ($usePathFooter) {
            $whatsappLinks = collect(
                method_exists($pathBrand, 'footerWhatsappLinks') ? $pathBrand->footerWhatsappLinks() : []
            );
        } else {
            $whatsappLinks = collect([
                ['label' => 'USA & CANADA', 'url' => data_get($settings, 'whatsapp_usa_url') ?: $fallbackWa],
                ['label' => 'UK & EUROPE', 'url' => data_get($settings, 'whatsapp_uk_url') ?: $fallbackWa],
                ['label' => 'MIDDLE EAST & AFRICA', 'url' => data_get($settings, 'whatsapp_middle_east_url') ?: $fallbackWa],
            ])->filter(fn ($row) => filled($row['url']))->values();
        }
        $socialMedia = ['facebook', 'twitter', 'instagram', 'linkedin', 'youtube', 'tiktok'];
        $pathSocialUrls = [];
        if ($usePathFooter) {
            foreach ($socialMedia as $platform) {
                $u = method_exists($pathBrand, 'footerSocialUrl') ? $pathBrand->footerSocialUrl($platform) : '';
                if (filled($u)) {
                    $pathSocialUrls[$platform] = $u;
                }
            }
        }
        $showBottomBar = ! $usePathFooter || $whatsappLinks->isNotEmpty() || ! empty($pathSocialUrls);
    @endphp
    <style>
        .site-bottom-bar {
            position: fixed;
            z-index: 50;
            left: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            display: flex;
            flex-wrap: wrap;
            align-items: stretch;
            justify-content: space-between;
            gap: 0;
            background: rgba(70, 70, 70, 0.92);
        }
        .site-bottom-social {
            order: 1;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 2px;
            padding: 6px 8px;
        }
        .site-bottom-social a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #000435;
            padding: 8px;
            text-decoration: none;
        }
        .site-bottom-social img {
            width: 28px;
            height: 28px;
            object-fit: contain;
            display: block;
        }
        .site-bottom-wa {
            order: 2;
            display: flex;
            flex-wrap: nowrap;
            align-items: stretch;
            justify-content: flex-end;
            margin-left: auto;
            gap: 4px;
            padding: 4px;
            background: transparent;
        }
        .site-bottom-wa a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #bc1904;
            color: #fff;
            text-decoration: none;
            font-weight: 700;
            font-size: 13px;
            letter-spacing: .02em;
            text-transform: uppercase;
            line-height: 1.15;
            padding: 10px 14px;
            white-space: nowrap;
            border: 1px solid rgba(255,255,255,.35);
            box-shadow: inset 0 0 0 1px rgba(0,0,0,.12);
        }
        .site-bottom-wa img {
            width: 24px;
            height: 24px;
            object-fit: contain;
            flex-shrink: 0;
        }
        @media (max-width: 767px) {
            .site-bottom-bar {
                flex-direction: column;
            }
            .site-bottom-wa {
                order: 1;
                width: 100%;
                margin-left: 0;
                gap: 5px;
                padding: 6px;
                background: #8f1203;
            }
            .site-bottom-wa a {
                flex: 1 1 0;
                justify-content: center;
                gap: 6px;
                font-size: 11px;
                padding: 10px 6px;
                white-space: normal;
                text-align: center;
                border: 1px solid rgba(255,255,255,.45);
                border-radius: 2px;
                min-height: 44px;
            }
            .site-bottom-wa img {
                width: 22px;
                height: 22px;
            }
            .site-bottom-social {
                order: 2;
                width: 100%;
                justify-content: center;
                padding: 5px 6px;
            }
            .site-bottom-social a { padding: 6px; }
            .site-bottom-social img { width: 22px; height: 22px; }
        }
    </style>
    @if($showBottomBar)
    <div class="site-bottom-bar">
        @if($whatsappLinks->isNotEmpty())
            <div class="site-bottom-wa">
                @foreach($whatsappLinks as $wa)
                    <a href="{{ $wa['url'] }}" target="_blank" rel="noopener" title="WhatsApp {{ $wa['label'] }}">
                        <img src="{{ asset('images/' . $whatsappIcon) }}" alt="WhatsApp">
                        <span>{{ $wa['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endif
        @if(! $usePathFooter || ! empty($pathSocialUrls))
        <div class="site-bottom-social">
            @foreach ($socialMedia as $platform)
                @php
                    if ($usePathFooter) {
                        $smUrl = $pathSocialUrls[$platform] ?? '';
                        $smIcon = data_get($settings, $platform . '_icon') ?: 'default.jpeg';
                    } else {
                        $smUrl = data_get($settings, $platform . '_url') ?: '#';
                        $smIcon = data_get($settings, $platform . '_icon') ?: 'default.jpeg';
                    }
                @endphp
                @if(! $usePathFooter || filled($smUrl))
                <a href="{{ $smUrl ?: '#' }}" target="_blank" rel="noopener" title="{{ ucfirst($platform) }}">
                    <img src="{{ asset('images/' . $smIcon) }}" alt="{{ ucfirst($platform) }}">
                </a>
                @endif
            @endforeach
        </div>
        @endif
    </div>
    @endif

    <!-- Footer Section -->
    @php
        $footerBg = ($usePathFooter && filled($pathBrand->footer_bg)) ? $pathBrand->footer_bg : ($settings->footer_bg ?: '#0e0e0e');
        $footerText = ($usePathFooter && filled($pathBrand->footer_text_color)) ? $pathBrand->footer_text_color : ($settings->footer_text_color ?: '#8996a0');
        $footerTitle = ($usePathFooter && filled($pathBrand->footer_title_color)) ? $pathBrand->footer_title_color : ($settings->footer_title_bg ?: '#ffffff');
        $pathFooterMenuGroup = $usePathFooter
            ? (filled($pathBrand->footer_menu_group) ? $pathBrand->footer_menu_group : $pathBrand->menu_group)
            : null;
    @endphp
    <footer
        class="card-hidden px-6 min-[1200px]:px-[72px] min-h-[465px] flex items-center flex-col justify-center w-full py-8 mt-auto"
        style="background-color: {{ $footerBg }}; color: {{ $footerText }}; margin-bottom: {{ $showBottomBar ? '56px' : '0' }} !important;">
        <style>
            @media (max-width: 767px) {
                footer { margin-bottom: {{ $showBottomBar ? '108px' : '0' }} !important; }
            }
        </style>
        @php
            $pathFooterWidgets = ($usePathFooter && method_exists($pathBrand, 'footerWidgets'))
                ? collect($pathBrand->footerWidgets())
                : collect();
        @endphp
        @if($usePathFooter && $pathFooterWidgets->isNotEmpty())
            <div class="grid w-full gap-4 md:grid-cols-2 lg:grid-cols-4 place-items-start">
                @foreach ($pathFooterWidgets as $widget)
                    <div class="flex flex-1 w-full flex-col justify-start items-start gap-2 text-left">
                        @if(($widget['title'] ?? '') !== '')
                            <span class="font-bold text-[18px] leading-[27px]" style="color: {{ $footerTitle }}">{{ $widget['title'] }}</span>
                        @endif
                        @if(($widget['description'] ?? '') !== '')
                            <div class="mt-2 w-full text-left" style="color: {{ $footerText }}">{!! rewrite_public_hrefs((string) $widget['description']) !!}</div>
                        @endif
                        @if(($widget['menu'] ?? '') !== '')
                            @php
                                $filteredMenus = collect($menus)->where('menu_group', $widget['menu'])->values();
                            @endphp
                            <ul class="list-none m-0 p-0 w-full flex flex-col gap-1.5 items-start text-left">
                                @foreach ($filteredMenus as $menu)
                                    <li class="w-full">
                                        <a href="{{ public_menu_href($menu->link) }}"
                                            @if(menu_link_target($menu) === '_blank') target="_blank" rel="noopener" @endif
                                            class="inline-flex items-start gap-2 font-bold text-[16px] leading-[24px] hover:underline transition-all ease-in duration-200 delay-100 underline-offset-4 text-left"
                                            style="color: {{ $footerText }}">
                                            <span aria-hidden="true" class="shrink-0 leading-[24px]">•</span>
                                            <span>{{ $menu->name }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        @elseif($usePathFooter && filled($pathFooterMenuGroup))
            @php
                $pathFooterMenus = collect($menus)
                    ->where('menu_group', $pathFooterMenuGroup)
                    ->whereNull('parent_id')
                    ->reject(function ($menu) {
                        $n = strtolower(trim((string) ($menu->name ?? '')));
                        return in_array($n, ['enquire', 'enquirer', 'login', 'register', 'my account', 'cart'], true);
                    })
                    ->sortBy(fn ($menu) => (int) $menu->menu_order)
                    ->values();
            @endphp
            <div class="grid w-full gap-4 md:grid-cols-2 lg:grid-cols-4 place-items-start">
                <div class="flex flex-1 w-full flex-col justify-start items-start gap-2 text-left">
                    <span class="font-bold text-[18px] leading-[27px]" style="color: {{ $footerTitle }}">{{ $pathBrand->name ?: 'Links' }}</span>
                    <ul class="list-none m-0 p-0 w-full flex flex-col gap-1.5 items-start text-left">
                        @foreach ($pathFooterMenus as $menu)
                            <li class="w-full">
                                <a href="{{ public_menu_href($menu->link) }}"
                                    @if(menu_link_target($menu) === '_blank') target="_blank" rel="noopener" @endif
                                    class="inline-flex items-start gap-2 font-bold text-[16px] leading-[24px] hover:underline transition-all ease-in duration-200 delay-100 underline-offset-4 text-left"
                                    style="color: {{ $footerText }}">
                                    <span aria-hidden="true" class="shrink-0 leading-[24px]">•</span>
                                    <span>{{ $menu->name }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @else
        @php
            $columns = $settings->footer_columns == null ? 4 : $settings->footer_columns;

            $gridClass = match ($columns) {
                1 => 'grid-cols-1',
                2 => 'md:grid-cols-2 ',
                3 => 'md:grid-cols-2 grid-cols-3',
                default => 'md:grid-cols-2 lg:grid-cols-4'
            };

            $limitedWidgets = $widgets->take($columns);
        @endphp

        <div class="grid w-full gap-4 {{ $gridClass }} place-items-start">
            @foreach ($limitedWidgets as $widget)
                <div class="flex flex-1 w-full flex-col justify-start items-start gap-2 text-left">
                    <span class="font-bold text-[18px] leading-[27px]"
                        style="color: {{ $footerTitle }}">{{ $widget->title ?? 'Title' }}</span>
                    @if ($widget->description != null)
                        <div class="mt-2 w-full text-left" style="color: {{ $footerText }}">{!! rewrite_public_hrefs((string) $widget->description) !!}</div>
                    @endif
                    @if ($widget->menu != null)
                        @php
                            $filteredMenus = collect($menus)->where('menu_group', $widget->menu)->values();
                        @endphp
                        <ul class="list-none m-0 p-0 w-full flex flex-col gap-1.5 items-start text-left">
                            @foreach ($filteredMenus as $menu)
                                <li class="w-full">
                                    <a href="{{ public_menu_href($menu->link) }}"
                                        @if(menu_link_target($menu) === '_blank') target="_blank" rel="noopener" @endif
                                        class="inline-flex items-start gap-2 font-bold text-[16px] leading-[24px] hover:underline transition-all ease-in duration-200 delay-100 underline-offset-4 text-left"
                                        style="color: {{ $footerText }}">
                                        <span aria-hidden="true" class="shrink-0 leading-[24px]">•</span>
                                        <span>{{ $menu->name }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        </div>
        @unless($usePathFooter)
        <p class="w-full text-left mt-6">
            <a href="{{ seo_courses_hub_url() }}" class="underline font-bold" style="color: {{ $footerText }}">All programmes</a>
        </p>
        @endunless
        @endif
        <div class="flex flex-col md:flex-row  w-full justify-between gap-4 items-center my-8">
            <div
                class="flex flex-1 justify-center basis-100 flex-grow w-full text-white no-underline font-normal text-base items-center">
                @if($usePathFooter && $pathBrand->footerLogoUrl())
                    <a href="{{ $pathBrand->resolvedHomeUrl() }}" class=" self-center">
                        <img src="{{ $pathBrand->footerLogoUrl() }}"
                            class="footer-brand-logo max-w-[220px] self-center object-contain min-h-[48px]"
                            width="240" height="72" alt="{{ $pathBrand->name ?: config('app.name') }}"
                            style="aspect-ratio:auto;height:auto;width:auto;max-width:240px">
                    </a>
                @elseif($settings && $settings->footer_logo)
                    @php
                        $logo = $settings->footer_logo == 'logo' ? 'logo' : 'white_logo';
                    @endphp
                    <a href="{{ url('/') }}" class=" self-center">
                        <img src="{{ asset('images/' . $settings->$logo) }}"
                            class="footer-brand-logo max-w-[220px] self-center object-contain min-h-[48px] sm:min-h-[48px] sm:min-w-[200px] lg:min-w-[240px] lg:min-h-[48px]"
                            width="240" height="72" alt="{{ config('app.name') }}"
                            style="aspect-ratio:auto;height:auto;width:auto;max-width:240px">
                    </a>
                @endif
            </div>
            @php
                $copyrightRaw = ($usePathFooter && filled($pathBrand->footer_copyright))
                    ? $pathBrand->footer_copyright
                    : ($settings->copyright_message ?? 'Copyright © 1976 Company PVT. LTD');
                $copyrightHtml = preg_replace(
                    '/(UKPRN:\s*\d+)/u',
                    '<span class="ukprn-lock">$1</span>',
                    e($copyrightRaw)
                );
            @endphp
            <span class="footer-copyright" style="color: {{ $footerTitle }}">
                {!! $copyrightHtml !!}
            </span>
        </div>
        @unless($usePathFooter)
        {!! strip_waf_captcha_html($settings->footer_settings ?? '') !!}
        @endunless
    </footer>
    <!-- footer end -->

    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-E7HT3E77XY"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('js', new Date());

        gtag('config', 'G-E7HT3E77XY');
    </script>

    <script>
        // JS for Search bar start
        document.addEventListener('DOMContentLoaded', function () {
            var toggleButton = document.getElementById('toggleButton');
            var toggleDiv = document.getElementById('toggleDiv');
            if (!toggleButton || !toggleDiv) {
                return;
            }

            toggleButton.addEventListener('click', function (event) {
                event.preventDefault(); // Prevent the default action of the link
                if (toggleDiv.style.maxHeight) {
                    toggleDiv.style.maxHeight = null;
                    toggleDiv.style.opacity = '0';
                } else {
                    toggleDiv.style.maxHeight = toggleDiv.scrollHeight + 'px';
                    toggleDiv.style.opacity = '1';
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                }
            });
        });


        // JS for Search bar End



        window.addEventListener('scroll', function () {
            const navbar = document.getElementById('navbar');
            if (!navbar) {
                return;
            }
            if (window.scrollY > 0) {
                navbar.classList.add('shadow-scroll');
            } else {
                navbar.classList.remove('shadow-scroll');
            }
        });

        // Always reveal CMS sections. Scroll hide/show left navy blocks (e.g. Professional Certifications) empty.
        document.querySelectorAll('.card-hidden').forEach((el) => el.classList.add('show'));

        // tel End
    </script>

    <script>
        window.cmsCardImageError = function (img) {
            img.onerror = null;
            img.hidden = true;
            const card = img.closest('[data-cms-card]');
            if (card) {
                card.classList.add('card-image-missing');
            }
        };
    </script>

    <script>
        // Accordian start
        document.querySelectorAll('.accordion-button').forEach(button => {
            button.addEventListener('click', () => {
                const expanded = button.getAttribute('aria-expanded') === 'true';
                button.setAttribute('aria-expanded', !expanded);
                const content = button.nextElementSibling;
                content.setAttribute('aria-hidden', expanded);

                if (!expanded) {
                    content.style.maxHeight = content.scrollHeight + 'px';
                } else {
                    content.style.maxHeight = 0;
                }
            });
        });
        // Accordian end
    </script>

    <script>
        const menuButton = document.getElementById('menuButton');
        const closeMenu = document.getElementById('closeMenu');
        const mobileMenu = document.getElementById('mobileMenu');

        // Select all dropdown buttons and menus by class
        const dropdownButtons = document.querySelectorAll('.dropdownButton');
        const dropdownMenus = document.querySelectorAll('.dropdownMenu');

        // Toggle mobile menu
        if (menuButton && mobileMenu) {
            menuButton.addEventListener('click', () => {
                mobileMenu.classList.toggle('translate-x-full');
            });
        }

        if (closeMenu && mobileMenu) {
            closeMenu.addEventListener('click', () => {
                mobileMenu.classList.toggle('translate-x-full');
            });
        }

        // Loop through each dropdown button and add a click event listener
        dropdownButtons.forEach((button, index) => {
            button.addEventListener('click', () => {
                dropdownMenus.forEach((menu, menuIndex) => {
                    if (menuIndex !== index && !menu.classList.contains('dropdown-keep-open')) {
                        menu.classList.add('hidden');
                    }
                });

                dropdownMenus[index].classList.toggle('hidden');
            });
        });
    </script>
    @include('partials.session_expired_refresh')
    @include('partials.table-sort')
    @stack('script')
</body>

</html>