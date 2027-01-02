@php
    $cmsSections = collect($cmsSections ?? []);
    $breadcrumb = $breadcrumb ?? [];
@endphp
@foreach ($cmsSections as $section)
    @if ($section->section_type === 'hero-banner')
        <x-hero-banner background="{{ cms_banner_image_url($section) }}"
            :altText="image_alt($section->data['image_alt'] ?? null, $section->data['title'] ?? 'Hero banner')"
            title="{{ $section->data['title'] ?? '' }}"
            subtitle="{{ $section->data['subtitle'] ?? '' }}" video="{{ $section->data['video'] ?? '' }}" />
    @elseif ($section->section_type === 'banner')
        @php
            $bannerBg = $section->data['background_color'] ?? '#000435';
            $bannerColor = trim((string) ($section->data['color'] ?? ''));
            $bannerBgKey = strtolower(ltrim((string) $bannerBg, '#'));
            $bannerColorKey = strtolower(ltrim($bannerColor, '#'));
            if ($bannerColor === '' || $bannerColorKey === $bannerBgKey) {
                $bannerColor = '#ffffff';
            }
        @endphp
        <x-banner
            :id="$section->id"
            :breadcrumb="[]"
            :solidUrlTarget="$section->data['solid_url_target'] ?? '1'"
            :outlineUrlTarget="$section->data['outline_url_target'] ?? '1'"
            :title="$section->data['title'] ?? ''"
            :subtitle="$section->data['subtitle'] ?? ''"
            :description="$section->data['description'] ?? ''"
            :backgroundColor="$bannerBg"
            :image="cms_banner_image_url($section)"
            :altText="image_alt($section->data['image_alt'] ?? null, $section->data['title'] ?? 'Banner')"
            :color="$bannerColor"
            :solidButtonUrl="$section->data['solid_button_url'] ?? ''"
            :solidButtonText="$section->data['solid_button_text'] ?? ''"
            :outlineButtonUrl="$section->data['outline_button_url'] ?? ''"
            :outlineButtonText="$section->data['outline_button_text'] ?? ''"
        />
    @elseif ($section->section_type === 'separator')
        <x-separator :color="$section->data['color'] ?? '#000000'" :height="$section->data['height'] ?? '1'" />
    @elseif ($section->section_type === 'title-section')
        <x-title-section
            :id="$section->id"
            :background="$section->data['background'] ?? 'transparent'"
            :color="$section->data['color'] ?? '#000000'"
            :alignment="$section->data['alignment'] ?? 'left'"
            :title="$section->data['title'] ?? ''"
            :description="render_cms_html($section->data['description'] ?? '')"
            :link="$section->data['url'] ?? '#'"
            :buttonText="$section->data['url_text'] ?? ''"
            :buttonUrlTarget="$section->data['url_target'] ?? '1'"
            :newTab="false"
        />
    @elseif ($section->section_type === 'media-section')
        <x-media-section :id="$section->id" :alignment="$section->data['alignment'] ?? 'left'" :direction="$section->data['image_placement'] ?? 'left'" :layout="$section->data['layout'] ?? 'layout-1'" :image="media_url($section->data['image'] ?? null)" :icon="$section->data['icon'] ?? null" :title="$section->data['title'] ?? ''" :description="demote_page_headings($section->data['description'] ?? '')"
            :altText="image_alt($section->data['image_alt'] ?? null, $section->data['title'] ?? 'Media image')"
            :link="$section->data['url'] ?? '#'" :buttonText="$section->data['url_text'] ?? ''" />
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
    @elseif ($section->section_type === 'topic-cards')
        @include('events.public._topic-cards', [
            'topicHeading' => $section->data['title'] ?? 'Topics',
            'topicIntro' => $section->data['description'] ?? '',
        ])
    @elseif ($section->section_type === 'event-cards')
        @include('events.public._event-cards', [
            'cardConfig' => $section->data ?? [],
            'needsOffset' => empty($hasCmsBanner) && $loop->first && request()->routeIs('events.index', 'events.upcoming', 'events.past'),
        ])
    @elseif ($section->section_type === 'content')
        <x-content
            :id="$section->id"
            :background="$section->data['background'] ?? 'transparent'"
            :color="$section->data['color'] ?? '#000000'"
            :description="$section->data['description'] ?? ''"
        />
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
    @elseif ($section->section_type === 'event-speakers')
        @include('events.public._people-cards', ['cardConfig' => $section->data ?? []])
    @elseif ($section->section_type === 'event-speaker-directory')
        @include('events.public._speaker-directory', [
            'directoryHeading' => $section->data['title'] ?? 'Speakers',
            'directoryIntro' => $section->data['description'] ?? '',
        ])
    @elseif ($section->section_type === 'event-company-directory')
        @include('events.public._company-directory', [
            'directoryHeading' => $section->data['title'] ?? 'Companies',
            'directoryIntro' => $section->data['description'] ?? '',
        ])
    @elseif ($section->section_type === 'event-packages')
        @include('events.public._package-cards', [
            'packageHeading' => $section->data['title'] ?? 'Sponsorship & exhibitor packages',
            'packageIntro' => $section->data['description'] ?? '',
            'packageKind' => $section->data['package_kind'] ?? 'both',
        ])
    @elseif ($section->section_type === 'event-memberships')
        @include('events.public._membership-cards', [
            'membershipHeading' => $section->data['title'] ?? 'Memberships',
            'membershipIntro' => $section->data['description'] ?? '',
        ])
    @elseif ($section->section_type === 'event-ticket-types')
        @include('events.public._ticket-type-cards', [
            'ticketHeading' => $section->data['title'] ?? 'Ticket Types',
            'ticketIntro' => $section->data['description'] ?? '',
        ])
    @elseif ($section->section_type === 'event-testimonials')
        @include('events.public._testimonial-cards', [
            'testimonialHeading' => $section->data['title'] ?? 'Testimonials',
            'testimonialIntro' => $section->data['description'] ?? '',
        ])
    @elseif ($section->section_type === 'faq')
        <x-faq-section :title="$section->data['title'] ?? ''" :faqs="$section->data['faqs'] ?? []" />
    @elseif (in_array($section->section_type, ['journal-cards', 'journal-search', 'journal-news', 'journal-login', 'journal-register', 'journal-contact', 'journal-publish', 'journal-subscriptions', 'journal-publishing-packages', 'journal-issue-cards', 'journal-issue-search'], true))
        @include('journal.public._cms-section', ['section' => $section])
    @endif
@endforeach
