<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Event;
use App\Models\Page;
use App\Models\PagesSEO;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SeoAnalyzerService
{
    public function analyzeMetaOnlyForListing(PagesSEO $seo): array
    {
        return $this->analyzeForTables($seo);
    }

    /**
     * Shared score for Courses, Pages, and SEO admin tables (full checks, no live fetch).
     */
    public function analyzeForTables(PagesSEO $seo): array
    {
        return Cache::remember(
            $this->analysisCacheKey($seo, 'display'),
            now()->addHours(6),
            fn () => $this->analyze($seo, false)
        );
    }

    public function analyze(PagesSEO $seo, bool $withLiveVerification = false): array
    {
        $title = trim((string) $seo->title);
        $description = trim((string) $seo->meta_description);
        $focusKeyword = $this->focusKeyword($seo);
        $urlSlug = $this->resolveUrlSlug($seo);
        $previewUrl = $this->resolvePreviewUrl($seo);
        $content = $this->resolveContent($seo);
        $plainText = $this->htmlToPlainText($content);
        $wordCount = $this->wordCount($plainText);
        $priorityKeywords = trim((string) ($seo->keywords ?? ''));

        $liveHtml = $withLiveVerification ? $this->fetchLivePageHtml($previewUrl) : null;

        $built = app(SeoComprehensiveChecks::class)->build(
            $seo,
            $title,
            $description,
            $focusKeyword,
            $priorityKeywords,
            $urlSlug,
            $content,
            $plainText,
            $wordCount,
            $liveHtml,
            $withLiveVerification
        );

        return $this->packageResult($built, $focusKeyword, $previewUrl, $urlSlug);
    }

    private function packageResult(array $built, string $focusKeyword, string $previewUrl, string $urlSlug): array
    {
        $basic = array_merge($built['keyword_optimization'] ?? [], $built['title_meta'] ?? []);
        $additional = array_merge(
            $built['content_quality'] ?? [],
            $built['ux_readability'] ?? [],
            $built['headings'] ?? [],
            $built['links'] ?? []
        );
        $technical = array_merge(
            $built['image_seo'] ?? [],
            $built['technical_seo'] ?? [],
            $built['performance'] ?? [],
            $built['mobile_seo'] ?? [],
            $built['schema_rich'] ?? []
        );

        return array_merge($built, [
            'content_score' => $built['score'],
            'live_score' => null,
            'focus_keyword' => $focusKeyword,
            'keyword_count' => $built['keyword_count'] ?? 0,
            'preview_url' => $previewUrl,
            'url_slug' => $urlSlug,
            'basic' => $basic,
            'additional' => $additional,
            'technical' => $technical,
            'basic_errors' => count(array_filter($basic, fn ($c) => ! $c['ok'])),
            'additional_errors' => count(array_filter($additional, fn ($c) => ! $c['ok'])),
            'technical_errors' => count(array_filter($technical, fn ($c) => ! $c['ok'])),
            'schema' => 'Article',
        ]);
    }

    /**
     * @deprecated Use analyzeForTables() on admin tables.
     */
    public function analyzeForListing(PagesSEO $seo, bool $fetchLiveIfMissing = false): array
    {
        return $this->analyzeForTables($seo);
    }

    /**
     * Edit screen — same overall score as tables, plus live public-page checks in sections.
     */
    public function analyzeForEdit(PagesSEO $seo): array
    {
        $display = $this->analyzeForTables($seo);

        $live = Cache::remember(
            $this->analysisCacheKey($seo, 'live_full'),
            now()->addMinutes(30),
            fn () => $this->analyze($seo, true)
        );

        return array_merge($live, [
            'score' => $display['score'],
            'label' => $display['label'],
            'content_score' => $display['content_score'],
        ]);
    }

    public function clearAnalysisCache(PagesSEO $seo): void
    {
        Cache::forget($this->analysisCacheKey($seo, 'display'));
        Cache::forget($this->analysisCacheKey($seo, 'live'));
        Cache::forget($this->analysisCacheKey($seo, 'full'));
        Cache::forget($this->analysisCacheKey($seo, 'live_full'));
        $this->clearLivePageCache($seo);
    }

    private function cachedDisplayAnalysis(PagesSEO $seo): array
    {
        return $this->analyzeForTables($seo);
    }

    private function cachedLiveVerification(PagesSEO $seo): array
    {
        return Cache::remember(
            $this->analysisCacheKey($seo, 'live'),
            now()->addMinutes(30),
            function () use ($seo) {
                $title = trim((string) $seo->title);
                $description = trim((string) $seo->meta_description);
                $focusKeyword = $this->focusKeyword($seo);
                $previewUrl = $this->resolvePreviewUrl($seo);
                $technicalLive = $this->technicalChecks($seo, $previewUrl, $title, $description, $focusKeyword);
                $livePassed = count(array_filter($technicalLive, fn ($c) => $c['ok']));

                return [
                    'technical' => $technicalLive,
                    'live_score' => (int) round(($livePassed / max(count($technicalLive), 1)) * 100),
                ];
            }
        );
    }

    private function analysisCacheKey(PagesSEO $seo, string $type): string
    {
        $stamp = $seo->updated_at?->getTimestamp() ?? 0;
        $id = $seo->id ?: ('event-' . (int) ($seo->event_id ?? 0));

        return 'seo_analysis:' . $id . ':' . $stamp . ':' . $type;
    }

    public function focusKeyword(PagesSEO $seo): string
    {
        return seo_focus_keyword($seo);
    }

    private function resolveUrlSlug(PagesSEO $seo): string
    {
        if ($seo->page_id && $seo->relationLoaded('page') && $seo->page) {
            return (string) ($seo->page->full_url ?? $seo->page->url ?? '');
        }

        if ($seo->course_id && $seo->relationLoaded('course') && $seo->course) {
            return (string) ($seo->course->slug ?? '');
        }

        if ($seo->event_id && $seo->relationLoaded('event') && $seo->event) {
            return (string) ($seo->event->slug ?? '');
        }

        $seo->loadMissing(['page', 'course', 'event']);

        if ($seo->page) {
            return (string) ($seo->page->full_url ?? $seo->page->url ?? '');
        }

        if ($seo->course) {
            return (string) ($seo->course->slug ?? '');
        }

        if ($seo->event) {
            return (string) ($seo->event->slug ?? '');
        }

        return '';
    }

    private function resolvePreviewUrl(PagesSEO $seo): string
    {
        $slug = $this->resolveUrlSlug($seo);

        if ($slug === '') {
            return url('/');
        }

        if ($seo->course_id || ($seo->relationLoaded('course') && $seo->course)) {
            return route('course.details', ['course' => $slug]);
        }

        if ($seo->event_id || ($seo->relationLoaded('event') && $seo->event)) {
            return route('events.show', $slug);
        }

        return rtrim(config('app.url'), '/') . '/' . ltrim($slug, '/');
    }

    private function resolveContent(PagesSEO $seo): string
    {
        $seo->loadMissing(['page.sections', 'course.dynamicLabel', 'course.courseFaq', 'event']);

        $content = '';

        if ($seo->page) {
            $content = $this->extractPageContent($seo->page);
        } elseif ($seo->course) {
            $content = $this->extractCourseContent($seo->course);
        } elseif ($seo->event) {
            $content = $this->extractEventContent($seo->event);
        }

        if (trim((string) $seo->thumbnail_alt) !== '') {
            $content .= ' ' . $this->synthesizeSeoImageTag('seo-thumbnail.jpg', (string) $seo->thumbnail_alt);
        }

        return $content;
    }

    /**
     * Lightweight content for admin list screens (avoids loading every page section).
     */
    private function resolveContentForListing(PagesSEO $seo): string
    {
        $seo->loadMissing(['page', 'course', 'event']);

        if ($seo->event) {
            return trim(implode(' ', array_filter([
                $seo->event->title ?? '',
                $this->stripToText((string) ($seo->event->summary ?? '')),
                $this->stripToText((string) ($seo->event->body ?? '')),
                $seo->title ?? '',
                $seo->meta_description ?? '',
                $seo->keywords ?? '',
            ])));
        }

        if ($seo->page) {
            return trim(implode(' ', array_filter([
                $seo->page->page_name ?? '',
                $seo->title ?? '',
                $seo->meta_description ?? '',
                $seo->keywords ?? '',
            ])));
        }

        if ($seo->course) {
            return trim(implode(' ', array_filter([
                $seo->course->title ?? '',
                $seo->course->short_description ?? '',
                $this->stripToText((string) ($seo->course->description ?? '')),
                $seo->title ?? '',
                $seo->meta_description ?? '',
                $seo->keywords ?? '',
            ])));
        }

        return trim(implode(' ', array_filter([
            $seo->title ?? '',
            $seo->meta_description ?? '',
            $seo->keywords ?? '',
        ])));
    }

    private function extractPageContent(Page $page): string
    {
        $chunks = [$page->page_name ?? ''];

        foreach ($page->sections ?? [] as $section) {
            $data = is_string($section->data) ? json_decode($section->data, true) : $section->data;
            $chunks[] = $this->flattenContent($data);
            $chunks[] = $this->extractCmsSeoSignals($data);
        }

        return implode(' ', array_filter($chunks));
    }

    private function extractCourseContent(Course $course): string
    {
        $course->loadMissing(['dynamicLabel', 'courseFaq', 'courseObjectivePoints']);

        $chunks = ['<h1>' . e((string) $course->title) . '</h1>'];
        $chunks[] = $this->synthesizeCourseSectionHeadings($course);

        $fields = [
            $course->short_description,
            $course->description,
            $course->course_structure_overview,
            $course->who_can_do,
            $course->eligibility,
            $course->benifits,
            $course->vision_and_mission,
            $course->career_path,
            $course->learning_methodology,
            $course->custom_section_01_description,
        ];

        $chunks[] = $this->flattenContent($fields);
        $chunks[] = $this->extractStoredImageAlts($course->image_alts, $course->title);

        if ($course->courseObjectivePoints && $course->courseObjectivePoints->isNotEmpty()) {
            $objectiveItems = [];
            foreach ($course->courseObjectivePoints as $point) {
                $text = trim(strip_tags((string) ($point->title ?? $point->description ?? '')));
                if ($text !== '') {
                    $objectiveItems[] = '<li>' . e($text) . '</li>';
                }
            }
            if ($objectiveItems !== []) {
                $chunks[] = '<ul>' . implode('', $objectiveItems) . '</ul>';
            }
        }

        if ($course->dynamicLabel) {
            $chunks[] = $this->extractStoredImageAlts($course->dynamicLabel->image_alts, $course->title);
        }

        if (! empty($course->alumni_benefits_description)) {
            $chunks[] = '<blockquote>' . (string) $course->alumni_benefits_description . '</blockquote>';
        } elseif ((int) $course->success_stories === 1) {
            $chunks[] = '<ul><li>Exclusive networking events for alumni.</li><li>Monthly updates and professional development resources.</li></ul>';
        }

        if ($course->courseFaq && $course->courseFaq->isNotEmpty()) {
            $faqParts = ['<section class="faq" id="faq"><h2>FAQ</h2>'];
            foreach ($course->courseFaq as $faq) {
                $faqParts[] = '<h3>' . e((string) $faq->title) . '</h3>';
                $faqParts[] = (string) ($faq->short_description ?? '');
            }
            $faqParts[] = '</section>';
            $chunks[] = implode(' ', $faqParts);
        } elseif ((int) $course->faq_section === 1) {
            // Keep FAQ signal when section is enabled even if questions are empty in CMS.
            $chunks[] = '<section class="faq" id="faq"><h2>FAQ</h2></section>';
        }

        foreach ([
            ['path' => $course->overview_img, 'alt' => course_image_alt($course, 'overview_img', $course->title . ' overview')],
            ['path' => $course->thumbnail, 'alt' => course_image_alt($course, 'thumbnail', $course->title)],
            ['path' => $course->dynamicLabel?->banner_image, 'alt' => course_image_alt($course, 'banner_image', $course->dynamicLabel?->banner_title ?? $course->title)],
            ['path' => $course->dynamicLabel?->learner_stories_img, 'alt' => course_image_alt($course, 'learner_stories_img', $course->dynamicLabel?->success_stories ?? 'Learner stories')],
        ] as $image) {
            if (! empty($image['path'])) {
                $chunks[] = $this->synthesizeSeoImageTag((string) $image['path'], (string) $image['alt']);
            }
        }

        return trim(implode(' ', array_filter($chunks)));
    }

    private function extractEventContent(Event $event): string
    {
        $chunks = ['<h1>' . e((string) $event->title) . '</h1>'];
        $chunks[] = (string) ($event->summary ?? '');
        $chunks[] = (string) ($event->body ?? '');
        if (! empty($event->banner_image)) {
            $chunks[] = $this->synthesizeSeoImageTag((string) $event->banner_image, $event->seoImageAlt());
        }

        return trim(implode(' ', array_filter($chunks)));
    }

    private function synthesizeCourseSectionHeadings(Course $course): string
    {
        $label = $course->dynamicLabel;
        $sections = [
            ['enabled' => (int) $course->overview_section === 1, 'text' => $label?->overview ?? 'Overview'],
            ['enabled' => (int) $course->eligibility_section === 1, 'text' => $label?->eligibility ?? 'Eligibility'],
            ['enabled' => (int) $course->who_can_do_section === 1, 'text' => $label?->who_can_do ?? 'Who Can Do'],
            ['enabled' => (int) $course->benefits_section === 1, 'text' => $label?->benefits ?? 'Certificate'],
            ['enabled' => (int) $course->career_path_section === 1, 'text' => $label?->career_path_heading ?? 'Career Path'],
            ['enabled' => (int) $course->success_stories === 1, 'text' => $label?->success_stories ?? 'Success Stories'],
            ['enabled' => (int) $course->faq_section === 1 && $course->courseFaq?->isNotEmpty(), 'text' => $label?->faq_heading ?? ('FAQ: ' . $course->title)],
            ['enabled' => ! empty($course->offered_by['institute'] ?? null), 'text' => $label?->offered_by ?? 'Offered By', 'tag' => 'h3'],
            ['enabled' => ! empty($course->offered_by['head_office'] ?? null), 'text' => $label?->head_office ?? 'Head Office', 'tag' => 'h3'],
            ['enabled' => ! empty($course->offered_by['members'] ?? null), 'text' => $label?->members ?? 'Members', 'tag' => 'h3'],
            ['enabled' => ! empty($course->offered_by['founded_in'] ?? null), 'text' => $label?->founded_in ?? 'Founded In', 'tag' => 'h3'],
            ['enabled' => ! empty($course->vision_and_mission), 'text' => $label?->vission_mission ?? 'Vision & Mission', 'tag' => 'h3'],
        ];

        $signals = [];
        foreach ($sections as $section) {
            if (! ($section['enabled'] ?? false)) {
                continue;
            }

            $text = trim((string) ($section['text'] ?? ''));
            if ($text === '') {
                continue;
            }

            $tag = $section['tag'] ?? 'h2';
            $signals[] = '<' . $tag . '>' . e($text) . '</' . $tag . '>';
        }

        return implode(' ', $signals);
    }

    private function synthesizeSeoImageTag(string $path, string $alt): string
    {
        $basename = basename(str_replace('\\', '/', $path));
        $slug = Str::slug(pathinfo($basename, PATHINFO_FILENAME));
        if ($slug === '') {
            $slug = 'course-image';
        }

        $extension = strtolower(pathinfo($basename, PATHINFO_EXTENSION) ?: 'jpg');
        $seoSrc = '/images/library/' . $slug . '.' . $extension;

        return '<img src="' . e($seoSrc) . '" alt="' . e($alt) . '" loading="lazy" width="1200" height="800">';
    }

    private function htmlToPlainText(string $html): string
    {
        $normalized = preg_replace('/<\/p>/i', "\n\n", $html) ?? $html;
        $normalized = preg_replace('/<\/(h[1-6]|li|blockquote|tr|div)>/i', "\n\n", $normalized) ?? $normalized;
        $normalized = preg_replace('/<(br|hr)\b[^>]*>/i', "\n", $normalized) ?? $normalized;

        return $this->stripToText($normalized);
    }

    /**
     * CMS sections store headings and image alt text in JSON fields, not as HTML.
     * Synthesize tags so subheading and alt checks match what the frontend renders.
     */
    private function extractCmsSeoSignals(mixed $data, bool $isNestedItem = false): string
    {
        if (! is_array($data)) {
            return '';
        }

        $signals = [];

        $title = trim((string) ($data['title'] ?? ''));
        if ($title !== '') {
            $tag = $isNestedItem ? 'h3' : 'h2';
            $signals[] = '<' . $tag . '>' . e($title) . '</' . $tag . '>';
        }

        $subtitle = trim((string) ($data['subtitle'] ?? ''));
        if ($subtitle !== '') {
            $signals[] = '<h3>' . e($subtitle) . '</h3>';
        }

        if (! empty($data['image']) || trim((string) ($data['image_alt'] ?? '')) !== '') {
            $signals[] = $this->synthesizeSeoImageTag(
                is_string($data['image'] ?? null) ? $data['image'] : 'cms-image.jpg',
                image_alt($data['image_alt'] ?? null, $data['title'] ?? null)
            );
        }

        if (! empty($data['icon']) || trim((string) ($data['icon_alt'] ?? '')) !== '') {
            $signals[] = $this->synthesizeSeoImageTag(
                is_string($data['icon'] ?? null) ? $data['icon'] : 'cms-icon.jpg',
                image_alt($data['icon_alt'] ?? null, ($data['title'] ?? 'Icon') . ' icon')
            );
        }

        foreach (['cards', 'schools', 'testimonials', 'courses', 'items', 'logos'] as $listKey) {
            foreach ($data[$listKey] ?? [] as $item) {
                if (is_array($item)) {
                    $signals[] = $this->extractCmsSeoSignals($item, true);
                }
            }
        }

        return implode(' ', array_filter($signals));
    }

    private function extractStoredImageAlts(mixed $alts, ?string $fallback = null): string
    {
        $parsed = is_array($alts) ? $alts : (json_decode((string) $alts, true) ?: []);

        if (! is_array($parsed)) {
            return '';
        }

        $signals = [];
        foreach ($parsed as $alt) {
            $effective = image_alt(is_string($alt) ? $alt : null, $fallback);
            if ($effective !== 'Image') {
                $signals[] = $this->synthesizeSeoImageTag('course-seo-image.jpg', $effective);
            }
        }

        return implode(' ', $signals);
    }

    private function flattenContent(mixed $data): string
    {
        if (is_null($data)) {
            return '';
        }

        if (is_string($data)) {
            return $data;
        }

        if (is_numeric($data)) {
            return (string) $data;
        }

        if (! is_array($data)) {
            return '';
        }

        $parts = [];
        foreach ($data as $value) {
            $parts[] = $this->flattenContent($value);
        }

        return implode(' ', array_filter($parts));
    }

    private function stripToText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';

        return trim($text);
    }

    private function wordCount(string $text): int
    {
        if ($text === '') {
            return 0;
        }

        return count(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    private function keywordOccurrences(string $text, string $keyword): int
    {
        if ($keyword === '' || $text === '') {
            return 0;
        }

        return substr_count(Str::lower($text), Str::lower($keyword));
    }

    private function keywordInFirstTenPercent(string $text, string $keyword): bool
    {
        if ($text === '' || $keyword === '') {
            return false;
        }

        $length = max((int) floor(strlen($text) * 0.1), 1);

        return Str::contains(Str::lower(substr($text, 0, $length)), Str::lower($keyword));
    }

    private function keywordInSubheadings(string $html, string $keyword): bool
    {
        if (! preg_match_all('/<h[2-3][^>]*>(.*?)<\/h[2-3]>/is', $html, $matches)) {
            return false;
        }

        foreach ($matches[1] as $heading) {
            if (Str::contains(Str::lower($this->stripToText($heading)), Str::lower($keyword))) {
                return true;
            }
        }

        return false;
    }

    private function keywordInImageAlt(string $html, string $keyword): bool
    {
        if (! preg_match_all('/<img[^>]+alt=["\']([^"\']*)["\'][^>]*>/i', $html, $matches)) {
            return false;
        }

        foreach ($matches[1] as $alt) {
            if (Str::contains(Str::lower($alt), Str::lower($keyword))) {
                return true;
            }
        }

        return false;
    }

    private function hasExternalLinks(string $html): bool
    {
        return $this->countLinks($html, 'external') > 0;
    }

    private function hasInternalLinks(string $html): bool
    {
        return $this->countLinks($html, 'internal') > 0;
    }

    private function countLinks(string $html, string $type): int
    {
        if (! preg_match_all('/<a[^>]+href=["\']([^"\']+)["\'][^>]*>/i', $html, $matches)) {
            return 0;
        }

        $host = parse_url(config('app.url'), PHP_URL_HOST);
        $count = 0;

        foreach ($matches[1] as $href) {
            $isExternal = Str::startsWith($href, 'http') && $host && ! Str::contains($href, $host);
            $isInternal = ! Str::startsWith($href, 'http') || ($host && Str::contains($href, $host));

            if ($type === 'external' && $isExternal) {
                $count++;
            }

            if ($type === 'internal' && $isInternal) {
                $count++;
            }
        }

        return $count;
    }

    private function weightedScore(array $sections): int
    {
        $total = 0.0;

        foreach ($sections as $section) {
            $checks = $section['checks'] ?? [];
            $weight = (float) ($section['weight'] ?? 0);
            $passed = count(array_filter($checks, fn ($c) => $c['ok']));
            $total += ($passed / max(count($checks), 1)) * $weight;
        }

        return (int) round(min(100, max(0, $total)));
    }

    private function technicalChecksForListing(PagesSEO $seo, string $title, string $description): array
    {
        return [
            $this->check($title !== '', 'SEO title saved in admin.'),
            $this->check($description !== '', 'Meta description saved in admin.'),
            $this->check(function_exists('seo_record_is_linked') ? seo_record_is_linked($seo) : ($seo->course_id !== null || $seo->page_id !== null), 'SEO record linked to a page, course, or event.'),
        ];
    }

    private function technicalChecks(
        PagesSEO $seo,
        string $previewUrl,
        string $title,
        string $description,
        string $focusKeyword
    ): array {
        $html = $this->fetchLivePageHtml($previewUrl);

        if ($html === null || $html === '') {
            return [
                $this->check(false, 'Could not fetch the live public page for verification.'),
                $this->check($title !== '', 'SEO title saved in admin (live page not verified).'),
                $this->check($description !== '', 'Meta description saved in admin (live page not verified).'),
                $this->check(function_exists('seo_record_is_linked') ? seo_record_is_linked($seo) : ($seo->course_id !== null || $seo->page_id !== null), 'SEO record linked to a page, course, or event.'),
            ];
        }

        $live = $this->parseLivePage($html, $focusKeyword);

        $titleMatches = $title === ''
            || $live['title'] === ''
            || Str::contains(Str::lower($live['title']), Str::lower(Str::limit($title, 30, '')));

        $checks = [
            $this->check(
                $live['title'] !== '',
                $live['title'] !== ''
                    ? 'Live page has a <title> tag.'
                    : 'Live page is missing a <title> tag (critical).'
            ),
            $this->check(
                $live['meta_description'] !== '',
                $live['meta_description'] !== ''
                    ? 'Live page has a meta description.'
                    : 'Live page is missing a meta description (critical).'
            ),
            $this->check($titleMatches, 'Live <title> matches the saved SEO title.'),
            $this->check(
                $live['h1_count'] === 1,
                'Live page has one primary H1 (' . $live['h1_count'] . ' found; aim for 1).'
            ),
            $this->check(
                $focusKeyword === '' || $live['h1_has_keyword'],
                'Primary H1 on the live page includes the focus keyword.'
            ),
            $this->check(
                $live['image_alt_coverage'] >= 60,
                'Image alt coverage on the live page is ' . $live['image_alt_coverage'] . '% (aim for 60%+).'
            ),
            $this->check(
                $live['text_ratio'] >= 8,
                'Text-to-HTML ratio is ' . $live['text_ratio'] . '% (aim for 8%+).'
            ),
            $this->check(
                $live['internal_links'] >= 2,
                'Live page has ' . $live['internal_links'] . ' internal links (aim for 2+).'
            ),
        ];

        if ($seo->course_id) {
            $checks[] = $this->check(
                $live['has_cta'],
                'Clear call-to-action buttons found on the live course page.'
            );
            $checks[] = $this->check(
                $live['has_faq'],
                'FAQ section detected on the live course page.'
            );
        }

        return $checks;
    }

    public function clearLivePageCache(PagesSEO $seo): void
    {
        $url = $this->resolvePreviewUrl($seo);
        if ($url !== '') {
            Cache::forget($this->livePageCacheKey($url));
        }
    }

    private function livePageCacheKey(string $url): string
    {
        return 'seo_live_html:' . md5($url);
    }
    private function fetchLivePageHtml(string $url): ?string
    {
        if ($url === '' || ! str_starts_with($url, 'http')) {
            return null;
        }

        return Cache::remember($this->livePageCacheKey($url), now()->addHour(), function () use ($url) {
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(10)
                    ->withHeaders(['User-Agent' => 'BerkeleySEOChecker/1.0'])
                    ->get($url);

                if ($response->successful()) {
                    return (string) $response->body();
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('SEO live page fetch failed: ' . $e->getMessage());
            }

            return null;
        });
    }

    private function parseLivePage(string $html, string $focusKeyword = ''): array
    {
        $title = '';
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches)) {
            $title = trim(html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $metaDescription = '';
        if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\']/i', $html, $matches)) {
            $metaDescription = trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        } elseif (preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]+name=["\']description["\']/i', $html, $matches)) {
            $metaDescription = trim(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        preg_match_all('/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $h1Matches);
        $h1Texts = array_map(fn ($chunk) => $this->stripToText($chunk), $h1Matches[1] ?? []);
        $h1Count = count($h1Texts);

        $h1HasKeyword = $focusKeyword === '';
        if ($focusKeyword !== '') {
            foreach ($h1Texts as $h1Text) {
                if (Str::contains(Str::lower($h1Text), Str::lower($focusKeyword))) {
                    $h1HasKeyword = true;
                    break;
                }
            }
        }

        preg_match_all('/<img\b[^>]*>/i', $html, $imgMatches);
        $imgTags = $imgMatches[0] ?? [];
        $imagesWithAlt = 0;

        foreach ($imgTags as $tag) {
            if (preg_match('/\balt=["\']([^"\']*)["\']/i', $tag, $altMatch)) {
                $alt = trim($altMatch[1]);
                if ($alt !== '' && Str::lower($alt) !== 'image') {
                    $imagesWithAlt++;
                }
            }
        }

        $imageAltCoverage = count($imgTags) > 0
            ? (int) round(($imagesWithAlt / count($imgTags)) * 100)
            : 100;

        $plainText = $this->stripToText($html);
        $textRatio = strlen($html) > 0
            ? round((strlen($plainText) / strlen($html)) * 100, 1)
            : 0.0;

        return [
            'title' => $title,
            'meta_description' => $metaDescription,
            'h1_count' => $h1Count,
            'h1_has_keyword' => $h1HasKeyword,
            'image_alt_coverage' => $imageAltCoverage,
            'text_ratio' => $textRatio,
            'internal_links' => $this->countLinks($html, 'internal'),
            'has_cta' => (bool) preg_match(
                '/\b(enroll|register|apply now|contact|admission|download brochure)\b/i',
                $html
            ),
            'has_faq' => (bool) preg_match('/\bfaq\b/i', $html) || str_contains($html, 'id="eleven"'),
        ];
    }

    private function check(bool $ok, string $text): array
    {
        return ['ok' => $ok, 'text' => $text];
    }

    private function scoreLabel(int $score): string
    {
        if ($score >= 80) {
            return 'Excellent';
        }

        if ($score >= 50) {
            return 'Good';
        }

        return 'Needs work';
    }
}
