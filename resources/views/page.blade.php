@extends('layouts.app')

@section('content')

    @php $seenCardFingerprints = []; $seenSearchBar = false; @endphp
    @foreach ($page->sections as $section)
        @php
            if (function_exists('cms_section_is_course_search') && cms_section_is_course_search($section)) {
                if ($seenSearchBar) {
                    continue;
                }
                $seenSearchBar = true;
            }
            $cardFingerprint = cms_card_titles_fingerprint($section);
            if ($cardFingerprint && in_array($cardFingerprint, $seenCardFingerprints, true)) {
                continue;
            }
            if ($cardFingerprint) {
                $seenCardFingerprints[] = $cardFingerprint;
            }
        @endphp
        @if ($section->section_type === 'hero-banner')
            <x-hero-banner background="{{ cms_banner_image_url($section) }}"
                :altText="image_alt($section->data['image_alt'] ?? null, $section->data['title'] ?? 'Hero banner')"
                title="{{ $section->data['title'] ?? 'Default Title' }}"
                subtitle="{{ $section->data['subtitle'] ?? 'Default Subtitle' }}" video="{{$section->data['video'] ?? '' }}" />

        @elseif ($section->section_type === 'banner')
            <x-banner 
                :breadcrumb="(!empty($section->data['breadcrumbs']) && !empty($breadcrumb)) ? $breadcrumb : []" 
                :title="$section->data['title'] ?? ''" 
                :subtitle="$section->data['subtitle'] ?? ''"
                :description="$section->data['description'] ?? ''"
                :backgroundColor="$section->data['background_color'] ?? '#000000'"
                :image="cms_banner_image_url($section)"
                :altText="image_alt($section->data['image_alt'] ?? null, $section->data['title'] ?? 'Banner')"
                :color="$section->data['color'] ?? ''"
                :solidButtonUrl="$section->data['solid_button_url'] ?? ''"
                :solidButtonText="$section->data['solid_button_text'] ?? ''"
                :outlineButtonUrl="$section->data['outline_button_url'] ?? ''"
                :outlineButtonText="$section->data['outline_button_text'] ?? ''"
            />
        @elseif($section->section_type === 'separator')
            <x-separator :color="$section->data['color']" :height="$section->data['height']" />

        @elseif ($section->section_type === 'schools')

            @php
                $locations = $section->schoolDetails->map(function ($school) {
                    return [
                        'image' => media_url($school->image),
                        'icon' => media_url($school->icon),
                        'image_alt' => image_alt($school->image_alt, $school->name),
                        'icon_alt' => image_alt($school->icon_alt, $school->name . ' icon'),
                        'title' => $school->name,
                        'description' => $school->short_description,
                        'url' => url('school/' . $school->slug) ?? '#',
                        'urltext' => $school->url_text ?? 'Learn More',
                    ];
                })->toArray();
            @endphp
            <x-schools title="{{ $section->data['title'] }}" description="{{ $section->data['description'] }}"
                url="{{ $section->data['url'] ?? '#' }}" urltext="{{ $section->data['url_text'] }}" :locations="$locations" />
        @elseif($section->section_type === 'categories')
            @php
                $categories = $section->categoryDetails->map(function ($category) {
                    return [
                        'name' => $category->name,
                        'url' => url('category/' . $category->slug),
                    ];
                })->toArray();
            @endphp

            <x-categories :background="$section->data['background'] ?? 'none'" :color="$section->data['color'] ?? 'inherit'" :title="$section->data['title']"
                :description="$section->data['description']" :categories="$categories" />
        @elseif ($section->section_type === 'grid-cards')
            @php
                $gridCards = collect($section->data['cards'] ?? [])->map(function ($card) {
                    return [
                        'image' => card_image_url($card['image'] ?? null, $card['title'] ?? null),
                        'title' => $card['title'] ?? '',
                        'description' => $card['description'] ?? '',
                        'url' => $card['url'] ?? null,
                        'url_text' => $card['url_text'] ?? null,
                        'url_target' => $card['url_target'] ?? null,
                        'background' => $card['background'] ?? null,
                        'color' => $card['color'] ?? null,
                        'image_alt' => image_alt($card['image_alt'] ?? null, $card['title'] ?? 'Card image'),
                    ];
                })->toArray();
            @endphp
            <x-grid-cards 
                :title="$section->data['title'] ?? ''" 
                :subtitle="$section->data['subtitle'] ?? ''"
                :description="render_cms_html($section->data['description'] ?? '')"
                :backgroundColor="$section->data['background'] ?? ''"
                :backgroundImage="media_url($section->data['image'] ?? null)"
                :backgroundImageAlt="image_alt($section->data['image_alt'] ?? null, $section->data['title'] ?? 'Section background')"
                :color="$section->data['color'] ?? ''"
                :cardColor="$section->data['card_color'] ?? ''"
                :layout="$section->data['layout'] ?? ''"
                :columns="$section->data['columns'] ?? 3"
                :cards="$gridCards"
            />
        @elseif ($section->section_type === 'title-section')
            <x-title-section 
                :background="$section->data['background'] ?? 'transparent'" 
                :color="$section->data['color'] ?? '#000000'" 
                :alignment="$section->data['alignment'] ?? 'left'" 
                :title="$section->data['title'] ?? ''" 
                :description="render_cms_html($section->data['description'] ?? '')"
                :link="$section->data['url'] ?? '#'" 
                :buttonText="$section->data['url_text'] ?? 'Learn More'" 
                :newTab="false" 
            />
        @elseif ($section->section_type === 'media-section')
            <x-media-section :alignment="$section->data['alignment'] ?? 'left'" :direction="$section->data['image_placement']" :image="media_url($section->data['image'] ?? null)" :icon="$section->data['icon'] ?? null" :title="$section->data['title']" :description="demote_page_headings($section->data['description'] ?? '')"
                :altText="image_alt($section->data['image_alt'] ?? null, $section->data['title'] ?? 'Media image')"
                :link="$section->data['url']" :buttonText="$section->data['url_text']" />
        @elseif ($section->section_type === 'overlay-cards')
            @php
                $cards = collect($section->data['cards'] ?? [])->map(function ($card) {
                    return [
                        'image' => card_image_url($card['image'] ?? null, $card['title'] ?? null),
                        'title' => $card['title'] ?? '',
                        'description' => render_cms_html($card['description'] ?? ''),
                        'url' => $card['url'] ?? '#',
                        'url_target' => $card['url_target'] ?? '1',
                        'buttonText' => $card['url_text'] ?? 'Learn More',
                        'image_alt' => image_alt($card['image_alt'] ?? null, $card['title'] ?? 'Card image'),
                    ];
                })->toArray();
            @endphp
            <x-overlay-cards :columns="$section->data['columns'] ?? '3'" :background="$section->data['background'] ?? 'transparent'"
                :color="$section->data['color'] ?? '#000000'" :cards="$cards" />
        @elseif ($section->section_type === 'cards')
            @php
                $cards = collect($section->data['cards'] ?? [])->map(function ($card) {
                    return [
                        'image' => card_image_url($card['image'] ?? null, $card['title'] ?? null),
                        'icon' => media_url($card['icon'] ?? null),
                        'title' => $card['title'] ?? '',
                        'description' => render_cms_html($card['description'] ?? ''),
                        'url' => $card['url'] ?? null,
                        'buttonText' => $card['url_text'] ?? null,
                        'url_target' => $card['url_target'] ?? null,
                        'image_alt' => image_alt($card['image_alt'] ?? null, $card['title'] ?? 'Card image'),
                        'icon_alt' => image_alt($card['icon_alt'] ?? null, ($card['title'] ?? 'Card') . ' icon'),
                    ];
                })->toArray();
            @endphp
            <x-cards :columns="$section->data['columns'] ?? '3'" :layout="$section->data['layout'] ?? 'layout-1'" :backgroundColor="$section->data['background'] ?? 'transparent'" :backgroundImage="media_url($section->data['image'] ?? null)"
                :backgroundImageAlt="image_alt($section->data['image_alt'] ?? null, $section->data['title'] ?? 'Section background')"
                :color="$section->data['color'] ?? '#000000'" :alignment="$section->data['alignment'] ?? 'left'" :cards="$cards" />
        @elseif ($section->section_type === 'clients')
            @php
                $client = $section->clientDetails->map(function ($client) {
                    return [
                        'image' => ! empty($client->image)
                            ? media_url(str_contains((string) $client->image, '/') ? $client->image : 'images/clients/' . $client->image)
                            : null,
                        'url' => $client->url ?? '#',
                        'target' => $client->open_new_tab ?? '',
                        'no_follow' => $client->no_follow ?? '',
                        'alt' => image_alt($client->image_alt, $client->title ?? 'Client logo'),
                    ];
                })->toArray();
            @endphp
            <x-clients :id="1":background="'#eeeeee'" :title="'Most of the Students are from'" :description="'Our students excel, securing positions at top companies, driving innovation, and achieving remarkable success.'" :logos="$client" />
        @elseif($section->section_type === 'list')
            @php
                $lists = collect($section->data['list_items'] ?? [])->map(function ($card) {
                    return [
                        'url' => $card['url'] ?? '#',
                        'name' => $card['url_text'] ?? 'Learn More'
                    ];
                })->toArray();

            @endphp
            <x-categories :background="$section->data['background'] ?? 'none'" :color="$section->data['color'] ?? 'inherit'" :title="$section->data['title'] ?? ''"
                :description="$section->data['description'] ?? ''" :categories="$lists" />
        @elseif($section->section_type === 'filter-courses')
            <x-filter-courses
                :id="$section->order + 1"
                :color="$section->data['color'] ?? '#000000'"
                :background="$section->data['background'] ?? 'transparent'"
                :contentColor="$section->data['content_color'] ?? ''"
                :contentBackground="$section->data['content_background'] ?? 'transparent'"
                :contentBorderColor="$section->data['content_border_color'] ?? ''"
                :tabColor="$section->data['tab_color'] ?? ''"
                :tabBackground="$section->data['tab_background'] ?? 'transparent'"
                :tabBorderColor="$section->data['tab_border_color'] ?? ''"
                :activeTabColor="$section->data['active_tab_color'] ?? ''"
                :activeTabBackground="$section->data['active_tab_background'] ?? 'transparent'"
                :activeTabBorderColor="$section->data['active_tab_border_color'] ?? ''"
                :filterColor="$section->data['filter_color'] ?? ''"
                :filterBackground="$section->data['filter_background'] ?? 'transparent'"
                :filterBorderColor="$section->data['filter_border_color'] ?? ''"
                :activeFilterColor="$section->data['active_filter_color'] ?? ''"
                :activeFilterBackground="$section->data['active_filter_background'] ?? 'transparent'"
                :activeFilterBorderColor="$section->data['active_filter_border_color'] ?? ''"
                :orderby="$section->data['orderby'] ?? ''"
                :url_target="$section->data['url_target'] ?? ''"
                :title="$section->data['title'] ?? ''"
                :description="$section->data['description'] ?? ''"
            />
        @elseif($section->section_type === 'course-agendas')
            <x-course-agenda-component
                :id="$section->order + 1"
                :color="$section->data['color'] ?? '#000000'"
                :background="$section->data['background'] ?? 'transparent'"
                :cardColor="$section->data['card_color'] ?? ''"
                :cardBackground="$section->data['card_background'] ?? 'transparent'"
                :cardBorderColor="$section->data['card_border_color'] ?? ''"
                :filterColor="$section->data['filter_color'] ?? ''"
                :filterBackground="$section->data['filter_background'] ?? 'transparent'"
                :filterBorderColor="$section->data['filter_border_color'] ?? ''"
                :activeFilterColor="$section->data['active_filter_color'] ?? ''"
                :activeFilterBackground="$section->data['active_filter_background'] ?? 'transparent'"
                :activeFilterBorderColor="$section->data['active_filter_border_color'] ?? ''"
                :orderby="$section->data['orderby'] ?? ''"
                :url_target="$section->data['url_target'] ?? ''"
                :title="$section->data['title'] ?? ''"
                :description="$section->data['description'] ?? ''"
            />
        @elseif($section->section_type === 'instructors')
            <x-instructors
                :id="$section->order + 1"
                :background="$section->data['background'] ?? 'transparent'"
                :color="$section->data['color'] ?? '#000000'"
                :cardBackground="$section->data['card_background'] ?? '#ffffff'"
                :cardColor="$section->data['card_color'] ?? '#000000'"
                :orderby="$section->data['orderby'] ?? ''"
                :pagination="$section->data['pagination'] ?? 0"
                :title="$section->data['title'] ?? ''"
                :description="$section->data['description'] ?? ''"
            />
        @elseif($section->section_type === 'topic-cards')
            @include('events.public._topic-cards', [
                'topicHeading' => $section->data['title'] ?? 'Topics',
                'topicIntro' => $section->data['description'] ?? '',
            ])
        @elseif($section->section_type === 'event-cards')
            @include('events.public._event-cards', ['cardConfig' => $section->data ?? []])
        @elseif($section->section_type === 'event-speakers')
            @include('events.public._people-cards', ['cardConfig' => $section->data ?? []])
        @elseif($section->section_type === 'event-packages')
            @include('events.public._package-cards', [
                'packageHeading' => $section->data['title'] ?? 'Sponsorship & exhibitor packages',
                'packageIntro' => $section->data['description'] ?? '',
            ])
        @elseif($section->section_type === 'event-memberships')
            @include('events.public._membership-cards', [
                'membershipHeading' => $section->data['title'] ?? 'Memberships',
                'membershipIntro' => $section->data['description'] ?? '',
            ])
        @elseif($section->section_type === 'event-ticket-types')
            @include('events.public._ticket-type-cards', [
                'ticketHeading' => $section->data['title'] ?? 'Ticket Types',
                'ticketIntro' => $section->data['description'] ?? '',
            ])
        @elseif($section->section_type === 'event-testimonials')
            @include('events.public._testimonial-cards', [
                'testimonialHeading' => $section->data['title'] ?? 'Testimonials',
                'testimonialIntro' => $section->data['description'] ?? '',
            ])
        @elseif($section->section_type === 'faq')
            <x-faq-section :title="$section->data['title'] ?? ''" :faqs="$section->data['faqs'] ?? []" />
        @elseif(in_array($section->section_type, ['journal-cards', 'journal-search', 'journal-news', 'journal-login', 'journal-register', 'journal-contact', 'journal-publish', 'journal-subscriptions', 'journal-publishing-packages'], true))
            @include('journal.public._cms-section', ['section' => $section])
        @endif
    @endforeach

    @php
        $injectJournalHub = false;
        try {
            $reqPath = trim(request()->path(), '/');
            $isJournalHome = $reqPath === 'journal' || $reqPath === 'academic-journal';
            $pageSlug = strtolower(trim((string) ($page->slug ?? $page->url ?? ''), '/'));
            $isJournalPage = $pageSlug === 'journal' || $pageSlug === 'academic-journal'
                || str_starts_with($pageSlug, 'journal/') || str_starts_with($pageSlug, 'academic-journal/');
            $injectJournalHub = $isJournalHome || ($isJournalPage && ($reqPath === $pageSlug || str_starts_with($reqPath, 'journal')));
        } catch (\Throwable $e) {
            $injectJournalHub = false;
        }
    @endphp
    @if($injectJournalHub)
        <x-journal-press-hub />
    @endif
    @php
        $injectJournalContact = false;
        try {
            $contactPath = trim(request()->path(), '/');
            $hasJournalContact = collect($page->sections ?? [])->contains(function ($section) {
                return ($section->section_type ?? '') === 'journal-contact';
            });
            $injectJournalContact = in_array($contactPath, ['journal/contact-editorial-office', 'journal/contact'], true) && ! $hasJournalContact;
        } catch (\Throwable $e) {
            $injectJournalContact = false;
        }
    @endphp
    @if($injectJournalContact)
        <div class="container mx-auto px-4 max-w-3xl">
            @include('journal.public._contact-card')
        </div>
    @endif
    @php
        $injectJournalSubscriptions = false;
        try {
            $subPath = trim(request()->path(), '/');
            $hasJournalSubscriptions = collect($page->sections ?? [])->contains(function ($section) {
                return ($section->section_type ?? '') === 'journal-subscriptions';
            });
            $injectJournalSubscriptions = in_array($subPath, ['journal/open-access', 'journal/subscriptions'], true) && ! $hasJournalSubscriptions;
        } catch (\Throwable $e) {
            $injectJournalSubscriptions = false;
        }
    @endphp
    @if($injectJournalSubscriptions)
        <div class="container mx-auto px-4 max-w-5xl">
            @include('journal.public._subscription-cards')
        </div>
    @endif

    @php
        $pageFeeServices = $pageFeeServices ?? $page->pageFeeServices ?? $page->feeServices ?? collect();
        $pageFeeHeading = $pageFeeHeading ?? $page->pageFeeHeading ?? $page->fee_heading ?? 'Fee Update in Page';
    @endphp
    @if($pageFeeServices && count($pageFeeServices))
        <x-page-fees :services="$pageFeeServices" heading="{{ $pageFeeHeading }}" />
    @endif

@endsection
