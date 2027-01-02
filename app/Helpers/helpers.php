<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Category;
use App\Models\Page;
use App\Models\Role;

if (!function_exists('get_page_faqs')) {
    function get_page_faqs(Request $request)
    {
        $currentUrl = trim($request->path(), '/');
        if ($currentUrl === '') {
            $homeId = \App\Models\SiteSettings::value('home');

            return $homeId ? Page::with(['faqs', 'sections'])->find($homeId) : collect();
        }
        $pageSlug = basename($currentUrl);
        $page = Page::query()
            ->where(function ($q) use ($pageSlug, $currentUrl) {
                $q->where('url', $pageSlug)->orWhere('url', $currentUrl);
            })
            ->with(['faqs', 'sections'])
            ->first();
        return $page ? $page : collect();
    }
}

if (!function_exists('getFooterCategories')) {
    function getFooterCategories()
    {
        return Category::where('footer', 1)->get();
    }
}

function getYouTubeVideoID($url) {
    preg_match("/(?:https?:\/\/)?(?:www\.)?(?:youtube\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^\"\n\s]+)/", $url, $matches);
    return $matches[1] ?? null;
}

if (!function_exists('section_color')) {
    function section_color(mixed $value, string $default = 'transparent'): string
    {
        $color = trim((string) $value);

        return $color !== '' ? $color : $default;
    }
}

if (!function_exists('section_bg_color')) {
    /** Section-level backgrounds: only fill in when empty; keeps intentional black/dark colors. */
    function section_bg_color(mixed $value, string $default = 'transparent'): string
    {
        return section_color($value, $default);
    }
}

if (!function_exists('banner_bg_color')) {
    /** Banner left panel: restore dark/black default when admin value is empty or white. */
    function banner_bg_color(mixed $value, string $default = '#000000'): string
    {
        $color = strtolower(trim((string) $value));

        if ($color === '' || $color === 'transparent' || in_array($color, ['#ffffff', '#fff', 'white'], true)) {
            return $default;
        }

        return (string) $value;
    }
}

if (!function_exists('card_bg_color')) {
    /**
     * Card backgrounds only. Cards without images that were saved as #000000 by the
     * transparent-checkbox bug should fall back to white instead of solid black.
     */
    function card_bg_color(mixed $value, bool $hasImage, string $defaultWhenEmpty = '#ffffff'): string
    {
        $color = strtolower(trim((string) $value));

        if ($color === '') {
            return $hasImage ? 'transparent' : $defaultWhenEmpty;
        }

        if (! $hasImage && in_array($color, ['#000000', '#000', 'black'], true)) {
            return $defaultWhenEmpty;
        }

        return (string) $value;
    }
}

if (!function_exists('normalize_section_background_value')) {
    function normalize_section_background_value(mixed $value, string $emptyDefault = ''): string
    {
        $color = trim((string) $value);

        return $color === '' ? $emptyDefault : $color;
    }
}

if (!function_exists('normalize_section_backgrounds')) {
    function normalize_section_backgrounds(array $section): array
    {
        foreach (['background', 'background_color', 'content_background', 'card_background', 'border_color', 'content_border_color', 'card_border_color', 'card_hover_background', 'card_hover_border_color'] as $field) {
            if (! array_key_exists($field, $section)) {
                continue;
            }

            $default = in_array($field, ['card_background', 'card_hover_background'], true) ? '#ffffff' : '';
            $section[$field] = normalize_section_background_value($section[$field], $default);
        }

        if (! empty($section['cards']) && is_array($section['cards'])) {
            foreach ($section['cards'] as $index => $card) {
                if (! is_array($card) || ! array_key_exists('background', $card)) {
                    continue;
                }

                $section['cards'][$index]['background'] = normalize_section_background_value($card['background'], '#ffffff');
            }
        }

        return $section;
    }
}

if (!function_exists('section_type_aliases')) {
    function section_type_aliases(): array
    {
        return [
            'hero-banner' => 'hero-banner',
            'banner-section' => 'banner',
            'banner' => 'banner',
            'school-category' => 'school-category',
            'category' => 'category',
            'grid-cards' => 'grid-cards',
            'overlay-cards' => 'overlay-cards',
            'title-section' => 'title-section',
            'media-section' => 'media-section',
            'image-+-text-2-column-card' => 'media-section',
            'image-text-2-column-card' => 'media-section',
            'image-plus-text-2-column-card' => 'media-section',
            'cards' => 'cards',
            'clients' => 'clients',
            'list-section' => 'list',
            'list' => 'list',
            'programmes' => 'programmes',
            'contact-us' => 'contactus',
            'contactus' => 'contactus',
            'separator' => 'separator',
            'separator-section' => 'separator',
            'certificate' => 'certificate',
            'certificate-section' => 'certificate',
            'filter-courses' => 'filter-courses',
            'filter-courses-section' => 'filter-courses',
            'career' => 'career',
            'career-section' => 'career',
            'search-bar' => 'search-bar',
            'search-section' => 'search-section',
            'course-agendas' => 'course-agendas',
            'agenda' => 'course-agendas',
            'agendas' => 'course-agendas',
            'training-calendar' => 'course-agendas',
            'testimonials' => 'testimonials',
            'content' => 'content',
            'instructors' => 'instructors',
            'event-cards' => 'event-cards',
            'event-card' => 'event-cards',
            'events-cards' => 'event-cards',
            'event-list' => 'event-cards',
            'event-speakers' => 'event-speakers',
            'speakers' => 'event-speakers',
            'speakers-members' => 'event-speakers',
            'event-speaker-directory' => 'event-speaker-directory',
            'all-speakers' => 'event-speaker-directory',
            'event-company-directory' => 'event-company-directory',
            'all-companies' => 'event-company-directory',
            'event-packages' => 'event-packages',
            'event-package-cards' => 'event-packages',
            'sponsorship-packages' => 'event-packages',
            'event-memberships' => 'event-memberships',
            'event-membership-cards' => 'event-memberships',
            'event-ticket-types' => 'event-ticket-types',
            'event-ticket-type-cards' => 'event-ticket-types',
            'event-testimonials' => 'event-testimonials',
            'event-testimonial-cards' => 'event-testimonials',
            'topic-cards' => 'topic-cards',
            'topic-card' => 'topic-cards',
            'topics' => 'topic-cards',
            'event-topics' => 'topic-cards',
            'faq' => 'faq',
            'faqs' => 'faq',
            'faq-section' => 'faq',
            'journal-search' => 'journal-search',
            'journal-search-card' => 'journal-search',
            'search-articles' => 'journal-search',
            'journal-cards' => 'journal-cards',
            'journal-card' => 'journal-cards',
            'journals' => 'journal-cards',
            'journal-news' => 'journal-news',
            'journal-news-cards' => 'journal-news',
            'journal-login' => 'journal-login',
            'journal-login-form' => 'journal-login',
            'journal-register' => 'journal-register',
            'journal-register-form' => 'journal-register',
            'journal-contact' => 'journal-contact',
            'journal-contact-form' => 'journal-contact',
            'journal-publish' => 'journal-publish',
            'journal-publish-form' => 'journal-publish',
            'journal-subscriptions' => 'journal-subscriptions',
            'journal-subscription-cards' => 'journal-subscriptions',
            'journal-publishing-packages' => 'journal-publishing-packages',
            'journal-publishing-package-cards' => 'journal-publishing-packages',
            'journal-packages' => 'journal-publishing-packages',
            'journal-issue-cards' => 'journal-issue-cards',
            'journal-issues' => 'journal-issue-cards',
            'journal-issue-list' => 'journal-issue-cards',
            'journal-issue-search' => 'journal-issue-search',
            'journal-issues-search' => 'journal-issue-search',
            'search-issues' => 'journal-issue-search',
        ];
    }
}

if (!function_exists('display_person_name')) {
    /** Capitalise the first letter of each word when a name has 2 or 3 words. */
    function display_person_name(?string $name): string
    {
        $name = trim((string) $name);
        if ($name === '') {
            return '';
        }
        $parts = preg_split('/\s+/', $name) ?: [];
        if (count($parts) < 2 || count($parts) > 3) {
            return $name;
        }

        return implode(' ', array_map(static function ($part) {
            $part = (string) $part;
            if ($part === '') {
                return $part;
            }

            return mb_strtoupper(mb_substr($part, 0, 1)) . mb_substr($part, 1);
        }, $parts));
    }
}

if (!function_exists('normalize_section_type_key')) {
    /** Map admin labels (e.g. "Hero Banner", "Banner Section") to frontend/editor keys. */
    function normalize_section_type_key(?string $sectionType): ?string
    {
        if ($sectionType === null || trim($sectionType) === '') {
            return null;
        }

        $normalized = strtolower(str_replace(['_', ' '], '-', trim($sectionType)));
        $aliases = section_type_aliases();

        return $aliases[$normalized] ?? $normalized;
    }
}

if (!function_exists('media_url')) {
    function media_url(mixed $path): ?string
    {
        if (is_array($path)) {
            $path = $path['path'] ?? $path['url'] ?? $path['image'] ?? ($path[0] ?? null);
        }

        if (!is_string($path) || $path === '' || $path === 'null') {
            return null;
        }

        $path = str_replace(
            [
                'https://eduberkeley.com/public/',
                'http://eduberkeley.com/public/',
                'https://eduberkeley.com/',
                'http://eduberkeley.com/',
            ],
            '',
            $path
        );

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $path = ltrim($path, '/');

        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($path, 'admin/courses/')) {
            $path = 'images/courses/' . substr($path, strlen('admin/courses/'));
        }
        if (function_exists('prefer_compressed_library_relative')) {
            if (! str_starts_with($path, 'images/') && ! str_starts_with($path, 'frontend/') && ! str_starts_with($path, 'admin/')) {
                $path = prefer_compressed_library_relative('images/library/' . $path);
            } else {
                $path = prefer_compressed_library_relative($path);
            }
        }
        // Hostinger git-clean drops untracked course uploads. Put the backup copy
        // back before the page emits the URL, including files over 200 KB.
        if (function_exists('restore_public_upload_if_missing')) {
            $restoreRel = $path;
            if (! str_starts_with($restoreRel, 'images/') && ! str_starts_with($restoreRel, 'frontend/') && ! str_starts_with($restoreRel, 'admin/')) {
                $restoreRel = 'images/library/' . $restoreRel;
            }
            restore_public_upload_if_missing($restoreRel);
        }
        $encoded = implode('/', array_map(static function (string $part): string {
            return rawurlencode(rawurldecode($part));
        }, explode('/', $path)));

        if (str_starts_with($path, 'admin/')) {
            return media_url_with_mtime($encoded, $path);
        }

        if (str_starts_with($path, 'images/') || str_starts_with($path, 'frontend/')) {
            return media_url_with_mtime($encoded, $path);
        }

        return media_url_with_mtime('images/library/' . $encoded, 'images/library/' . $path);
    }
}

if (! function_exists('cms_banner_image_url')) {
    /**
     * Resolve a CMS banner/hero image from section data, including JSON stored as a string.
     */
    function cms_banner_image_url(mixed $section): ?string
    {
        $data = [];
        if (is_object($section)) {
            $data = $section->data ?? [];
        } elseif (is_array($section)) {
            $data = $section['data'] ?? $section;
        }

        if (is_string($data)) {
            $decoded = json_decode($data, true);
            $data = is_array($decoded) ? $decoded : [];
        }
        if ($data instanceof \Illuminate\Support\Collection) {
            $data = $data->all();
        }
        if (! is_array($data)) {
            return null;
        }

        $image = $data['image'] ?? $data['banner_image'] ?? $data['background_image'] ?? null;

        return media_url($image);
    }
}

if (! function_exists('media_url_with_mtime')) {
    /**
     * Append ?v=filemtime so Hostinger CDN (max-age + immutable) cannot keep an
     * overwritten image at the same path for a week.
     */
    function media_url_with_mtime(string $encodedRel, string $diskRel): string
    {
        $url = asset($encodedRel);
        $diskRel = ltrim(str_replace('\\', '/', $diskRel), '/');
        if ($diskRel === '' || str_contains($diskRel, '..')) {
            return $url;
        }
        $absolute = public_path($diskRel);
        if (is_file($absolute)) {
            $mtime = (int) (@filemtime($absolute) ?: 0);
            if ($mtime > 0) {
                $url .= (str_contains($url, '?') ? '&' : '?') . 'v=' . $mtime;
            }
        }

        return $url;
    }
}

if (! function_exists('course_banner_is_seo_image')) {
    /**
     * SEO / social images live in images/seo and must not be used as the course hero.
     */
    function course_banner_is_seo_image(mixed $path): bool
    {
        $rel = function_exists('normalize_public_media_relative_path')
            ? normalize_public_media_relative_path($path)
            : ltrim(str_replace('\\', '/', (string) $path), '/');
        if (! is_string($rel) || $rel === '') {
            return false;
        }

        return str_starts_with(strtolower($rel), 'images/seo/');
    }
}

if (! function_exists('course_banner_should_prefer_seo_thumbnail')) {
    /**
     * SEO Thumbnail is for social/meta tags only. It must not replace the course banner.
     */
    function course_banner_should_prefer_seo_thumbnail(?string $bannerRel, ?string $seoRel, mixed $course): bool
    {
        return false;
    }
}

if (! function_exists('course_banner_media_url')) {
    /**
     * Course hero banner URL — same file admin expects (no WebP swap), with mtime
     * cache-bust. The SEO thumbnail is never used as the banner.
     */
    function course_banner_media_url(mixed $path, mixed $course = null): ?string
    {
        if (course_banner_is_seo_image($path)) {
            return null;
        }

        restore_public_upload_if_missing($path);

        $rel = normalize_public_media_relative_path($path);
        if ($rel === null || course_banner_is_seo_image($rel)) {
            return null;
        }

        if (! local_media_exists($rel)) {
            $alternate = resolve_course_media_alternate($rel);
            if ($alternate === null) {
                return null;
            }
            restore_public_upload_if_missing($alternate);
            $rel = ltrim(str_replace('\\', '/', $alternate), '/');
            if (course_banner_is_seo_image($rel)) {
                return null;
            }
        }

        // Do not prefer_compressed / WebP here — that is why admin JPG/PNG thumbnails
        // looked updated while the live banner kept an older sibling derivative.
        $encoded = implode('/', array_map(static function (string $part): string {
            return rawurlencode(rawurldecode($part));
        }, explode('/', $rel)));

        return media_url_with_mtime($encoded, $rel);
    }
}

if (! function_exists('public_course_upload_dir')) {
    function public_course_upload_dir(?string $subdir = null): string
    {
        $rel = 'images/courses';
        if (is_string($subdir) && trim($subdir, '/') !== '') {
            $rel .= '/' . trim(str_replace('\\', '/', $subdir), '/');
        }
        $dir = public_path($rel);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $dir;
    }
}

if (! function_exists('public_course_upload_rel')) {
    function public_course_upload_rel(string $fileName, ?string $subdir = null): string
    {
        $fileName = ltrim(str_replace('\\', '/', $fileName), '/');
        $sub = is_string($subdir) && trim($subdir, '/') !== ''
            ? trim(str_replace('\\', '/', $subdir), '/') . '/'
            : '';

        return '/images/courses/' . $sub . $fileName;
    }
}

if (! function_exists('media_derivative_is_fresh')) {
    /**
     * True when the derivative exists and is not older than the source raster.
     * Stale WebP/AVIF siblings are why admin thumbnails (original) can look updated
     * while the live course banner still shows an older compressed file.
     */
    function media_derivative_is_fresh(string $sourceRel, string $derivativeRel): bool
    {
        $sourceRel = ltrim(str_replace('\\', '/', $sourceRel), '/');
        $derivativeRel = ltrim(str_replace('\\', '/', $derivativeRel), '/');
        if ($sourceRel === '' || $derivativeRel === '' || str_contains($derivativeRel, '..')) {
            return false;
        }

        $derAbs = public_path($derivativeRel);
        if (! is_file($derAbs) || (@filesize($derAbs) ?: 0) <= 0) {
            return false;
        }

        $srcAbs = public_path($sourceRel);
        if (! is_file($srcAbs)) {
            // Source missing — keep serving the derivative if it is the only copy.
            return true;
        }

        $srcMtime = (int) (@filemtime($srcAbs) ?: 0);
        $derMtime = (int) (@filemtime($derAbs) ?: 0);

        return $srcMtime <= 0 || $derMtime >= $srcMtime;
    }
}

if (! function_exists('prefer_compressed_library_relative')) {
    function prefer_compressed_library_relative(string $rel): string
    {
        $rel = ltrim(str_replace('\\', '/', $rel), '/');
        $ext = strtolower((string) pathinfo($rel, PATHINFO_EXTENSION));
        if (in_array($ext, ['webp', 'avif', 'svg', ''], true)) {
            return $rel;
        }
        $dir = str_replace('\\', '/', (string) dirname($rel));
        $stem = (string) pathinfo($rel, PATHINFO_FILENAME);
        if ($stem === '') {
            return $rel;
        }
        $candidates = [];
        foreach (['webp', 'avif'] as $next) {
            if ($dir !== '.' && $dir !== '') {
                $candidates[] = $dir . '/' . $stem . '.' . $next;
            }
            $candidates[] = 'images/library/' . $stem . '.' . $next;
        }
        foreach (array_unique($candidates) as $cand) {
            if (media_derivative_is_fresh($rel, $cand)) {
                return $cand;
            }
        }

        return $rel;
    }
}

if (! function_exists('refresh_public_image_derivatives')) {
    /** Drop stale WebP/variants for a public relative path and rebuild from the current file. */
    function refresh_public_image_derivatives(mixed $path): void
    {
        $rel = normalize_public_media_relative_path($path);
        if ($rel === null) {
            return;
        }

        $abs = public_path($rel);
        if (! is_file($abs)) {
            return;
        }

        try {
            app(\App\Services\ImageOptimizationService::class)->refreshDerivatives($abs);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Image derivative refresh skipped: ' . $e->getMessage());
        }
    }
}

if (!function_exists('normalize_public_media_relative_path')) {
    function normalize_public_media_relative_path(mixed $path): ?string
    {
        if (is_array($path)) {
            $path = $path['path'] ?? $path['url'] ?? $path['image'] ?? ($path[0] ?? null);
        }

        if (! is_string($path) || trim($path) === '' || $path === 'null') {
            return null;
        }

        $path = str_replace('\\', '/', trim($path));

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $host = parse_url($path, PHP_URL_HOST);
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

            if ($host && $appHost && ! in_array($host, [$appHost, 'www.' . $appHost, 'berkeleyschool.org', 'www.berkeleyschool.org', 'eduberkeley.com', 'www.eduberkeley.com'], true)) {
                return null;
            }

            $path = ltrim((string) parse_url($path, PHP_URL_PATH), '/');
        }

        $path = str_replace(
            [
                'https://eduberkeley.com/public/',
                'http://eduberkeley.com/public/',
                'https://eduberkeley.com/',
                'http://eduberkeley.com/',
                'https://berkeleyschool.org/public/',
                'http://berkeleyschool.org/public/',
                'https://berkeleyschool.org/',
                'http://berkeleyschool.org/',
            ],
            '',
            $path
        );

        $path = rawurldecode(ltrim($path, '/'));

        if (str_starts_with($path, 'public/')) {
            $path = substr($path, 7);
        }

        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        if (str_starts_with($path, 'images/') || str_starts_with($path, 'frontend/') || str_starts_with($path, 'admin/')) {
            return $path;
        }

        return 'images/library/' . $path;
    }
}

if (!function_exists('restore_public_upload_if_missing')) {
    function restore_public_upload_if_missing(mixed $path): bool
    {
        $relative = normalize_public_media_relative_path($path);

        if ($relative === null) {
            return false;
        }

        if (function_exists('is_media_deleted_path') && is_media_deleted_path($relative)) {
            return false;
        }

        $dest = public_path($relative);

        if (is_file($dest)) {
            return true;
        }

        $src = persistent_uploads_root() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

        if (! is_file($src) && str_starts_with($relative, 'images/courses/')) {
            $legacy = 'admin/courses/' . substr($relative, strlen('images/courses/'));
            $legacySrc = persistent_uploads_root() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $legacy);
            if (is_file($legacySrc)) {
                $src = $legacySrc;
            } elseif (is_file(public_path($legacy))) {
                $src = public_path($legacy);
            }
        }
        if (! is_file($src) && str_starts_with($relative, 'admin/courses/')) {
            $moved = 'images/courses/' . substr($relative, strlen('admin/courses/'));
            $movedSrc = persistent_uploads_root() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $moved);
            if (is_file(public_path($moved))) {
                $src = public_path($moved);
            } elseif (is_file($movedSrc)) {
                $src = $movedSrc;
            }
        }

        if (! is_file($src)) {
            return false;
        }

        $parent = dirname($dest);

        if (! is_dir($parent) && ! @mkdir($parent, 0755, true) && ! is_dir($parent)) {
            return false;
        }

        if (! @copy($src, $dest) || ! is_file($dest)) {
            return false;
        }

        // The live file was missing, so this backup is the only copy. Restore it
        // even when it is over 200 KB, then shrink it so the next deploy backup stays small.
        shrink_restored_public_image($relative);

        return is_file($dest);
    }
}

if (! function_exists('shrink_restored_public_image')) {
    /** Compress one restored image that is still over the display cap, then refresh the backup. */
    function shrink_restored_public_image(string $relative): void
    {
        $relative = ltrim(str_replace('\\', '/', $relative), '/');
        $abs = public_path($relative);
        if (! is_file($abs)) {
            return;
        }

        $ext = strtolower((string) pathinfo($abs, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return;
        }

        if ((int) (@filesize($abs) ?: 0) <= 190 * 1024) {
            return;
        }

        try {
            app(\App\Services\ImageOptimizationService::class)->optimizeExistingPath($abs);
        } catch (\Throwable $e) {
            // Keep the restored original visible even if compress fails.
        }

        if (function_exists('remember_public_upload') && is_file($abs)) {
            remember_public_upload($relative);
        }
    }
}

if (!function_exists('count_flat_files')) {
    function count_flat_files(string $dir): int
    {
        if (! is_dir($dir)) {
            return 0;
        }

        $handle = @opendir($dir);

        if ($handle === false) {
            return 0;
        }

        $count = 0;

        while (($entry = readdir($handle)) !== false) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            if (is_file($dir . DIRECTORY_SEPARATOR . $entry)) {
                $count++;
            }
        }

        closedir($handle);

        return $count;
    }
}

if (!function_exists('local_media_exists')) {
    function local_media_exists(mixed $path): bool
    {
        if (is_array($path)) {
            $path = $path['path'] ?? $path['url'] ?? $path['image'] ?? ($path[0] ?? null);
        }

        if (! is_string($path) || trim($path) === '' || $path === 'null') {
            return false;
        }

        $raw = str_replace('\\', '/', trim($path));

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            $host = parse_url($raw, PHP_URL_HOST);
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

            if ($host && $appHost && ! in_array($host, [$appHost, 'www.' . $appHost, 'berkeleyschool.org', 'www.berkeleyschool.org', 'eduberkeley.com', 'www.eduberkeley.com'], true)) {
                return true;
            }
        }

        $relative = normalize_public_media_relative_path($path);

        if ($relative === null) {
            return false;
        }

        if (is_file(public_path($relative))) {
            return true;
        }
        if (str_starts_with($relative, 'images/courses/')) {
            $legacy = 'admin/courses/' . substr($relative, strlen('images/courses/'));
            if (is_file(public_path($legacy))) {
                return true;
            }
        }
        if (str_starts_with($relative, 'admin/courses/')) {
            $moved = 'images/courses/' . substr($relative, strlen('admin/courses/'));
            if (is_file(public_path($moved))) {
                return true;
            }
        }

        return restore_public_upload_if_missing($relative);
    }
}

if (!function_exists('persistent_uploads_root')) {
    function persistent_uploads_root(): string
    {
        $configured = env('PERSISTENT_UPLOADS_PATH');
        if (is_string($configured) && trim($configured) !== '') {
            return rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $configured), DIRECTORY_SEPARATOR);
        }

        $outside = dirname(base_path()) . DIRECTORY_SEPARATOR . 'persistent-uploads';

        if (is_dir($outside) || (@mkdir($outside, 0755, true) && is_dir($outside))) {
            if (is_writable($outside)) {
                return $outside;
            }
        }

        return storage_path('app/preserved-public-uploads');
    }
}

if (!function_exists('persistent_upload_dirs')) {
    function persistent_upload_dirs(): array
    {
        return [
            'admin/courses',
            'images/courses',
            'images/profiles',
            'uploads/profiles',
            'images/library',
            'images/clients',
            'images',
        ];
    }
}

if (!function_exists('copy_directory_contents')) {
    function copy_directory_contents(string $from, string $to, bool $overwrite = false): void
    {
        if (! is_dir($from)) {
            return;
        }

        if (! is_dir($to) && ! @mkdir($to, 0755, true) && ! is_dir($to)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($from, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $target = $to . DIRECTORY_SEPARATOR . $iterator->getSubPathName();

            if ($item->isDir()) {
                if (! is_dir($target)) {
                    @mkdir($target, 0755, true);
                }
                continue;
            }

            $parent = dirname($target);
            if (! is_dir($parent)) {
                @mkdir($parent, 0755, true);
            }

            $relTarget = ltrim(str_replace('\\', '/', (string) $iterator->getSubPathName()), '/');
            // Prefix with the destination folder name under public when possible.
            if (function_exists('is_media_deleted_path')) {
                $publicRoot = rtrim(str_replace('\\', '/', public_path()), '/');
                $targetNorm = str_replace('\\', '/', $target);
                if (str_starts_with($targetNorm, $publicRoot . '/')) {
                    $relTarget = ltrim(substr($targetNorm, strlen($publicRoot)), '/');
                }
                if (is_media_deleted_path($relTarget)) {
                    continue;
                }
            }

            if (is_file($target)) {
                if (! $overwrite) {
                    $srcSize = (int) $item->getSize();
                    $dstSize = (int) (@filesize($target) ?: 0);
                    // If the backup is smaller, re-apply it (undo a bad re-inflate).
                    if ($srcSize > 0 && $dstSize > 0 && $srcSize < $dstSize) {
                        @copy($item->getPathname(), $target);
                        $srcMtime = (int) (@filemtime($item->getPathname()) ?: 0);
                        if ($srcMtime > 0) {
                            @touch($target, $srcMtime, $srcMtime);
                        }
                    }
                    // Never let a larger backup resurrect over a smaller live file.
                    continue;
                }
                if ((int) $item->getSize() === (int) @filesize($target)) {
                    continue;
                }
            }
            // Missing on public: restore the backup even when it is over 200 KB.
            // Skipping those files is what made re-uploaded images vanish after deploy.
            // shrink_restored_public_image() runs after the copy when a page asks for the file.

            @copy($item->getPathname(), $target);
            $srcMtime = (int) (@filemtime($item->getPathname()) ?: 0);
            if ($srcMtime > 0 && is_file($target)) {
                @touch($target, $srcMtime, $srcMtime);
            }
        }
    }
}

if (!function_exists('media_deleted_paths_file')) {
    function media_deleted_paths_file(): string
    {
        return storage_path('app/media-deleted-paths.json');
    }
}

if (!function_exists('media_deleted_path_set')) {
    /**
     * @param  array<string, true>|null  $replace  Pass a map to replace the in-request cache after writes.
     * @return array<string, true> lowercase relative path => true
     */
    function media_deleted_path_set(?array $replace = null): array
    {
        static $cache = null;
        if (is_array($replace)) {
            $cache = $replace;

            return $cache;
        }
        if (is_array($cache)) {
            return $cache;
        }
        $path = media_deleted_paths_file();
        $decoded = is_file($path) ? json_decode((string) @file_get_contents($path), true) : null;
        $cache = [];
        if (is_array($decoded)) {
            foreach ($decoded as $rel) {
                $rel = strtolower(ltrim(str_replace('\\', '/', (string) $rel), '/'));
                if ($rel !== '') {
                    $cache[$rel] = true;
                }
            }
        }

        return $cache;
    }
}

if (!function_exists('is_media_deleted_path')) {
    function is_media_deleted_path(?string $relativePath): bool
    {
        $rel = ltrim(str_replace('\\', '/', (string) $relativePath), '/');
        if ($rel === '') {
            return false;
        }

        return isset(media_deleted_path_set()[strtolower($rel)]);
    }
}

if (!function_exists('remember_media_deleted_paths')) {
    /** @param  array<int, string>  $rels */
    function remember_media_deleted_paths(array $rels): void
    {
        $set = media_deleted_path_set();
        $changed = false;
        foreach ($rels as $rel) {
            $rel = strtolower(ltrim(str_replace('\\', '/', (string) $rel), '/'));
            if ($rel === '' || isset($set[$rel])) {
                continue;
            }
            $set[$rel] = true;
            $changed = true;
        }
        if (! $changed) {
            return;
        }
        $path = media_deleted_paths_file();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @file_put_contents($path, json_encode(array_keys($set)));
        media_deleted_path_set($set);
    }
}

if (!function_exists('forget_public_upload')) {
    /** Hard-delete a public image and its persistent backup so Media delete and Git deploys cannot resurrect it. */
    function forget_public_upload(?string $relativePath): bool
    {
        $relative = function_exists('normalize_public_media_relative_path')
            ? normalize_public_media_relative_path($relativePath)
            : ltrim(str_replace('\\', '/', (string) $relativePath), '/');

        if (! is_string($relative) || $relative === '' || str_contains($relative, '..')) {
            return false;
        }

        $base = strtolower(basename($relative));
        if (in_array($base, ['user.png', '.gitkeep', ''], true)) {
            return false;
        }

        $rels = [$relative];
        if (str_starts_with($relative, 'images/courses/')) {
            $rels[] = 'admin/courses/' . substr($relative, strlen('images/courses/'));
        }

        $stem = pathinfo($relative, PATHINFO_FILENAME);
        $dir = str_replace('\\', '/', dirname($relative));
        $dir = $dir === '.' ? '' : $dir . '/';
        $ext = strtolower((string) pathinfo($relative, PATHINFO_EXTENSION));
        foreach (['thumb', 'card', 'banner'] as $variant) {
            $rels[] = $dir . $stem . '-' . $variant . '.' . $ext;
        }
        if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            $rels[] = $dir . $stem . '.webp';
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $altExt) {
                $rels[] = $dir . $stem . '.' . $altExt;
            }
        }

        $rels = array_values(array_unique($rels));
        // Tombstone first so any concurrent restore cannot bring the file back.
        if (function_exists('remember_media_deleted_paths')) {
            remember_media_deleted_paths($rels);
        }

        $deleted = false;
        $persistentRoot = persistent_uploads_root() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR;
        foreach ($rels as $rel) {
            $public = public_path($rel);
            if (is_file($public) && @unlink($public)) {
                $deleted = true;
            }
            $backup = $persistentRoot . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (is_file($backup) && @unlink($backup)) {
                $deleted = true;
            }
        }

        return $deleted;
    }
}

if (!function_exists('remember_public_upload')) {
    function remember_public_upload(?string $relativePath): void
    {
        $relativePath = ltrim(str_replace('\\', '/', (string) $relativePath), '/');

        if ($relativePath === '' || str_contains($relativePath, '..')) {
            return;
        }

        $source = public_path($relativePath);

        if (! is_file($source)) {
            return;
        }

        $destination = persistent_uploads_root() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        $parent = dirname($destination);

        if (! is_dir($parent) && ! @mkdir($parent, 0755, true) && ! is_dir($parent)) {
            return;
        }

        @copy($source, $destination);
    }
}

if (!function_exists('persist_moved_upload')) {
    function persist_moved_upload(string $destinationPath, string $fileName): void
    {
        $publicRoot = rtrim(str_replace('\\', '/', public_path()), '/');
        $dest = rtrim(str_replace('\\', '/', $destinationPath), '/');

        if ($publicRoot === '' || ! str_starts_with($dest, $publicRoot)) {
            return;
        }

        $relative = ltrim(substr($dest, strlen($publicRoot)) . '/' . $fileName, '/');
        remember_public_upload($relative);
    }
}

if (!function_exists('lms_image_upload_max_kb')) {
    /** Max image upload size in kilobytes (Laravel `max:` rule unit). */
    function lms_image_upload_max_kb(): int
    {
        return 200;
    }
}

if (!function_exists('lms_profile_image_max_kb')) {
    /** Profile photo cap for all users (Laravel `max:` rule unit). */
    function lms_profile_image_max_kb(): int
    {
        return 300;
    }
}

if (!function_exists('lms_profile_image_max_bytes')) {
    function lms_profile_image_max_bytes(): int
    {
        return lms_profile_image_max_kb() * 1024;
    }
}

if (!function_exists('lms_profile_image_upload_rule')) {
    function lms_profile_image_upload_rule(string $required = 'nullable'): string
    {
        return $required . '|file|image|mimes:jpeg,png,jpg,gif,webp|max:' . lms_profile_image_max_kb();
    }
}

if (!function_exists('lms_image_upload_max_bytes')) {
    function lms_image_upload_max_bytes(): int
    {
        return lms_image_upload_max_kb() * 1024;
    }
}

if (!function_exists('lms_image_upload_rule')) {
    /**
     * Shared image upload validation rule (300 KB cap).
     */
    function lms_image_upload_rule(string $required = 'nullable', bool $allowSvg = true): string
    {
        $mimes = $allowSvg
            ? 'jpg,jpeg,png,gif,webp,svg'
            : 'jpg,jpeg,png,gif,webp';

        return $required . '|file|mimes:' . $mimes . '|max:' . lms_image_upload_max_kb();
    }
}

if (!function_exists('assert_image_upload_size')) {
    /**
     * Reject oversized image uploads early (covers paths that skip FormRequest rules).
     *
     * @param  \Illuminate\Http\UploadedFile|mixed  $file
     */
    function assert_image_upload_size($file, ?int $maxKb = null): void
    {
        if (! $file || ! is_object($file) || ! method_exists($file, 'getSize')) {
            return;
        }

        $name = method_exists($file, 'getClientOriginalName')
            ? (string) $file->getClientOriginalName()
            : (method_exists($file, 'getFilename') ? (string) $file->getFilename() : '');
        $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        if (method_exists($file, 'getClientOriginalExtension') && $ext === '') {
            $ext = strtolower((string) $file->getClientOriginalExtension());
        }
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'heic', 'heif'], true)) {
            return;
        }

        $size = (int) $file->getSize();
        $limitKb = $maxKb ?: lms_image_upload_max_kb();
        if ($size > ($limitKb * 1024)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'image' => 'Image must be ' . $limitKb . ' KB or smaller. Compress or resize, then upload again.',
            ]);
        }
    }
}

if (!function_exists('public_upload_move')) {
    function public_upload_move($file, string $destinationPath, string $fileName, ?int $maxKb = null): void
    {
        assert_image_upload_size($file, $maxKb);

        if (! is_dir($destinationPath)) {
            @mkdir($destinationPath, 0755, true);
        }

        $file->move($destinationPath, $fileName);
        persist_moved_upload($destinationPath, $fileName);

        // Compress + WebP/variants when GD is available (never deletes the original path).
        try {
            $absolute = rtrim($destinationPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $fileName;
            app(\App\Services\ImageOptimizationService::class)->optimizeExistingPath($absolute);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Upload image optimize skipped: ' . $e->getMessage());
        }

        // Persist the compressed bytes. The first copy can still be the larger upload,
        // and a later deploy restore must not depend on that larger backup.
        persist_moved_upload($destinationPath, $fileName);
    }
}

if (!function_exists('optimized_image_tag')) {
    /**
     * Responsive <picture> with WebP when available + lazy-load by default.
     */
    function optimized_image_tag(?string $src, string $alt = '', array $attrs = []): string
    {
        $src = trim((string) $src);
        if ($src === '') {
            return '';
        }

        $rel = str_starts_with($src, 'http') ? null : ltrim(str_replace('\\', '/', (string) parse_url($src, PHP_URL_PATH) ?: $src), '/');
        if (is_string($rel) && function_exists('prefer_compressed_library_relative')) {
            $rel = prefer_compressed_library_relative($rel);
        }
        $webp = $rel ? app(\App\Services\ImageOptimizationService::class)->webpUrl($rel) : null;
        // Keep a raster fallback URL (compressed original), WebP only in <picture>.
        $url = str_starts_with($src, 'http') && ! $rel ? $src : asset($rel ?: ltrim($src, '/'));

        $lazy = ($attrs['loading'] ?? 'lazy') !== 'eager';
        $loading = $lazy ? 'lazy' : 'eager';
        $class = e($attrs['class'] ?? '');
        $width = isset($attrs['width']) ? ' width="' . (int) $attrs['width'] . '"' : ' width="1200"';
        $height = isset($attrs['height']) ? ' height="' . (int) $attrs['height'] . '"' : ' height="800"';
        $style = isset($attrs['style']) ? ' style="' . e($attrs['style']) . '"' : '';
        $decoding = ' decoding="async"';

        $srcset = $rel ? app(\App\Services\ImageOptimizationService::class)->srcsetForPublicPath($rel) : null;
        if (! $srcset && $rel) {
            $srcset = asset($rel) . ' 1200w';
        }
        $sizes = $attrs['sizes'] ?? '(max-width: 768px) 100vw, 1200px';

        $img = '<img src="' . e($url) . '" alt="' . e($alt) . '" loading="' . $loading . '"'
            . $decoding . $width . $height . $style
            . ($srcset ? ' srcset="' . e($srcset) . '" sizes="' . e($sizes) . '"' : '')
            . ($class !== '' ? ' class="' . $class . '"' : '')
            . '>';

        if ($webp) {
            $pictureClass = trim(($attrs['class'] ?? '') . ' contents');
            // "contents" keeps layout when parent expects the img to fill (absolute/flex).
            return '<picture class="' . e($pictureClass) . '"><source srcset="' . e($webp) . '" type="image/webp">' . $img . '</picture>';
        }

        return $img;
    }
}

if (!function_exists('current_deploy_id')) {
    function current_deploy_id(): string
    {
        $headFile = base_path('.git/HEAD');
        $head = trim((string) @file_get_contents($headFile));

        if ($head === '') {
            return (string) @filemtime(base_path('vendor/autoload.php'));
        }

        if (str_starts_with($head, 'ref: ')) {
            $ref = trim(substr($head, 5));
            $hash = trim((string) @file_get_contents(base_path('.git/' . $ref)));

            return $hash !== '' ? $hash : $head;
        }

        return $head;
    }
}

if (!function_exists('persist_public_uploads_tree')) {
    function persist_public_uploads_tree(): void
    {
        $root = persistent_uploads_root() . DIRECTORY_SEPARATOR . 'public';

        foreach (persistent_upload_dirs() as $dir) {
            copy_directory_contents(
                public_path($dir),
                $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $dir),
                true
            );
        }
    }
}

if (!function_exists('persist_smaller_public_uploads')) {
    /**
     * Copy public → persistent only when the live file is smaller (or backup missing).
     * Safe to run after every compress batch without re-locking multi‑MB originals.
     */
    function persist_smaller_public_uploads(): void
    {
        $root = persistent_uploads_root() . DIRECTORY_SEPARATOR . 'public';

        foreach (persistent_upload_dirs() as $dir) {
            $from = public_path($dir);
            $to = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $dir);
            if (! is_dir($from)) {
                continue;
            }
            if (! is_dir($to) && ! @mkdir($to, 0755, true) && ! is_dir($to)) {
                continue;
            }
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($from, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($iterator as $item) {
                $target = $to . DIRECTORY_SEPARATOR . $iterator->getSubPathName();
                if ($item->isDir()) {
                    if (! is_dir($target)) {
                        @mkdir($target, 0755, true);
                    }
                    continue;
                }
                $parent = dirname($target);
                if (! is_dir($parent)) {
                    @mkdir($parent, 0755, true);
                }
                $srcSize = (int) $item->getSize();
                $dstSize = is_file($target) ? (int) (@filesize($target) ?: 0) : 0;
                if ($dstSize > 0 && $srcSize >= $dstSize) {
                    continue;
                }
                @copy($item->getPathname(), $target);
            }
        }
    }
}

if (!function_exists('restore_persistent_uploads_if_needed')) {
    function restore_persistent_uploads_if_needed(): void
    {
        static $alreadyRan = false;

        if ($alreadyRan || app()->runningUnitTests()) {
            return;
        }

        $alreadyRan = true;

        try {

        $root = persistent_uploads_root();
        $publicMirror = $root . DIRECTORY_SEPARATOR . 'public';
        $marker = $root . DIRECTORY_SEPARATOR . '.restored-for';
        $deployId = current_deploy_id();

        if (! is_dir($root)) {
            persist_public_uploads_tree();
            @file_put_contents($marker, $deployId);

            return;
        }

        $last = trim((string) @file_get_contents($marker));
        $backupCourses = count_flat_files($publicMirror . DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR . 'courses');
        $publicCourses = count_flat_files(public_path('admin/courses'));
        $backupCourseImages = count_flat_files($publicMirror . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'courses');
        $publicCourseImages = count_flat_files(public_path('images/courses'));
        $backupLooksFuller = ($backupCourses > 0 && $publicCourses < (int) floor($backupCourses * 0.8))
            || ($backupCourseImages > 0 && $publicCourseImages < (int) floor($backupCourseImages * 0.8));
        $deployChanged = $last !== $deployId || $last === '';

        if (! $deployChanged && ! $backupLooksFuller) {
            return;
        }

        if (is_dir($publicMirror)) {
            foreach (persistent_upload_dirs() as $dir) {
                copy_directory_contents(
                    $publicMirror . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $dir),
                    public_path($dir),
                    false
                );
            }
        }

        // Do NOT persist_public_uploads_tree() here. After a deploy restore, public often
        // contains the old large backups again — persisting them would lock multi‑MB
        // originals back into persistent-uploads and undo Media compress work.
        // Persist only on upload/compress (see MediaController / upload helpers).

        @file_put_contents($marker, $deployId);
        } catch (\Throwable $e) {
            // Never block the site if upload backup/restore fails.
        }
    }
}

if (! function_exists('resolve_course_media_alternate')) {
    /**
     * When a course image was renamed/compressed (stem-123.webp), find a local alternate.
     */
    function resolve_course_media_alternate(mixed $path): ?string
    {
        $relative = normalize_public_media_relative_path($path);
        if (is_string($relative) && str_starts_with($relative, 'admin/courses/')) {
            $relative = 'images/courses/' . substr($relative, strlen('admin/courses/'));
        }
        if ($relative === null || ! str_starts_with($relative, 'images/courses/')) {
            return null;
        }

        $dir = str_replace('\\', '/', (string) dirname($relative));
        $stem = (string) pathinfo($relative, PATHINFO_FILENAME);
        if ($stem === '' || $dir === '.' || $dir === '') {
            return null;
        }

        $absDir = public_path($dir);
        if (! is_dir($absDir)) {
            $legacyDir = public_path('admin/courses');
            if (is_dir($legacyDir)) {
                $absDir = $legacyDir;
                $dir = 'admin/courses';
            } else {
                return null;
            }
        }

        // Prefer originals over WebP so a replaced JPG/PNG is not shadowed by an old sibling.
        foreach (['jpg', 'jpeg', 'png', 'gif', 'webp'] as $ext) {
            $cand = $dir . '/' . $stem . '.' . $ext;
            if (is_file(public_path($cand))) {
                return $cand;
            }
        }

        $pattern = $absDir . DIRECTORY_SEPARATOR . $stem . '-*.{webp,jpg,jpeg,png,gif}';
        $matches = glob($pattern, GLOB_BRACE) ?: [];
        if ($matches === []) {
            $matches = array_values(array_filter(
                scandir($absDir) ?: [],
                static fn ($name) => is_string($name)
                    && str_starts_with($name, $stem . '-')
                    && (bool) preg_match('/\.(webp|jpe?g|png|gif)$/i', $name)
            ));
            $matches = array_map(
                static fn ($name) => $absDir . DIRECTORY_SEPARATOR . $name,
                $matches
            );
        }

        if ($matches === []) {
            return null;
        }

        usort($matches, static fn ($a, $b) => filesize($b) <=> filesize($a));
        $best = basename((string) $matches[0]);

        return $dir . '/' . $best;
    }
}

if (! function_exists('course_section_media_kind')) {
    /**
     * Lecture, Practice, and Mock media. The saved path wins over a stale file type,
     * so a newly uploaded image is not hidden by the previous image or video type.
     */
    function course_section_media_kind(mixed $path, mixed $storedType = null): ?string
    {
        if (! is_string($path) || trim($path) === '' || $path === 'null') {
            return null;
        }

        $pathOnly = (string) (parse_url($path, PHP_URL_PATH) ?: $path);
        $ext = strtolower((string) pathinfo($pathOnly, PATHINFO_EXTENSION));
        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];
        $videoExts = ['mp4', 'webm', 'ogg'];
        if (in_array($ext, $imageExts, true)) {
            return 'image';
        }
        if (in_array($ext, $videoExts, true)) {
            return 'video';
        }

        $stored = strtolower(trim((string) $storedType));
        if (in_array($stored, $imageExts, true)) {
            return 'image';
        }
        if (in_array($stored, $videoExts, true)) {
            return 'video';
        }

        return 'image';
    }
}

if (! function_exists('course_section_media_url')) {
    /** Course section image, or the shared fallback when the saved file is missing. */
    function course_section_media_url(mixed $path, ?string $fallback = 'images/courses/cma2.jpeg'): ?string
    {
        $url = displayable_media_url($path);
        if (is_string($url) && $url !== '') {
            return $url;
        }

        $fallbackUrl = displayable_media_url($fallback);
        if (is_string($fallbackUrl) && $fallbackUrl !== '') {
            return $fallbackUrl;
        }

        return media_url($fallback) ?: media_url('admin/courses/cma2.jpeg');
    }
}

if (!function_exists('displayable_media_url')) {
    /** URL for frontend display. Restores from backup when possible; returns null if the file is missing. */
    function displayable_media_url(mixed $path): ?string
    {
        restore_public_upload_if_missing($path);

        if (local_media_exists($path)) {
            return media_url($path);
        }

        $alternate = resolve_course_media_alternate($path);
        if ($alternate !== null) {
            restore_public_upload_if_missing($alternate);

            return media_url($alternate);
        }

        // Avoid emitting broken <img> tags for paths that 404 on disk.
        return null;
    }
}

if (!function_exists('card_image_url')) {
    /** Resolve card images, with fallbacks when library files were deleted or never uploaded. */
    function card_image_url(mixed $path, ?string $title = null): ?string
    {
        restore_public_upload_if_missing($path);

        if (local_media_exists($path)) {
            return media_url($path);
        }

        $basename = is_string($path) ? strtolower(basename(str_replace('\\', '/', $path))) : '';

        $knownMissing = [
            'key-stage-4-6a3f0e7e5d3e1.png' => 'frontend/images/jpg/GCSE.jpg',
            'key-stage-5-6a3f0e7e5ca66.png' => 'frontend/images/jpg/six-form.jpg',
        ];

        if ($basename !== '' && isset($knownMissing[$basename])) {
            return asset($knownMissing[$basename]);
        }

        $label = strtolower((string) $title);

        if (str_contains($label, 'key stage 4') || str_contains($label, 'igcse') || str_contains($label, 'gcse')) {
            return asset('frontend/images/jpg/GCSE.jpg');
        }

        if (str_contains($label, 'key stage 5') || str_contains($label, 'sixth form') || str_contains($label, 'a level')) {
            return asset('frontend/images/jpg/six-form.jpg');
        }

        if (str_contains($label, 'key stage 3') || str_contains($label, 'lower secondary')) {
            return asset('frontend/images/jpg/Primary-1.jpg');
        }

        return media_url($path);
    }
}

if (! function_exists('cms_card_titles_fingerprint')) {
    /** Same campus/card titles on overlay-cards + cards/grid-cards should only render once. */
    function cms_card_titles_fingerprint($section): ?string
    {
        $type = (string) ($section->section_type ?? '');
        if (! in_array($type, ['overlay-cards', 'cards', 'grid-cards'], true)) {
            return null;
        }
        $data = $section->data ?? [];
        if (is_string($data)) {
            $decoded = json_decode($data, true);
            $data = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($data)) {
            return null;
        }
        $titles = [];
        foreach (($data['cards'] ?? []) as $card) {
            $title = strtolower(trim((string) (is_array($card) ? ($card['title'] ?? '') : '')));
            if ($title !== '') {
                $titles[] = $title;
            }
        }

        return $titles === [] ? null : implode('||', $titles);
    }
}

if (! function_exists('cms_card_has_url')) {
    function cms_card_has_url($card): bool
    {
        if (! is_array($card)) {
            return false;
        }

        $url = trim((string) ($card['url'] ?? ''));
        if ($url === '' || $url === '#' || strcasecmp($url, 'null') === 0) {
            return false;
        }

        return ! preg_match('/^javascript:/i', $url);
    }
}

if (! function_exists('cms_section_looks_like_client_logos')) {
    /** Extra logo grids that duplicate the Clients section (no heading, many images). */
    function cms_section_looks_like_client_logos($section): bool
    {
        $type = (string) ($section->section_type ?? '');
        $data = $section->data ?? [];
        if (is_string($data)) {
            $decoded = json_decode($data, true);
            $data = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($data)) {
            return false;
        }

        if (in_array($type, ['grid-cards', 'cards', 'overlay-cards'], true)) {
            $cards = is_array($data['cards'] ?? null) ? $data['cards'] : [];
            if (count($cards) < 4) {
                return false;
            }
            $withImage = 0;
            $withTitle = 0;
            foreach ($cards as $card) {
                if (! is_array($card)) {
                    continue;
                }
                if (trim((string) ($card['image'] ?? '')) !== '') {
                    $withImage++;
                }
                if (trim((string) ($card['title'] ?? '')) !== '') {
                    $withTitle++;
                }
            }

            return $withImage >= 4 && $withTitle <= 1;
        }

        if (in_array($type, ['content', 'title-section'], true)) {
            $html = strtolower((string) ($data['description'] ?? ''));
            $imgs = preg_match_all('/<img\b/i', $html);

            return $imgs >= 6 || substr_count($html, 'images/clients') >= 3;
        }

        if ($type === 'list') {
            $items = is_array($data['list_items'] ?? null) ? $data['list_items'] : [];
            $icons = 0;
            foreach ($items as $item) {
                if (is_array($item) && trim((string) ($item['icon'] ?? '')) !== '') {
                    $icons++;
                }
            }

            return $icons >= 6;
        }

        return false;
    }
}

if (! function_exists('dedupe_cms_page_sections')) {
    /**
     * Keep one Clients block (and one search bar) for both public render and the page editor.
     *
     * @param  iterable<int, mixed>  $sections
     * @return \Illuminate\Support\Collection<int, mixed>
     */
    function dedupe_cms_page_sections(iterable $sections): \Illuminate\Support\Collection
    {
        $collection = collect($sections)->values()->map(function ($section) {
            if (is_object($section)) {
                $data = $section->data ?? [];
                if (is_string($data)) {
                    $decoded = json_decode($data, true);
                    $data = is_array($decoded) ? $decoded : [];
                }
                if (! is_array($data)) {
                    $data = [];
                }
                $type = (string) ($section->section_type ?? ($data['section_type'] ?? ''));
                $type = normalize_section_type_key($type) ?? $type;
                $section->section_type = $type;
                $data['section_type'] = $type;
                $section->data = $data;
            }

            return $section;
        });

        $hasClients = $collection->contains(function ($section) {
            $type = is_object($section)
                ? (string) ($section->section_type ?? '')
                : (string) (is_array($section) ? ($section['section_type'] ?? '') : '');

            return $type === 'clients';
        });

        $seenClients = false;
        $seenSearch = false;
        $seenFingerprints = [];

        return $collection->filter(function ($section) use ($hasClients, &$seenClients, &$seenSearch, &$seenFingerprints) {
            if (cms_section_is_course_search($section)) {
                if ($seenSearch) {
                    return false;
                }
                $seenSearch = true;
            }

            $type = is_object($section)
                ? (string) ($section->section_type ?? '')
                : (string) (is_array($section) ? ($section['section_type'] ?? '') : '');

            if ($type === 'clients') {
                if ($seenClients) {
                    return false;
                }
                $seenClients = true;

                return true;
            }

            if ($hasClients && cms_section_looks_like_client_logos($section)) {
                return false;
            }

            $fingerprint = cms_card_titles_fingerprint($section);
            if ($fingerprint) {
                if (in_array($fingerprint, $seenFingerprints, true)) {
                    return false;
                }
                $seenFingerprints[] = $fingerprint;
            }

            return true;
        })->values();
    }
}

if (! function_exists('cms_section_is_course_search')) {
    /** Homepage search bar (CMS search-bar, or the same form pasted into a content block). */
    function cms_section_is_course_search($section): bool
    {
        $type = (string) ($section->section_type ?? '');
        if ($type === 'search-bar') {
            return true;
        }

        $data = $section->data ?? [];
        if (is_string($data)) {
            $decoded = json_decode($data, true);
            $data = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($data)) {
            return false;
        }

        $html = strtolower((string) ($data['description'] ?? '') . (string) ($data['content'] ?? ''));
        if ($html === '') {
            return false;
        }

        return str_contains($html, 'name="q"')
            && (str_contains($html, 'search-form') || str_contains($html, 'what would you like to learn'));
    }
}

if (! function_exists('resolve_site_path_branding')) {
    /**
     * Active logo/menu branding for a URL path group (e.g. journal).
     */
    function resolve_site_path_branding(?string $path = null): ?\App\Models\SitePathBranding
    {
        if (! class_exists(\App\Models\SitePathBranding::class)) {
            return null;
        }
        if (! \App\Models\SitePathBranding::ensureTable()) {
            return null;
        }

        $path = trim(str_replace('\\', '/', (string) ($path ?? request()->path())), '/');
        $path = strtolower($path);
        if ($path === '') {
            return null;
        }

        static $journalPathMigrated = false;
        if (! $journalPathMigrated
            && class_exists(\App\Services\PathSectionSetupService::class)
            && (str_starts_with($path, 'journal') || str_starts_with($path, 'academic-journal'))
        ) {
            $journalPathMigrated = true;
            try {
                app(\App\Services\PathSectionSetupService::class)->migrateJournalPathToShortUrl();
            } catch (\Throwable $e) {
                // ignore — branding still resolves from current rows
            }
        }

        static $cache = [];
        if (array_key_exists($path, $cache)) {
            return $cache[$path];
        }

        $rows = \App\Models\SitePathBranding::query()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->get();

        $match = null;
        $matchLen = -1;
        foreach ($rows as $row) {
            if (! $row->matchesPath($path)) {
                continue;
            }
            $len = strlen(\App\Models\SitePathBranding::normalizePrefix($row->path_prefix));
            if ($len > $matchLen) {
                $match = $row;
                $matchLen = $len;
            }
        }

        return $cache[$path] = $match;
    }
}

if (! function_exists('site_header_branding')) {
    /**
     * @return array{logo_url:?string,menu_group:?string,home_url:string,branding:?\App\Models\SitePathBranding}
     */
    function site_header_branding($settings = null, ?string $path = null): array
    {
        $settings = $settings ?: (class_exists(\App\Models\SiteSettings::class)
            ? \App\Models\SiteSettings::query()->first()
            : null);
        $branding = resolve_site_path_branding($path);

        $defaultLogo = null;
        if ($settings) {
            $pick = ($settings->header_logo ?? 'logo') === 'white_logo'
                ? ($settings->white_logo ?? null)
                : ($settings->logo ?? null);
            $defaultLogo = $pick ? asset('images/' . ltrim((string) $pick, '/')) : null;
        }

        return [
            'logo_url' => $branding?->logoUrl() ?: $defaultLogo,
            'menu_group' => $branding && filled($branding->menu_group)
                ? (string) $branding->menu_group
                : (string) ($settings->header_menu ?? ''),
            'home_url' => $branding ? $branding->resolvedHomeUrl() : url('/'),
            'branding' => $branding,
        ];
    }
}

if (! function_exists('auth_login_hero_url')) {
    /**
     * Login/register side image: path branding override → site setting → built-in default.
     */
    function auth_login_hero_url(?string $pathPrefix = null, $settings = null): string
    {
        $pathPrefix = trim((string) $pathPrefix);
        $branding = function_exists('resolve_site_path_branding')
            ? resolve_site_path_branding($pathPrefix !== '' ? $pathPrefix : null)
            : null;
        if ($branding && method_exists($branding, 'loginHeroUrl')) {
            $custom = $branding->loginHeroUrl();
            if ($custom) {
                return $custom;
            }
        }

        $settings = $settings ?: (class_exists(\App\Models\SiteSettings::class)
            ? \App\Models\SiteSettings::query()->first()
            : null);
        if ($settings && \Illuminate\Support\Facades\Schema::hasColumn('site_settings', 'login_hero')) {
            $hero = trim((string) ($settings->login_hero ?? ''));
            if ($hero !== '') {
                $relative = str_contains($hero, '/') ? ltrim($hero, '/') : ('images/' . ltrim($hero, '/'));
                $url = asset($relative);
                $absolute = public_path($relative);
                if (is_file($absolute)) {
                    $url .= (str_contains($url, '?') ? '&' : '?') . 'v=' . filemtime($absolute);
                }

                return $url;
            }
        }

        if ($pathPrefix === 'events') {
            return asset('images/events/conference-hero.jpg');
        }

        return asset('student/images/pngs/login.jpg');
    }
}

if (!function_exists('demote_page_headings')) {
    /**
     * CMS/editor HTML often contains extra H1 tags. Keep a single page H1 in the template only.
     */
    function demote_page_headings(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        return preg_replace(['/<(\/?)h1\b/i'], ['<$1h2'], $html) ?? $html;
    }
}

if (!function_exists('strip_cms_inline_backgrounds')) {
    /**
     * Remove accidental black/inline backgrounds pasted from Word or Summernote.
     */
    function strip_cms_inline_backgrounds(string $html): string
    {
        $html = preg_replace('/\sbgcolor=(["\'])[^"\']*\1/i', '', $html) ?? $html;

        return preg_replace_callback(
            '/\sstyle=(["\'])(.*?)\1/is',
            function (array $matches): string {
                $quote = $matches[1];
                $style = $matches[2];

                $style = preg_replace('/\s*background(?:-color)?\s*:\s*[^;"]+;?/i', '', $style) ?? $style;
                $style = trim($style, " ;");

                if ($style === '') {
                    return '';
                }

                return ' style=' . $quote . $style . $quote;
            },
            $html
        ) ?? $html;
    }
}

if (!function_exists('rewrite_cms_asset_urls')) {
    /**
     * CMS HTML often embeds full URLs from old hosts (e.g. derbygirls.co.uk) with /public/ in the path.
     */
    function rewrite_cms_asset_urls(string $html): string
    {
        $html = preg_replace_callback(
            '#https?://[^"\'>\s]+?/(?:public/)?(frontend/[^"\'>\s]+|images/[^"\'>\s]+)#i',
            static function (array $matches): string {
                return asset($matches[1]);
            },
            $html
        ) ?? $html;

        return preg_replace_callback(
            '#\bsrc=(["\'])(?:\./)?(?:public/)?(frontend/images/svgs/[^"\']+)\1#i',
            static function (array $matches): string {
                return 'src=' . $matches[1] . asset($matches[2]) . $matches[1];
            },
            $html
        ) ?? $html;
    }
}

if (!function_exists('render_cms_html')) {
    function render_cms_html(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        return strip_cms_inline_backgrounds(
            rewrite_public_hrefs(rewrite_cms_asset_urls(demote_page_headings(strip_waf_captcha_html($html))))
        );
    }
}

if (!function_exists('strip_waf_captcha_html')) {
    function strip_waf_captcha_html(mixed $value): mixed
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = strip_waf_captcha_html($v);
            }

            return $value;
        }

        if (! is_string($value) || $value === '') {
            return $value;
        }

        $html = preg_replace('/<script[^>]*(recaptcha|grecaptcha|hcaptcha|turnstile|captcha)[^>]*>.*?<\/script>/is', '', $value) ?? $value;
        $html = preg_replace('/<iframe[^>]*(recaptcha|grecaptcha|hcaptcha|turnstile|google\.com\/recaptcha)[^>]*>.*?<\/iframe>/is', '', $html) ?? $html;
        $html = preg_replace('/https?:\/\/[^"\'\s>]*(recaptchaenterprise\.googleapis\.com|www\.google\.com\/recaptcha|www\.recaptcha\.net|www\.gstatic\.com\/recaptcha)[^"\'\s>]*/i', '', $html) ?? $html;
        $html = preg_replace('/\bg-recaptcha\b/i', '', $html) ?? $html;

        return $html;
    }
}

if (!function_exists('generateFileName')) {
    function generateFileName($file, $prefix = '')
    {
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $extension = $file->getClientOriginalExtension();
        $slug = Str::slug($originalName);
        $unique = uniqid();
        return ($prefix ? $prefix . '_' : '') . $slug . '-' . $unique . '.' . $extension;
    }
}

if (!function_exists('panel_role_name')) {
    function panel_role_name(): ?string
    {
        if (Auth::guard('admin')->check()) {
            return 'admin';
        }

        return Auth::user()?->roles()->value('name');
    }
}

if (!function_exists('lms_portal_layout')) {
    function lms_portal_layout(): string
    {
        return app(\App\Services\StudyMaterialService::class)->isInstructorActor()
            ? 'user.layout.app'
            : 'admin.layout.app';
    }
}

if (!function_exists('lms_portal_home')) {
    function lms_portal_home(): string
    {
        return app(\App\Services\StudyMaterialService::class)->isInstructorActor()
            ? route('user.home')
            : route('admin.home');
    }
}

if (!function_exists('lms_format_number')) {
    /** Format marks/scores: keep fractions, drop trailing .00 (e.g. 80.00 → 80, 53.30 → 53.3). */
    function lms_format_number($value, string $empty = '—'): string
    {
        if ($value === null || $value === '') {
            return $empty;
        }
        if (! is_numeric($value)) {
            return (string) $value;
        }
        $n = (float) $value;
        if (abs($n - round($n)) < 0.0000001) {
            return (string) (int) round($n);
        }
        $s = rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');

        return $s === '' ? '0' : $s;
    }
}

if (!function_exists('instructor_can_view_site_analytics')) {
    function instructor_can_view_site_analytics($user = null): bool
    {
        if (Auth::guard('admin')->check()) {
            return false;
        }

        $user = $user ?? Auth::user();
        if (! $user || ! method_exists($user, 'roles')) {
            return false;
        }

        if (! $user->roles()->where('name', 'instructor')->exists()) {
            return false;
        }

        return is_musa_shaikh_user($user);
    }
}

if (!function_exists('is_musa_shaikh_user')) {
    function is_musa_shaikh_user($user = null): bool
    {
        $user = $user ?? panel_profile_user();
        if (! $user) {
            return false;
        }

        $hay = strtolower(trim(($user->name ?? '') . ' ' . ($user->email ?? '') . ' ' . ($user->username ?? '')));

        if (str_contains($hay, 'musa') && (str_contains($hay, 'shaikh') || str_contains($hay, 'sheikh'))) {
            return true;
        }

        return str_contains($hay, 'musa');
    }
}

if (!function_exists('panel_sees_all_dashboards')) {
    function panel_sees_all_dashboards(): bool
    {
        if (Auth::guard('admin')->check()) {
            return true;
        }

        $role = normalize_panel_role(panel_role_name());
        if ($role === null || $role === 'admin') {
            return true;
        }

        // Head of Faculty (Musa) sees Staff / Instructors / Students / Accountant like Admin.
        return is_musa_shaikh_user();
    }
}

if (!function_exists('panel_profile_user')) {
    function panel_profile_user()
    {
        if (Auth::guard('admin')->check()) {
            return Auth::guard('admin')->user();
        }

        return Auth::user();
    }
}

if (!function_exists('panel_profile_name')) {
    function panel_profile_name($user = null): string
    {
        $user = $user ?? panel_profile_user();

        if (!$user) {
            return '';
        }

        return $user->username ?? $user->name ?? '';
    }
}

if (!function_exists('normalize_profile_image_path')) {
    function normalize_profile_image_path(mixed $path): ?string
    {
        if ($path === null) {
            return null;
        }

        if (is_array($path)) {
            $path = $path['path'] ?? $path['url'] ?? $path['image'] ?? ($path[0] ?? null);
        }

        $path = trim(str_replace('\\', '/', (string) $path));

        if ($path === '' || $path === 'null') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $path = (string) preg_replace('#^https?://[^/]+/#', '', $path);
        }

        $path = ltrim($path, '/');

        if (str_starts_with($path, 'public/')) {
            $path = substr($path, 7);
        }

        if (str_starts_with($path, 'images/profiles/')) {
            return $path;
        }

        if (str_starts_with($path, '/images/profiles/')) {
            return ltrim($path, '/');
        }

        if (! str_contains($path, '/')) {
            return 'images/profiles/' . $path;
        }

        return $path;
    }
}

if (!function_exists('user_avatar_url')) {
    function user_avatar_url($user = null): string
    {
        $user = $user ?? panel_profile_user();

        $path = normalize_profile_image_path(data_get($user, 'image'));

        if ($path === null) {
            $path = normalize_profile_image_path(data_get($user, 'avatar'));
        }

        if ($path !== null) {
            restore_public_upload_if_missing($path);
            $url = media_url($path);

            if ($url) {
                return $url;
            }
        }

        foreach (['images/profiles/user.png', 'admin/images/logo.png'] as $fallback) {
            if (local_media_exists($fallback)) {
                return asset($fallback);
            }
        }

        return asset('admin/images/logo.png');
    }
}

if (!function_exists('normalize_panel_role')) {
    function normalize_panel_role(?string $role): ?string
    {
        if ($role === null) {
            return null;
        }

        $normalized = str_replace(['-', ' '], '_', strtolower($role));

        if (in_array($normalized, ['librarian', 'content_writer'], true)) {
            return 'content_writer';
        }

        return $normalized;
    }
}

if (!function_exists('normalize_role_key')) {
    function normalize_role_key(?string $role): string
    {
        return str_replace(['-', ' '], '_', strtolower(trim((string) $role)));
    }
}

if (!function_exists('is_admin_login_role')) {
    function is_admin_login_role(?string $role): bool
    {
        return in_array(normalize_role_key($role), ['admin', 'superadmin'], true);
    }
}

if (!function_exists('public_login_url')) {
    function public_login_url(): string
    {
        $prefix = path_auth_prefix();
        if ($prefix !== '') {
            return url('/' . $prefix . '/login');
        }

        return url('/login');
    }
}

if (!function_exists('path_auth_allowed_prefixes')) {
    /**
     * @return list<string>
     */
    function path_auth_allowed_prefixes(): array
    {
        $defaults = ['journal', 'events', 'consulting'];
        if (! class_exists(\App\Models\SitePathBranding::class) || ! \App\Models\SitePathBranding::ensureTable()) {
            return $defaults;
        }

        try {
            $fromDb = \App\Models\SitePathBranding::query()
                ->where('is_active', true)
                ->pluck('path_prefix')
                ->map(fn ($p) => \App\Models\SitePathBranding::normalizePrefix((string) $p))
                ->filter()
                ->unique()
                ->values()
                ->all();

            return array_values(array_unique(array_merge($defaults, $fromDb)));
        } catch (\Throwable $e) {
            return $defaults;
        }
    }
}

if (!function_exists('path_auth_prefix_pattern')) {
    function path_auth_prefix_pattern(): string
    {
        $parts = array_map(static function ($p) {
            return preg_quote($p, '/');
        }, path_auth_allowed_prefixes());

        return $parts ? ('^(?:' . implode('|', $parts) . ')$') : '^(?:journal|events|consulting)$';
    }
}

if (!function_exists('normalize_path_auth_prefix')) {
    function normalize_path_auth_prefix(?string $prefix): string
    {
        if (! class_exists(\App\Models\SitePathBranding::class)) {
            $prefix = strtolower(trim((string) $prefix, '/'));
        } else {
            $prefix = \App\Models\SitePathBranding::normalizePrefix($prefix);
        }

        // Legacy public path
        if ($prefix === 'academic-journal') {
            $prefix = 'journal';
        }

        if ($prefix === '' || ! in_array($prefix, path_auth_allowed_prefixes(), true)) {
            return '';
        }

        return $prefix;
    }
}

if (!function_exists('remember_path_auth_prefix')) {
    function remember_path_auth_prefix(?string $prefix): string
    {
        $prefix = normalize_path_auth_prefix($prefix);
        if ($prefix === '') {
            return '';
        }

        session(['auth_path_prefix' => $prefix]);

        return $prefix;
    }
}

if (!function_exists('path_auth_prefix')) {
    function path_auth_prefix(?string $fallback = null): string
    {
        $fromRoute = '';
        try {
            $fromRoute = normalize_path_auth_prefix((string) request()->route('pathPrefix'));
        } catch (\Throwable $e) {
            $fromRoute = '';
        }

        if ($fromRoute !== '') {
            return $fromRoute;
        }

        // Current URL wins over a remembered portal, so Journal My Account
        // does not keep sending people to Events sign-in after an Events visit.
        try {
            $pathRoot = strtolower((string) (explode('/', trim((string) request()->path(), '/'))[0] ?? ''));
            if ($pathRoot === 'academic-journal') {
                $pathRoot = 'journal';
            }
            $fromPath = normalize_path_auth_prefix($pathRoot);
            if ($fromPath !== '') {
                return $fromPath;
            }

            // School pages are not a portal. A previous Events visit must not
            // send My Account on the school site to Events sign-in.
            return '';
        } catch (\Throwable $e) {
            // Fall through to the remembered portal.
        }

        $fromSession = normalize_path_auth_prefix((string) session('auth_path_prefix', ''));
        if ($fromSession !== '') {
            return $fromSession;
        }

        if ($fallback !== null) {
            return normalize_path_auth_prefix($fallback);
        }

        $branding = function_exists('resolve_site_path_branding') ? resolve_site_path_branding() : null;

        return $branding ? normalize_path_auth_prefix($branding->path_prefix) : '';
    }
}

if (!function_exists('path_login_url')) {
    function path_login_url(?string $prefix = null): string
    {
        $prefix = normalize_path_auth_prefix($prefix ?: path_auth_prefix());

        return $prefix !== '' ? url('/' . $prefix . '/login') : url('/login');
    }
}

if (!function_exists('path_register_url')) {
    function path_register_url(?string $prefix = null): string
    {
        $prefix = normalize_path_auth_prefix($prefix ?: path_auth_prefix());

        return $prefix !== '' ? url('/' . $prefix . '/register') : url('/register');
    }
}

if (!function_exists('path_auth_home_url')) {
    function path_auth_home_url(?string $prefix = null): string
    {
        $prefix = normalize_path_auth_prefix($prefix ?: path_auth_prefix());
        if ($prefix === '') {
            return url('/');
        }

        $branding = function_exists('resolve_site_path_branding')
            ? resolve_site_path_branding($prefix)
            : null;

        return $branding ? $branding->resolvedHomeUrl() : url('/' . $prefix);
    }
}

if (!function_exists('admin_login_url')) {
    function admin_login_url(): string
    {
        return route('admin.login');
    }
}

if (!function_exists('is_content_writer_role_key')) {
    function is_content_writer_role_key(?string $role): bool
    {
        return in_array(normalize_role_key($role), ['librarian', 'content_writer'], true);
    }
}

if (!function_exists('content_writer_role_ids')) {
    function content_writer_role_ids(): array
    {
        return Role::query()
            ->get()
            ->filter(function (Role $role) {
                if (is_content_writer_role_key($role->name)) {
                    return true;
                }

                return str_contains(strtolower((string) $role->description), 'content writer');
            })
            ->pluck('id')
            ->unique()
            ->values()
            ->all();
    }
}

if (!function_exists('role_ids_for_list_type')) {
    function role_ids_for_list_type(string $type): array
    {
        if (is_content_writer_role_key($type)) {
            return content_writer_role_ids();
        }

        $target = normalize_role_key($type);

        return Role::query()
            ->get()
            ->filter(fn (Role $role) => normalize_role_key($role->name) === $target)
            ->pluck('id')
            ->unique()
            ->values()
            ->all();
    }
}

if (!function_exists('resolve_content_writer_role_id')) {
    function resolve_content_writer_role_id(?int $roleId): ?int
    {
        if (! $roleId) {
            return null;
        }

        $role = Role::find($roleId);
        if (! $role || ! is_content_writer_role_key($role->name)) {
            return $roleId;
        }

        $ids = content_writer_role_ids();

        return $ids[0] ?? $roleId;
    }
}

if (!function_exists('seo_field_limits')) {
    function seo_field_limits(): array
    {
        return [
            'title_max' => 60,
            'meta_description_max' => 160,
            'priority_keywords_max_tags' => 10,
            'additional_keywords_max_tags' => 15,
            'keyword_tag_max_length' => 60,
            'focus_keyword_max' => 80,
            'priority_keywords_max_total' => 400,
            'additional_keywords_max_total' => 400,
            'image_alt_max' => 125,
            'image_title_max' => 60,
            'image_caption_max' => 125,
            'image_description_max' => 160,
        ];
    }
}

if (!function_exists('seo_validation_rules')) {
    function seo_validation_rules(bool $titleRequired = true): array
    {
        $limits = seo_field_limits();

        return [
            'title' => ($titleRequired ? 'required' : 'nullable') . '|string|max:' . $limits['title_max'],
            'meta_description' => 'nullable|string|max:' . $limits['meta_description_max'],
            'focus_keyword' => 'nullable|string|max:' . $limits['focus_keyword_max'],
            'keywords' => 'nullable|string|max:' . $limits['priority_keywords_max_total'],
            'additional_keywords' => 'nullable|string|max:' . $limits['additional_keywords_max_total'],
            'thumbnail_alt' => 'nullable|string|max:125',
            'robots_index' => 'nullable|in:index,noindex',
            'robots_follow' => 'nullable|in:follow,nofollow',
        ];
    }
}

if (!function_exists('seo_focus_keyword')) {
    function seo_focus_keyword(mixed $seo): string
    {
        if (is_object($seo)) {
            $dedicated = trim((string) ($seo->focus_keyword ?? ''));
            if ($dedicated !== '') {
                return $dedicated;
            }

            return seo_list_focus_keyword($seo->keywords ?? '');
        }

        return seo_list_focus_keyword(is_string($seo) ? $seo : '');
    }
}

if (!function_exists('seo_list_focus_keyword')) {
    function seo_list_focus_keyword(?string $keywords): string
    {
        $keywords = trim((string) $keywords);
        if ($keywords === '') {
            return '';
        }

        $parts = preg_split('/[,;|]+/', $keywords);

        return trim((string) ($parts[0] ?? ''));
    }
}

if (!function_exists('seo_metadata_list_score')) {
    function seo_metadata_list_score($seo): int
    {
        $title = trim((string) ($seo->title ?? ''));
        $description = trim((string) ($seo->meta_description ?? ''));
        $keywords = trim((string) ($seo->keywords ?? ''));

        $passed = 0;
        $total = 5;

        if ($title !== '') {
            $passed++;
        }

        if ($description !== '') {
            $passed++;
        }

        if ($keywords !== '') {
            $passed++;
        }

        $titleLength = strlen($title);
        if ($titleLength >= 30 && $titleLength <= 60) {
            $passed++;
        }

        $descriptionLength = strlen($description);
        if ($descriptionLength >= 120 && $descriptionLength <= 160) {
            $passed++;
        }

        return (int) round(($passed / $total) * 100);
    }
}

if (!function_exists('seo_record_is_linked')) {
    function seo_record_is_linked($seo): bool
    {
        return ! empty($seo->page_id) || ! empty($seo->course_id) || ! empty($seo->event_id);
    }
}

if (!function_exists('ensure_seo_event_id_column_exists')) {
    function ensure_seo_event_id_column_exists(): bool
    {
        static $ready = null;

        if ($ready === true) {
            return true;
        }

        if ($ready === false) {
            return false;
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('pages_s_e_o_s')
                && ! \Illuminate\Support\Facades\Schema::hasColumn('pages_s_e_o_s', 'event_id')) {
                \Illuminate\Support\Facades\Schema::table('pages_s_e_o_s', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->unsignedBigInteger('event_id')->nullable()->index()->after('course_id');
                });
            }

            $ready = \Illuminate\Support\Facades\Schema::hasTable('pages_s_e_o_s')
                && \Illuminate\Support\Facades\Schema::hasColumn('pages_s_e_o_s', 'event_id');

            return $ready;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Could not ensure event_id column: ' . $e->getMessage());
            $ready = false;

            return false;
        }
    }
}

if (!function_exists('seo_list_item_url')) {
    function seo_list_item_url($seo, ?string $categoryPerma = 'category'): string
    {
        if (! empty($seo->event_id)) {
            $seo->loadMissing('event');
            $slug = (string) ($seo->event->slug ?? '');

            return $slug !== '' ? 'events/' . ltrim($slug, '/') : '';
        }

        if (! empty($seo->course_id)) {
            $seo->loadMissing('course');
            $slug = (string) ($seo->course->slug ?? '');

            return $slug !== '' ? 'course/' . ltrim($slug, '/') : '';
        }

        if (! empty($seo->page_id)) {
            $seo->loadMissing(['page.parent']);
            $page = $seo->page;
            if (! $page) {
                return '';
            }

            if ($page->parent_id && $page->parent) {
                return trim($page->parent->url . '/' . $page->url, '/');
            }

            if ($page->category_id) {
                return trim(($categoryPerma ?: 'category') . '/' . $page->url, '/');
            }

            return (string) ($page->url ?? '');
        }

        return '';
    }
}

if (!function_exists('seo_list_item_public_href')) {
    function seo_list_item_public_href($seo, ?string $categoryPerma = 'category'): string
    {
        if (! empty($seo->event_id)) {
            $seo->loadMissing('event');
            $slug = (string) ($seo->event->slug ?? '');

            return $slug !== '' ? route('events.show', $slug) : '';
        }

        if (! empty($seo->course_id)) {
            $seo->loadMissing('course');
            $slug = (string) ($seo->course->slug ?? '');

            return $slug !== '' ? route('course.details', ['course' => $slug]) : '';
        }

        $path = seo_list_item_url($seo, $categoryPerma);

        return $path !== '' ? url($path) : '';
    }
}

if (!function_exists('is_content_writer_role')) {
    function is_content_writer_role(?string $role): bool
    {
        return normalize_panel_role($role) === 'content_writer';
    }
}

if (!function_exists('is_restricted_panel_role')) {
    function is_restricted_panel_role(?string $role): bool
    {
        return in_array(normalize_panel_role($role), ['content_writer', 'accountant'], true);
    }
}

if (!function_exists('user_list_type_param')) {
    function user_list_type_param(?string $roleName): string
    {
        if (is_content_writer_role($roleName)) {
            return 'content-writer';
        }

        return $roleName ?? 'student';
    }
}

if (!function_exists('role_display_name')) {
    function role_display_name(?string $role): string
    {
        $key = normalize_role_key($role);

        return match ($key) {
            'librarian', 'content_writer', 'content-writer' => 'Content Writer',
            'accountant' => 'Accountant',
            'journal_author' => 'Author',
            'journal_reviewer' => 'Reviewer',
            'journal_editor' => 'Editor',
            'journal_editorial' => 'Editorial team',
            'journal_management' => 'Journal management',
            'journal_administration' => 'Journal administration',
            'journal_finance' => 'Journal finance',
            'journal_it' => 'Journal IT',
            'journal_quality' => 'Journal quality',
            'event_member' => 'Standard Member',
            'event_attendee' => 'Attendee',
            'event_speaker' => 'Speaker',
            'event_sponsor' => 'Sponsor',
            'event_exhibitor' => 'Exhibitor',
            'event_award_nominee' => 'Award nominee',
            default => ucfirst(str_replace('_', ' ', $key ?: (string) $role)),
        };
    }
}

if (!function_exists('user_list_role_names')) {
    function user_list_role_names(string $type): array
    {
        $normalized = str_replace(['-', ' '], '_', strtolower($type));

        if (in_array($normalized, ['librarian', 'content_writer'], true)) {
            return ['content_writer', 'librarian', 'content-writer'];
        }

        return [$type];
    }
}

if (!function_exists('journal_role_names')) {
    /**
     * @return list<string>
     */
    function journal_role_names(): array
    {
        if (class_exists(\App\Services\JournalRoleService::class)) {
            return \App\Services\JournalRoleService::names();
        }

        return [
            'journal_management', 'journal_administration', 'journal_finance', 'journal_it',
            'journal_editorial', 'journal_quality', 'journal_author', 'journal_reviewer', 'journal_editor',
        ];
    }
}

if (!function_exists('is_journal_role_name')) {
    function is_journal_role_name(?string $role): bool
    {
        $key = normalize_role_key($role);
        if ($key === '' || ! str_starts_with($key, 'journal_')) {
            return false;
        }

        return in_array($key, journal_role_names(), true);
    }
}

if (!function_exists('attach_journal_role')) {
    function attach_journal_role($user, string $roleName): bool
    {
        if (! $user || ! is_journal_role_name($roleName)) {
            return false;
        }
        try {
            if (function_exists('ensure_journal_roles')) {
                ensure_journal_roles();
            }
            $role = \App\Models\Role::query()->where('name', $roleName)->first();
            if (! $role) {
                return false;
            }
            if (! $user->roles()->where('roles.id', $role->id)->exists()) {
                $user->roles()->attach($role->id);
            }

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('sync_journal_author_extra_roles')) {
    /**
     * Keep the author role and add or remove Editor / Reviewer on the same person.
     *
     * @param  list<string>  $wanted
     */
    function sync_journal_author_extra_roles($user, array $wanted): void
    {
        if (! $user) {
            return;
        }
        $allowed = ['journal_editor', 'journal_reviewer'];
        $wanted = array_values(array_intersect($allowed, array_map('strval', $wanted)));
        foreach ($allowed as $roleName) {
            if (in_array($roleName, $wanted, true)) {
                attach_journal_role($user, $roleName);
                continue;
            }
            try {
                $role = \App\Models\Role::query()->where('name', $roleName)->first();
                if ($role) {
                    $user->roles()->detach($role->id);
                }
            } catch (\Throwable $e) {
                // Keep the current roles if a detach cannot run.
            }
        }
        if (! $user->roles()->where('name', 'journal_author')->exists()
            && $user->roles()->whereIn('name', ['journal_editor', 'journal_reviewer'])->exists()) {
            attach_journal_role($user, 'journal_author');
        }
    }
}

if (!function_exists('journal_author_code')) {
    function journal_author_code($user = null): string
    {
        $user = $user ?: auth()->user();
        $id = (int) ($user->id ?? 0);
        if ($id <= 0) {
            return '';
        }

        return 'BJA-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('journal_rich_html')) {
    function journal_rich_html(?string $value): string
    {
        $value = (string) $value;
        if (trim($value) === '') {
            return '';
        }
        if ($value !== strip_tags($value)) {
            return function_exists('render_cms_html') ? render_cms_html($value) : $value;
        }

        return nl2br(e($value));
    }
}

if (!function_exists('journal_item_is_locked')) {
    function journal_item_is_locked($item): bool
    {
        if (! $item) {
            return false;
        }
        if (method_exists($item, 'isLocked')) {
            return (bool) $item->isLocked();
        }

        return strtolower((string) ($item->access_mode ?? 'open')) === 'locked';
    }
}

if (!function_exists('journal_user_has_active_subscription')) {
    function journal_user_has_active_subscription($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (! $user) {
            return false;
        }

        try {
            if (! class_exists(\App\Models\JournalUserSubscription::class)) {
                return false;
            }
            \App\Models\JournalUserSubscription::ensureTable();
            $rows = \App\Models\JournalUserSubscription::query()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->orderByDesc('id')
                ->get();

            return $rows->contains(fn ($row) => method_exists($row, 'isActive') ? $row->isActive() : true);
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('journal_user_can_manage_articles')) {
    function journal_user_can_manage_articles($user = null): bool
    {
        if (auth()->guard('admin')->check()) {
            return true;
        }

        $user = $user ?: auth()->user();
        if (! $user) {
            return false;
        }

        $staffRoles = [
            'journal_management', 'journal_administration', 'journal_editorial',
            'journal_editor', 'journal_quality', 'journal_it',
        ];

        try {
            $names = $user->roles()->pluck('name')->all();
        } catch (\Throwable $e) {
            return false;
        }

        foreach ($names as $name) {
            $key = function_exists('normalize_role_key') ? normalize_role_key($name) : strtolower((string) $name);
            if (in_array($key, $staffRoles, true)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('journal_can_open_locked')) {
    function journal_can_open_locked($item): bool
    {
        if (! journal_item_is_locked($item)) {
            return true;
        }

        if ($item instanceof \App\Models\JournalSubject) {
            return true;
        }

        if (journal_user_can_manage_articles()) {
            return true;
        }

        $user = auth()->user();
        if ($user && (int) ($item->author_user_id ?? 0) === (int) $user->id) {
            return true;
        }

        return journal_user_has_active_subscription($user);
    }
}

if (!function_exists('journal_locked_login_redirect')) {
    function journal_locked_login_redirect()
    {
        if (function_exists('remember_path_auth_prefix')) {
            remember_path_auth_prefix('journal');
        }

        if (auth()->check()) {
            return redirect()
                ->route('journal.subscriptions.index')
                ->with('status', 'This article is Locked Access. Subscribe to open it.');
        }

        return redirect()
            ->guest(function_exists('path_login_url') ? path_login_url('journal') : route('login'))
            ->with('status', 'This article is Locked Access. Sign in and subscribe to open it.');
    }
}

if (!function_exists('is_journal_user')) {
    function is_journal_user($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (! $user) {
            return false;
        }

        try {
            $names = $user->roles()->pluck('name')->all();
        } catch (\Throwable $e) {
            return false;
        }

        foreach ($names as $name) {
            if (is_journal_role_name($name)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('ensure_journal_roles')) {
    function ensure_journal_roles(): void
    {
        if (class_exists(\App\Services\JournalRoleService::class)) {
            \App\Services\JournalRoleService::ensureRoles();
        }
    }
}

if (!function_exists('ensure_journal_portal_access')) {
    /**
     * Attach Journal Author without removing school/events roles.
     * Same email can open LMS, Events, and Journal dashboards.
     */
    function ensure_journal_portal_access($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (! $user) {
            return false;
        }

        if (is_journal_user($user)) {
            return true;
        }

        try {
            ensure_journal_roles();
            $roleId = class_exists(\App\Services\JournalRoleService::class)
                ? \App\Services\JournalRoleService::authorRoleId()
                : null;
            if (! $roleId) {
                return false;
            }
            $user->roles()->syncWithoutDetaching([(int) $roleId]);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('event_registered_event_ids')) {
    /**
     * @return list<int>
     */
    function event_registered_event_ids(): array
    {
        static $ids = null;
        if ($ids !== null) {
            return $ids;
        }
        $ids = [];
        if (! auth()->check()) {
            return $ids;
        }
        try {
            $ids = \App\Models\EventApplication::query()
                ->where('user_id', auth()->id())
                ->whereNotIn('status', ['withdrawn', 'rejected'])
                ->pluck('event_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        } catch (\Throwable $e) {
            $ids = [];
        }

        return $ids;
    }
}

if (!function_exists('event_role_names')) {
    /**
     * @return list<string>
     */
    function event_role_names(): array
    {
        if (class_exists(\App\Services\EventRoleService::class)) {
            return \App\Services\EventRoleService::names();
        }

        return [
            'event_member', 'event_attendee', 'event_speaker', 'event_sponsor', 'event_exhibitor', 'event_award_nominee',
        ];
    }
}

if (!function_exists('ensure_event_portal_access')) {
    /**
     * Attach base Events membership without removing school/journal roles.
     * Same email can use LMS and /events with path-scoped dashboards.
     */
    function ensure_event_portal_access($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (! $user) {
            return false;
        }

        if (is_event_user($user)) {
            return true;
        }

        try {
            ensure_event_roles();
            $role = \App\Models\Role::query()
                ->where('name', \App\Services\EventRoleService::signupRoleName())
                ->first();
            if (! $role) {
                return false;
            }
            $user->roles()->syncWithoutDetaching([$role->id]);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('is_event_role_name')) {
    function is_event_role_name(?string $role): bool
    {
        $key = normalize_role_key($role);
        if ($key === '' || ! str_starts_with($key, 'event_')) {
            return false;
        }

        return in_array($key, event_role_names(), true);
    }
}

if (!function_exists('is_event_user')) {
    function is_event_user($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (! $user) {
            return false;
        }

        try {
            $names = $user->roles()->pluck('name')->all();
        } catch (\Throwable $e) {
            return false;
        }

        foreach ($names as $name) {
            if (is_event_role_name($name)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('portal_mailer')) {
    function portal_mailer(string $portal): string
    {
        $portal = strtolower(trim($portal));

        $mailer = match ($portal) {
            'events' => 'smtp_events',
            'journal' => 'smtp_journal',
            'consulting' => 'smtp_consulting',
            default => (string) (config('mail.default') ?: 'smtp'),
        };

        if ($mailer !== 'smtp' && ! is_array(config('mail.mailers.' . $mailer))) {
            return (string) (config('mail.default') ?: 'smtp');
        }

        return $mailer;
    }
}

if (!function_exists('portal_mail_from')) {
    /**
     * @return array{address:string,name:string}
     */
    function portal_mail_from(string $portal): array
    {
        $portal = strtolower(trim($portal));
        $fallback = [
            'address' => (string) (config('mail.from.address') ?: env('MAIL_FROM_ADDRESS') ?: ''),
            'name' => (string) (config('mail.from.name') ?: env('MAIL_FROM_NAME') ?: config('app.name')),
        ];
        if ($portal === 'events') {
            $fallback = [
                'address' => (string) (config('mail.events_from.address') ?: env('MAIL_EVENTS_FROM_ADDRESS') ?: 'events@eduberkeley.com'),
                'name' => (string) (config('mail.events_from.name') ?: env('MAIL_EVENTS_FROM_NAME') ?: 'Berkeley Events'),
            ];
        } elseif ($portal === 'journal') {
            $fallback = [
                'address' => (string) (config('mail.journal_from.address') ?: env('MAIL_JOURNAL_FROM_ADDRESS') ?: 'journals@eduberkeley.com'),
                'name' => (string) (config('mail.journal_from.name') ?: env('MAIL_JOURNAL_FROM_NAME') ?: 'Berkeley Journal'),
            ];
        } elseif ($portal === 'consulting') {
            $fallback = [
                'address' => (string) (config('mail.consulting_from.address') ?: env('MAIL_CONSULTING_FROM_ADDRESS') ?: 'consulting@eduberkeley.com'),
                'name' => (string) (config('mail.consulting_from.name') ?: env('MAIL_CONSULTING_FROM_NAME') ?: 'Berkeley Consulting'),
            ];
        }

        try {
            if (class_exists(\App\Models\SitePathBranding::class) && \App\Models\SitePathBranding::ensureTable()) {
                $branding = function_exists('resolve_site_path_branding')
                    ? resolve_site_path_branding($portal)
                    : null;
                $address = trim((string) ($branding->mail_from_address ?? ''));
                $name = trim((string) ($branding->mail_from_name ?? ''));
                if ($address !== '' && filter_var($address, FILTER_VALIDATE_EMAIL)) {
                    $fallback['address'] = $address;
                }
                if ($name !== '') {
                    $fallback['name'] = $name;
                }
            }
        } catch (\Throwable $e) {
        }

        return $fallback;
    }
}

if (!function_exists('portal_user_mailable')) {
    function portal_user_mailable($user, $subject, $body)
    {
        $prefix = function_exists('path_auth_prefix') ? path_auth_prefix() : '';
        if ($prefix === 'journal' && class_exists(\App\Mail\JournalMail::class)) {
            return new \App\Mail\JournalMail($user, $subject, $body);
        }
        if ($prefix === 'events' && class_exists(\App\Mail\EventMail::class)) {
            return new \App\Mail\EventMail($user, $subject, $body);
        }
        if ($prefix === 'consulting') {
            return new \App\Mail\UserMail($user, $subject, $body);
        }

        $useEvents = function_exists('is_event_user') && is_event_user($user);
        $useJournal = function_exists('is_journal_user') && is_journal_user($user);

        if ($useJournal && ! $useEvents && class_exists(\App\Mail\JournalMail::class)) {
            return new \App\Mail\JournalMail($user, $subject, $body);
        }
        if ($useEvents && class_exists(\App\Mail\EventMail::class)) {
            return new \App\Mail\EventMail($user, $subject, $body);
        }
        if ($useJournal && class_exists(\App\Mail\JournalMail::class)) {
            return new \App\Mail\JournalMail($user, $subject, $body);
        }

        return new \App\Mail\UserMail($user, $subject, $body);
    }
}

if (!function_exists('ensure_event_roles')) {
    function ensure_event_roles(): void
    {
        if (class_exists(\App\Services\EventRoleService::class)) {
            \App\Services\EventRoleService::ensureRoles();
        }
    }
}

if (!function_exists('is_consulting_user')) {
    function is_consulting_user($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (! $user || ! class_exists(\App\Services\ConsultingRoleService::class)) {
            return false;
        }

        try {
            $names = $user->roles()->pluck('name')->all();
        } catch (\Throwable $e) {
            return false;
        }

        foreach ($names as $name) {
            if (\App\Services\ConsultingRoleService::isConsultingRoleName($name)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('ensure_consulting_portal_access')) {
    function ensure_consulting_portal_access($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (! $user || ! class_exists(\App\Services\ConsultingRoleService::class)) {
            return false;
        }

        if (is_consulting_user($user)) {
            return true;
        }

        try {
            \App\Services\ConsultingRoleService::ensureRoles();
            $role = \App\Models\Role::query()
                ->where('name', \App\Services\ConsultingRoleService::signupRoleName())
                ->first();
            if (! $role) {
                return false;
            }
            $user->roles()->syncWithoutDetaching([$role->id]);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (! function_exists('cms_page_section_key')) {
    function cms_page_section_key(?string $section): string
    {
        $section = strtolower(trim((string) $section));

        return in_array($section, ['journal', 'events', 'consulting'], true) ? $section : 'school';
    }
}

if (! function_exists('cms_page_section_label')) {
    function cms_page_section_label(?string $section): string
    {
        return match (cms_page_section_key($section)) {
            'journal' => 'Journal',
            'events' => 'Events',
            'consulting' => 'Consulting',
            default => 'School',
        };
    }
}

if (! function_exists('cms_page_section')) {
    /**
     * Which site a CMS page belongs to, from its top parent URL.
     */
    function cms_page_section(mixed $page, mixed $lookup = null): string
    {
        $id = is_object($page) ? (int) ($page->id ?? 0) : (int) $page;
        $seen = [];

        for ($guard = 0; $id > 0 && $guard < 12 && ! isset($seen[$id]); $guard++) {
            $seen[$id] = true;
            $row = null;
            if ($lookup instanceof \Illuminate\Support\Collection) {
                $row = $lookup->get($id);
            } elseif (is_array($lookup)) {
                $row = $lookup[$id] ?? null;
            }
            if (! $row && is_object($page) && (int) ($page->id ?? 0) === $id) {
                $row = $page;
            }
            if (! $row && $lookup === null && class_exists(\App\Models\Page::class)) {
                $row = \App\Models\Page::query()->select(['id', 'parent_id', 'url'])->find($id);
            }
            if (! $row) {
                return 'school';
            }

            $url = strtolower(trim((string) ($row->url ?? '')));
            $parentId = (int) ($row->parent_id ?? 0);
            if ($parentId === 0) {
                if (in_array($url, ['journal', 'academic-journal'], true)) {
                    return 'journal';
                }
                if ($url === 'events') {
                    return 'events';
                }
                if ($url === 'consulting') {
                    return 'consulting';
                }

                return 'school';
            }

            $id = $parentId;
        }

        return 'school';
    }
}

if (! function_exists('cms_page_hub_id')) {
    function cms_page_hub_id(?string $section): ?int
    {
        $section = cms_page_section_key($section);
        if ($section === 'school' || ! class_exists(\App\Models\Page::class)) {
            return null;
        }

        $urls = $section === 'journal' ? ['journal', 'academic-journal'] : [$section];
        $id = \App\Models\Page::query()
            ->whereNull('parent_id')
            ->whereIn('url', $urls)
            ->value('id');

        return $id ? (int) $id : null;
    }
}

if (!function_exists('user_list_label')) {
    function user_list_label(string $type): string
    {
        $normalized = str_replace(['-', ' '], '_', strtolower($type));

        if (in_array($normalized, ['librarian', 'content_writer'], true)) {
            return 'Content Writers';
        }

        $journalLabels = [
            'journal_management' => 'Journal Management',
            'journal_administration' => 'Journal Administration',
            'journal_finance' => 'Journal Finance',
            'journal_it' => 'Journal IT',
            'journal_editorial' => 'Journal Editorial Team',
            'journal_quality' => 'Journal Quality Leads',
            'journal_author' => 'Journal Authors',
            'journal_reviewer' => 'Journal Reviewers',
            'journal_editor' => 'Journal Editors',
            'event_member' => 'Events Members',
            'event_attendee' => 'Event Attendees',
            'event_speaker' => 'Event Speakers',
            'event_sponsor' => 'Event Sponsors',
            'event_exhibitor' => 'Event Exhibitors',
            'event_award_nominee' => 'Award Nominees',
            'consulting_client' => 'Consulting Clients',
        ];
        if (isset($journalLabels[$normalized])) {
            return $journalLabels[$normalized];
        }

        return ucfirst(Str::plural($type));
    }
}

if (!function_exists('admin_can_delete')) {
    function admin_can_delete(): bool
    {
        return !is_restricted_panel_role(panel_role_name());
    }
}

if (!function_exists('admin_menu_allowed')) {
    function admin_menu_allowed(string $menu): bool
    {
        $role = normalize_panel_role(panel_role_name());

        if ($role === null || $role === 'admin') {
            return true;
        }

        $contentWriterMenus = [
            'dashboard', 'courses', 'training-calendar', 'school', 'categories',
            'pages', 'faq', 'seo', 'analytics', 'clients', 'assessments',
            'journal', 'events', 'consulting', 'stories', 'profile', 'logout',
        ];

        $accountantMenus = [
            'dashboard', 'courses', 'currency-rate-setup',
            'payments', 'payment-gateway', 'assessments', 'profile', 'logout',
        ];

        $instructorMenus = [
            'dashboard', 'study-materials', 'class-schedules', 'assessments', 'profile', 'history', 'logout',
        ];

        if ($role === 'instructor') {
            return in_array($menu, $instructorMenus, true);
        }
        if ($role === 'content_writer') {
            if (in_array($menu, $contentWriterMenus, true)) {
                return true;
            }

            $permissionMenus = [
                'analytics' => 'analytic-list',
            ];

            if (isset($permissionMenus[$menu])) {
                $user = panel_profile_user();

                return $user
                    && method_exists($user, 'hasPermission')
                    && $user->hasPermission($permissionMenus[$menu]);
            }

            return false;
        }

        if ($role === 'accountant') {
            return in_array($menu, $accountantMenus, true);
        }

        return true;
    }
}

if (!function_exists('audit_user_id')) {
    function audit_user_id(): ?int
    {
        if (Auth::guard('admin')->check()) {
            return Auth::guard('admin')->id();
        }

        return Auth::id();
    }
}

if (!function_exists('site_twitter_handle')) {
    function site_twitter_handle(): ?string
    {
        static $resolved = false;
        static $handle = null;

        if ($resolved) {
            return $handle ?: null;
        }

        $resolved = true;
        $configured = trim((string) env('TWITTER_SITE_HANDLE', ''));
        if ($configured !== '') {
            $handle = str_starts_with($configured, '@') ? $configured : '@' . $configured;

            return $handle;
        }

        try {
            $url = trim((string) (\App\Models\SiteSettings::value('twitter_url') ?? ''));
        } catch (\Throwable $e) {
            $url = '';
        }

        if ($url === '') {
            return null;
        }

        if (preg_match('/(?:twitter\.com|x\.com)\/(@?[\w]+)/i', $url, $matches)) {
            $handle = '@' . ltrim($matches[1], '@');

            return $handle;
        }

        $handle = str_starts_with($url, '@') ? $url : '@' . ltrim($url, '@');

        return $handle;
    }
}

if (!function_exists('panel_actor_display_name')) {
    function panel_actor_display_name(?string $name, ?string $email = null, ?string $username = null): string
    {
        $name = trim((string) $name);
        if ($name !== '') {
            return $name;
        }

        $username = trim((string) $username);
        if ($username !== '') {
            return $username;
        }

        $email = trim((string) $email);
        if ($email !== '' && str_contains($email, '@')) {
            return ucwords(str_replace(['.', '_', '-'], ' ', (string) \Illuminate\Support\Str::before($email, '@')));
        }

        return $email !== '' ? $email : '-';
    }
}

if (!function_exists('activity_action_label')) {
    function activity_action_label(?string $action): string
    {
        $action = trim((string) $action);
        $action = str_ireplace(' Logout', ' Log out', $action);

        if (preg_match('/^(Admin|Staff|User)\s+Login$/i', $action)) {
            return 'Login';
        }

        if (preg_match('/^(Admin|Staff|User)\s+Log out$/i', $action)) {
            return 'Log out';
        }

        return $action !== '' ? $action : '—';
    }
}

if (!function_exists('activity_is_profile_noise')) {
    /** Hide User Profile Loaded / Updated (and similar) for admin, instructor, and student history. */
    function activity_is_profile_noise(?string $action, ?string $item = null): bool
    {
        $hay = strtolower(trim((string) $action) . ' ' . trim((string) $item));
        if ($hay === '' || ! str_contains($hay, 'profile')) {
            return false;
        }

        return str_contains($hay, 'loaded')
            || str_contains($hay, 'updated')
            || str_contains($hay, 'opened');
    }
}

if (!function_exists('audit_user_name')) {
    function audit_user_name($model = null, $fallbackId = null): string
    {
        if ($model) {
            return panel_actor_display_name(
                $model->name ?? null,
                $model->email ?? null,
                $model->username ?? null
            );
        }

        if ($fallbackId) {
            $admin = \App\Models\Admin::find($fallbackId);
            if ($admin) {
                return panel_actor_display_name(
                    $admin->username ?? $admin->name ?? null,
                    $admin->email ?? null
                );
            }

            $user = \App\Models\User::find($fallbackId);
            if ($user) {
                return panel_actor_display_name($user->name ?? null, $user->email ?? null, $user->username ?? null);
            }
        }

        return 'Admin';
    }
}

if (!function_exists('image_alt')) {
    function image_alt(?string $alt, ?string $fallback = null, ?string $mediaPath = null): string
    {
        $alt = trim((string) $alt);
        if ($alt !== '') {
            return \Illuminate\Support\Str::limit($alt, 125, '');
        }

        if ($mediaPath && class_exists(\App\Models\MediaAsset::class)) {
            $asset = \App\Models\MediaAsset::forPath($mediaPath);
            if ($asset && trim((string) $asset->alt) !== '') {
                return \Illuminate\Support\Str::limit(trim((string) $asset->alt), 125, '');
            }
        }

        $fallback = trim((string) $fallback);
        if ($fallback !== '') {
            return \Illuminate\Support\Str::limit($fallback, 125, '');
        }

        return 'Image';
    }
}

if (!function_exists('media_asset_meta')) {
    /**
     * @return array{alt:?string,title:?string,caption:?string,description:?string}
     */
    function media_asset_meta(?string $path): array
    {
        $empty = ['alt' => null, 'title' => null, 'caption' => null, 'description' => null];
        if (! $path || ! class_exists(\App\Models\MediaAsset::class)) {
            return $empty;
        }

        $asset = \App\Models\MediaAsset::forPath($path);
        if (! $asset) {
            return $empty;
        }

        return [
            'alt' => $asset->alt,
            'title' => $asset->title,
            'caption' => $asset->caption,
            'description' => $asset->description ?? null,
        ];
    }
}

if (!function_exists('media_asset_related_paths')) {
    /**
     * Same image family: original + compress variants (-card / -thumb) across common extensions.
     *
     * @return array<int, string>
     */
    function media_asset_related_paths(?string $path): array
    {
        if (! class_exists(\App\Models\MediaAsset::class)) {
            return [];
        }

        $rel = \App\Models\MediaAsset::normalizePath($path);
        if ($rel === '') {
            return [];
        }

        $dir = trim(str_replace('\\', '/', dirname($rel)), '/.');
        $stem = (string) pathinfo(basename($rel), PATHINFO_FILENAME);
        $ext = strtolower((string) pathinfo(basename($rel), PATHINFO_EXTENSION));
        $baseStem = (string) preg_replace('/-(card|thumb|sm|md|lg|xl)$/i', '', $stem);
        $stems = array_values(array_unique(array_filter([
            $stem,
            $baseStem,
            $baseStem . '-card',
            $baseStem . '-thumb',
        ])));
        $exts = array_values(array_unique(array_filter([
            $ext,
            'webp',
            'jpg',
            'jpeg',
            'png',
            'avif',
        ])));

        $out = [$rel];
        foreach ($stems as $candidateStem) {
            foreach ($exts as $candidateExt) {
                $candidate = ($dir === '' ? '' : $dir . '/') . $candidateStem . '.' . $candidateExt;
                if ($candidate === $rel) {
                    continue;
                }
                if (is_file(public_path($candidate))) {
                    $out[] = $candidate;
                }
            }
        }

        return array_values(array_unique($out));
    }
}

if (!function_exists('sync_media_asset_from_path')) {
    /**
     * Reverse-sync: when a page/course saves Alternative Text (etc.), update Media library.
     *
     * @param  array{alt?:?string,title?:?string,caption?:?string,description?:?string}  $attrs
     */
    function sync_media_asset_from_path(?string $path, array $attrs): void
    {
        $path = trim((string) $path);
        if ($path === '' || ! class_exists(\App\Models\MediaAsset::class)) {
            return;
        }

        $clean = [];
        foreach (['alt', 'title', 'caption', 'description'] as $key) {
            if (! array_key_exists($key, $attrs)) {
                continue;
            }
            $value = trim((string) $attrs[$key]);
            if ($value !== '') {
                $clean[$key] = $value;
            }
        }
        if ($clean === []) {
            return;
        }

        try {
            foreach (media_asset_related_paths($path) as $related) {
                \App\Models\MediaAsset::upsertForPath($related, $clean);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('sync_media_asset_from_path failed: ' . $e->getMessage());
        }
    }
}

if (!function_exists('merge_image_alts')) {
    function merge_image_alts($existing, ?array $incoming): array
    {
        $merged = is_array($existing) ? $existing : (json_decode((string) $existing, true) ?: []);

        if (! is_array($incoming)) {
            return $merged;
        }

        foreach ($incoming as $key => $value) {
            $value = trim((string) $value);
            if ($value !== '') {
                $merged[$key] = \Illuminate\Support\Str::limit($value, 125, '');
            } else {
                unset($merged[$key]);
            }
        }

        return $merged;
    }
}

if (!function_exists('form_image_alt_value')) {
    function form_image_alt_value($model, string $key, ?string $oldKey = null): string
    {
        if ($oldKey !== null) {
            $fromOld = old($oldKey);
            if ($fromOld !== null) {
                return trim((string) $fromOld);
            }
        }

        if (! $model) {
            return '';
        }

        $alts = $model->image_alts ?? null;
        $parsed = is_array($alts) ? $alts : (json_decode((string) $alts, true) ?: []);

        return trim((string) data_get($parsed, $key, ''));
    }
}

if (!function_exists('seo_prepare_save_data')) {
    function seo_prepare_save_data(array $data): array
    {
        ensure_seo_focus_keyword_column_exists();
        ensure_seo_thumbnail_alt_column_exists();
        ensure_seo_robots_columns_exist();

        if (! \Illuminate\Support\Facades\Schema::hasColumn('pages_s_e_o_s', 'focus_keyword')) {
            unset($data['focus_keyword']);
        }

        if (! \Illuminate\Support\Facades\Schema::hasColumn('pages_s_e_o_s', 'thumbnail_alt')) {
            unset($data['thumbnail_alt']);
        }

        if (! \Illuminate\Support\Facades\Schema::hasColumn('pages_s_e_o_s', 'robots_index')) {
            unset($data['robots_index'], $data['robots_follow']);
        } else {
            $data['robots_index'] = in_array(($data['robots_index'] ?? 'index'), ['index', 'noindex'], true)
                ? $data['robots_index']
                : 'index';
            $data['robots_follow'] = in_array(($data['robots_follow'] ?? 'follow'), ['follow', 'nofollow'], true)
                ? $data['robots_follow']
                : 'follow';
        }

        return $data;
    }
}

if (!function_exists('ensure_seo_robots_columns_exist')) {
    function ensure_seo_robots_columns_exist(): bool
    {
        static $ready = null;

        if ($ready === true) {
            return true;
        }

        if ($ready === false) {
            return false;
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('pages_s_e_o_s')
                && ! \Illuminate\Support\Facades\Schema::hasColumn('pages_s_e_o_s', 'robots_index')) {
                \Illuminate\Support\Facades\Schema::table('pages_s_e_o_s', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('robots_index', 20)->default('index')->nullable();
                    $table->string('robots_follow', 20)->default('follow')->nullable();
                });
            }

            $ready = true;

            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Could not ensure SEO robots columns: ' . $e->getMessage());
            $ready = false;

            return false;
        }
    }
}

if (!function_exists('seo_robots_content')) {
    function seo_robots_content(?\App\Models\PagesSEO $seo): string
    {
        ensure_seo_robots_columns_exist();

        $index = 'index';
        $follow = 'follow';

        if ($seo) {
            $indexRaw = strtolower(preg_replace('/[^a-z]/', '', (string) ($seo->robots_index ?? 'index')) ?? 'index');
            $followRaw = strtolower(preg_replace('/[^a-z]/', '', (string) ($seo->robots_follow ?? 'follow')) ?? 'follow');
            $index = str_contains($indexRaw, 'noindex') ? 'noindex' : 'index';
            $follow = str_contains($followRaw, 'nofollow') ? 'nofollow' : 'follow';
        }

        return $index . ', ' . $follow;
    }
}

if (! function_exists('save_editor_robots_for')) {
    /**
     * Persist Index/Follow from the page or course editor. Defaults to index, follow.
     */
    function save_editor_robots_for(\App\Models\Page|\App\Models\Course $model, \Illuminate\Http\Request $request, bool $force = false): void
    {
        if (! $force && ! $request->exists('robots_index') && ! $request->exists('robots_follow')) {
            return;
        }

        ensure_seo_robots_columns_exist();

        $index = in_array((string) $request->input('robots_index', 'index'), ['index', 'noindex'], true)
            ? (string) $request->input('robots_index', 'index')
            : 'index';
        $follow = in_array((string) $request->input('robots_follow', 'follow'), ['follow', 'nofollow'], true)
            ? (string) $request->input('robots_follow', 'follow')
            : 'follow';

        $query = \App\Models\PagesSEO::query();
        if ($model instanceof \App\Models\Course) {
            $seo = $query->firstOrNew(['course_id' => $model->id]);
            $seo->course_id = $model->id;
            $seo->page_id = null;
            $fallbackTitle = (string) ($model->title ?? '');
        } else {
            $seo = $query->firstOrNew(['page_id' => $model->id]);
            $seo->page_id = $model->id;
            $seo->course_id = null;
            $fallbackTitle = (string) ($model->page_name ?? '');
        }

        $seo->robots_index = $index;
        $seo->robots_follow = $follow;
        if (trim((string) ($seo->title ?? '')) === '' && $fallbackTitle !== '') {
            $seo->title = $fallbackTitle;
        }
        $seo->save();
    }
}

if (! function_exists('seo_courses_hub_url')) {
    function seo_courses_hub_url(): string
    {
        return url('/courses');
    }
}

if (! function_exists('seo_organization_name')) {
    function seo_organization_name(): string
    {
        return (string) (config('seotools.meta.defaults.title') ?: config('app.name') ?: 'Berkeley Independent College');
    }
}

if (! function_exists('seo_organization_description')) {
    function seo_organization_description(): string
    {
        return (string) (config('seotools.meta.defaults.description') ?: 'Berkeley Independent College (EduBerkeley) offers professional qualifications, school programmes, and higher education taught with UK academic standards.');
    }
}

if (! function_exists('seo_is_home_href')) {
    function seo_is_home_href(?string $href): bool
    {
        $href = trim((string) $href);
        if ($href === '' || $href === '/' || $href === '#') {
            return true;
        }
        $path = parse_url($href, PHP_URL_PATH);
        $path = trim((string) ($path ?? ''), '/');

        return $path === '' || $path === 'home';
    }
}

if (! function_exists('seo_menu_parent_href')) {
    function seo_menu_parent_href(object $menu): string
    {
        $href = public_menu_href($menu->link ?? null);
        $childCount = 0;
        try {
            $childCount = (int) ($menu->children?->count() ?? 0);
        } catch (\Throwable $e) {
            $childCount = 0;
        }
        if ($childCount === 0 || ! seo_is_home_href($href)) {
            return $href !== '' ? $href : url('/');
        }

        $name = strtolower(trim((string) ($menu->name ?? '')));
        if (str_contains($name, 'degree') || str_contains($name, 'programme') || str_contains($name, 'program') || $name === 'courses') {
            return seo_courses_hub_url();
        }
        if (str_contains($name, 'college')) {
            return url('/college');
        }

        foreach (($menu->children ?? []) as $child) {
            $childHref = public_menu_href($child->link ?? null);
            if (! seo_is_home_href($childHref)) {
                return $childHref;
            }
        }

        return $href !== '' ? $href : url('/');
    }
}

if (! function_exists('public_menu_href')) {
    function public_menu_href(?string $link): string
    {
        $link = trim((string) $link);
        if ($link === '' || $link === '#') {
            return $link;
        }

        $preferredHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        $linkHost = strtolower((string) parse_url($link, PHP_URL_HOST));
        $barePreferred = preg_replace('/^www\./', '', $preferredHost) ?: $preferredHost;
        $ownHosts = array_values(array_unique(array_filter([
            $preferredHost,
            $barePreferred,
            $barePreferred !== '' ? 'www.' . $barePreferred : '',
            'eduberkeley.com',
            'www.eduberkeley.com',
            'berkeleyschool.org',
            'www.berkeleyschool.org',
        ])));
        $isOwnHost = $linkHost === '' || in_array($linkHost, $ownHosts, true);

        if ($preferredHost && $linkHost && strcasecmp($linkHost, $preferredHost) !== 0 && in_array($linkHost, $ownHosts, true)) {
            $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';
            $urlPath = parse_url($link, PHP_URL_PATH) ?: '/';
            $query = parse_url($link, PHP_URL_QUERY);
            $link = $scheme . '://' . $preferredHost . $urlPath . ($query ? '?' . $query : '');
        }

        if ($isOwnHost) {
            $path = parse_url($link, PHP_URL_PATH);
            $path = ltrim(strtolower((string) ($path !== null && $path !== '' ? $path : $link)), '/');

            if ($path === 'home' || $path === 'index.php' || $path === 'index.html') {
                return url('/');
            }
            if ($path === 'legal' || $path === 'course/legal') {
                return url('/legal');
            }
            if ($path === 'berkeley-girls/sixth-form' || $path === 'berkeley-girls/sixth-form/') {
                return url('/sixth-form');
            }
            if ($path === 'search-courses' || $path === 'search_courses') {
                return url('/search');
            }
            if ($path === 'course-index') {
                return url('/courses');
            }
            if ($path === 'igcse') {
                return url('/category/igcse');
            }
        }

        $isAbsolute = str_starts_with($link, '/')
            || str_starts_with($link, '#')
            || str_starts_with($link, 'mailto:')
            || str_starts_with($link, 'tel:')
            || (bool) preg_match('~^(?:https?:)?//~i', $link);

        if (! $isAbsolute) {
            return url('/' . ltrim($link, '/'));
        }

        return $link;
    }
}

if (! function_exists('menu_link_target')) {
    function menu_link_target($menu): string
    {
        if (is_object($menu) && method_exists($menu, 'opensInNewTab') && $menu->opensInNewTab()) {
            return '_blank';
        }

        return '_self';
    }
}

if (! function_exists('disabled_public_page_paths')) {
    /**
     * Full public paths of disabled CMS pages, used to hide those links from every site menu.
     *
     * @return list<string>
     */
    function disabled_public_page_paths(): array
    {
        static $paths = null;
        if (is_array($paths)) {
            return $paths;
        }

        $paths = [];
        if (! function_exists('pages_status_enabled') || ! pages_status_enabled()) {
            return $paths;
        }

        try {
            $pages = \App\Models\Page::query()->where('status', 0)->with('parent')->get();
            foreach ($pages as $page) {
                $full = strtolower(trim((string) $page->full_url, '/'));
                if ($full !== '') {
                    $paths[] = $full;
                }
            }
        } catch (\Throwable $e) {
            $paths = [];
        }

        return $paths = array_values(array_unique($paths));
    }
}

if (! function_exists('menu_link_points_to_disabled_page')) {
    function menu_link_points_to_disabled_page(?string $link): bool
    {
        $link = trim((string) $link);
        if ($link === '' || $link === '#' || str_starts_with($link, 'mailto:') || str_starts_with($link, 'tel:')) {
            return false;
        }

        $href = function_exists('public_menu_href') ? public_menu_href($link) : $link;
        $path = parse_url($href, PHP_URL_PATH);
        $path = strtolower(trim((string) ($path !== null && $path !== '' ? $path : $href), '/'));
        if ($path === '' || $path === 'home') {
            return false;
        }

        return in_array($path, disabled_public_page_paths(), true);
    }
}

if (! function_exists('public_menus_without_disabled_pages')) {
    function public_menus_without_disabled_pages($menus)
    {
        return collect($menus)->map(function ($menu) {
            $children = collect($menu->children ?? [])->reject(function ($child) {
                return menu_link_points_to_disabled_page($child->link ?? null);
            })->values();
            if (is_object($menu) && method_exists($menu, 'setRelation')) {
                $menu->setRelation('children', $children);
            } elseif (is_object($menu)) {
                $menu->children = $children;
            }

            return $menu;
        })->reject(function ($menu) {
            $hasChildren = collect($menu->children ?? [])->isNotEmpty();

            return ! $hasChildren && menu_link_points_to_disabled_page($menu->link ?? null);
        })->values();
    }
}

if (! function_exists('rewrite_public_hrefs')) {
    function rewrite_public_hrefs(string $html): string
    {
        $html = preg_replace('#href=(["\'])(?:\./)?legal\1#i', 'href=$1/legal$1', $html) ?? $html;
        $html = preg_replace('#href=(["\'])(?:\./)?home/?\1#i', 'href=$1/$1', $html) ?? $html;
        $html = preg_replace('#href=(["\'])(?:\./)?search[-_]courses/?\1#i', 'href=$1/search$1', $html) ?? $html;
        $html = preg_replace('#href=(["\'])(?:https?://(?:www\.)?eduberkeley\.com)?/course-index/?\1#i', 'href=$1/courses$1', $html) ?? $html;
        $html = preg_replace('#href=(["\'])(?:https?://(?:www\.)?eduberkeley\.com)?/igcse/?\1#i', 'href=$1/category/igcse$1', $html) ?? $html;

        return preg_replace(
            '#href=(["\'])(?:\./)?berkeley-girls/sixth-form/?\1#i',
            'href=$1/sixth-form$1',
            $html
        ) ?? $html;
    }
}

if (! function_exists('seo_is_utility_path')) {
    function seo_is_utility_path(?string $path = null): bool
    {
        $path = strtolower(trim($path ?? request()->path(), '/'));
        $prefixes = [
            'cart', 'checkout', 'login', 'register', 'password', 'search',
            'search-courses', 'search_courses',
            'agenda_search', 'faculty_search', 'user', 'approval-notice',
            'thank-you-for-registering', 'page-not-found', 'installments/payment-success',
        ];
        foreach ($prefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('resolve_public_page_by_path')) {
    /**
     * Resolve a public CMS page the same way WelcomeController does (leaf slug + full_url match).
     * Nested paths like research/digital-mental-health must not fall through as "missing"
     * or SetSEO will force noindex while the sitemap still lists them.
     */
    function resolve_public_page_by_path(string $path): ?\App\Models\Page
    {
        $path = trim(str_replace('\\', '/', $path), '/');
        if ($path === '') {
            return null;
        }

        $parts = explode('/', $path);
        $leaf = (string) end($parts);

        $query = \App\Models\Page::query()->where('url', $leaf);
        if (\Illuminate\Support\Facades\Schema::hasColumn('pages', 'status')) {
            $query->where('status', 1);
        }

        $candidates = $query
            ->with(['parent', 'seo', 'faqs'])
            ->withCount('sections')
            ->orderByDesc('sections_count')
            ->orderByDesc('id')
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        // Prefer the page whose full nested URL matches the request
        // (e.g. /events → root hub, not /research/events).
        $exact = $candidates->first(function ($page) use ($path) {
            return strcasecmp(trim((string) $page->full_url, '/'), $path) === 0;
        });

        if ($exact) {
            return $exact;
        }

        if (count($parts) > 1) {
            return null;
        }

        return $candidates->first();
    }
}

if (! function_exists('seo_preferred_canonical')) {
    function seo_preferred_canonical(?\Illuminate\Http\Request $request = null): string
    {
        $request = $request ?: request();
        $base = rtrim((string) config('app.url'), '/');
        $path = '/' . ltrim((string) $request->getPathInfo(), '/');
        if ($path === '/') {
            return $base . '/';
        }
        $trimmed = trim($path, '/');
        if ($trimmed === 'course-index') {
            return $base . '/courses';
        }

        return $base . rtrim($path, '/');
    }
}

if (! function_exists('seo_document_language')) {
    /**
     * @return array{lang: string, dir: ?string}
     */
    function seo_document_language(?string $path = null, ?string $text = null): array
    {
        $path = strtolower(trim($path ?? request()->path(), '/'));
        $text = (string) $text;
        if (preg_match('~(^|/|-)arabic(/|-|$)|(^|/)ar(/|$)|in-arabic~', $path) || preg_match('/\p{Arabic}/u', $text)) {
            // Keep document layout LTR so course banners (image on the right) stay visible.
            // RTL is applied on text islands in the view.
            return ['lang' => 'ar', 'dir' => null];
        }
        if (preg_match('~(^|/|-)chinese(/|-|$)|(^|/|-)zh(-hans|-cn|-tw)?(/|-|$)~', $path) || preg_match('/\p{Han}/u', $text)) {
            return ['lang' => 'zh-Hans', 'dir' => null];
        }

        return ['lang' => 'en', 'dir' => null];
    }
}

if (! function_exists('seo_hreflang_alternates')) {
    /**
     * @return array<string, string>
     */
    function seo_hreflang_alternates(?string $path = null, ?string $text = null): array
    {
        static $memo = [];
        $path = trim($path ?? request()->path(), '/');
        $memoKey = $path . "\0" . (string) $text;
        if (array_key_exists($memoKey, $memo)) {
            return $memo[$memoKey];
        }

        $isCourse = str_starts_with(strtolower($path), 'course/');
        $slug = $isCourse ? substr($path, strlen('course/')) : $path;
        $lang = seo_document_language($slug, $text)['lang'];
        $base = rtrim((string) config('app.url'), '/');
        $self = $isCourse ? $base . '/course/' . ltrim($slug, '/') : ($path === '' ? $base . '/' : $base . '/' . $path);

        $root = preg_replace('/-(in-)?(arabic|chinese|ar|zh-hans|zh)$/i', '', $slug) ?: $slug;
        $candidates = [
            'en' => $root,
            'ar' => $root . '-arabic',
            'zh-Hans' => $root . '-chinese',
        ];

        $links = [];
        foreach ($candidates as $hreflang => $candidate) {
            if ($candidate === '') {
                continue;
            }
            $href = seo_hreflang_live_url($isCourse, $candidate, $base);
            if ($href) {
                $links[$hreflang] = $href;
            }
        }

        $links[$lang] = $self;
        $links['x-default'] = $links['en'] ?? $self;

        return $memo[$memoKey] = $links;
    }
}

if (! function_exists('seo_hreflang_live_url')) {
    function seo_hreflang_live_url(bool $isCourse, string $candidate, string $base): ?string
    {
        if ($isCourse) {
            $course = \App\Models\Course::where('slug', $candidate)->with('seo')->first();
            if (! $course) {
                return null;
            }
            if ($course->seo && strtolower((string) ($course->seo->robots_index ?? 'index')) === 'noindex') {
                return null;
            }

            return $base . '/course/' . $candidate;
        }

        $page = \App\Models\Page::where('url', $candidate)->with('seo')->first();
        if (! $page) {
            return null;
        }
        if (pages_status_enabled() && \Illuminate\Support\Facades\Schema::hasColumn('pages', 'status') && (int) $page->status !== 1) {
            return null;
        }
        if (seo_page_is_empty($page)) {
            return null;
        }
        if ($page->seo && strtolower((string) ($page->seo->robots_index ?? 'index')) === 'noindex') {
            return null;
        }

        return $base . '/' . trim((string) $page->full_url, '/');
    }
}

if (! function_exists('seo_page_is_empty')) {
    function seo_page_is_empty(\App\Models\Page $page): bool
    {
        if (! $page->relationLoaded('sections') && ! isset($page->sections_count)) {
            $page->loadCount('sections');
        }
        if ((int) ($page->sections_count ?? $page->sections?->count() ?? 0) === 0) {
            return true;
        }

        $page->loadMissing('sections');
        $blob = '';
        foreach ($page->sections as $section) {
            $data = $section->data;
            if (is_string($data)) {
                $decoded = json_decode($data, true);
                $data = is_array($decoded) ? $decoded : $data;
            }
            $blob .= ' ' . (is_array($data) ? json_encode($data) : (string) $data);
        }
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($blob)));
        $text = preg_replace('/\b(null|true|false|section_type|orderby|category|id|https?|www|jpg|jpeg|png|gif|webp|svg)\b/i', '', $text);
        $text = preg_replace('~https?://\S+~i', '', (string) $text);

        return mb_strlen(trim((string) $text)) < 40;
    }
}

if (! function_exists('seo_menu_linked_paths')) {
    /**
     * @return array<int, string>
     */
    function seo_menu_linked_paths(): array
    {
        static $paths = null;
        if (is_array($paths)) {
            return $paths;
        }
        $paths = [''];
        try {
            foreach (\App\Models\Menu::query()->pluck('link') as $link) {
                $href = public_menu_href((string) $link);
                $path = parse_url($href, PHP_URL_PATH);
                $paths[] = strtolower(trim((string) ($path ?: $href), '/'));
            }
        } catch (\Throwable $e) {
            return $paths;
        }

        return $paths = array_values(array_unique($paths));
    }
}

if (! function_exists('seo_path_is_menu_linked')) {
    function seo_path_is_menu_linked(string $path): bool
    {
        $path = strtolower(trim($path, '/'));
        if ($path === '' || $path === 'courses' || $path === 'course-index') {
            return true;
        }
        foreach (seo_menu_linked_paths() as $item) {
            if ($item === $path) {
                return true;
            }
            if ($item !== '' && (str_ends_with('/' . $item, '/' . $path) || str_ends_with('/' . $path, '/' . $item))) {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('seo_sanitize_public_html')) {
    function seo_sanitize_public_html(string $html): string
    {
        $html = preg_replace_callback('/(<body\b[^>]*>)(.*)(<\/body>)/is', static function (array $m) {
            $body = preg_replace('/<title\b[^>]*>.*?<\/title>/is', '', $m[2]) ?? $m[2];

            return $m[1] . $body . $m[3];
        }, $html) ?? $html;

        $html = seo_fix_public_anchors($html);
        $html = seo_ensure_image_alts($html);

        return seo_add_responsive_srcset($html);
    }
}

if (! function_exists('seo_fix_public_anchors')) {
    function seo_fix_public_anchors(string $html): string
    {
        $html = preg_replace('/<a\b[^>]*>\s*<\/a>/iu', '', $html) ?? $html;

        return preg_replace_callback(
            '/\bhref=(["\'])([^"\']*?\/course\/)([^"\']+)\1/i',
            static function (array $m) {
                $slug = html_entity_decode(rawurldecode($m[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (! preg_match('/\s|%20/i', $slug)) {
                    return $m[0];
                }
                $clean = \Illuminate\Support\Str::slug(str_replace('%20', ' ', $slug));

                return $clean !== '' ? 'href=' . $m[1] . $m[2] . $clean . $m[1] : $m[0];
            },
            $html
        ) ?? $html;
    }
}

if (! function_exists('seo_ensure_image_alts')) {
    function seo_ensure_image_alts(string $html): string
    {
        return preg_replace_callback('/<img\b([^>]*?)>/i', static function (array $m) {
            $attrs = $m[1];
            if (preg_match('/\balt\s*=/i', $attrs)) {
                return $m[0];
            }
            $fallback = '';
            if (preg_match('/\ssrc=["\']([^"\']+)["\']/i', $attrs, $srcMatch)) {
                $base = pathinfo((string) parse_url($srcMatch[1], PHP_URL_PATH), PATHINFO_FILENAME);
                $label = trim((string) preg_replace('/[-_]+/', ' ', (string) $base));
                $letters = trim((string) preg_replace('/\d+/', '', $label));
                if (mb_strlen($letters) >= 3) {
                    $fallback = $label;
                }
            }

            return '<img' . rtrim($attrs) . ' alt="' . e($fallback) . '">';
        }, $html) ?? $html;
    }
}

if (! function_exists('seo_is_ui_chrome_image')) {
    /** Logos, icons, SVGs, and other UI chrome — never force content-photo aspect ratios. */
    function seo_is_ui_chrome_image(string $rel, string $attrs = ''): bool
    {
        $rel = strtolower(str_replace('\\', '/', $rel));
        $attrs = strtolower($attrs);
        if (str_ends_with($rel, '.svg')) {
            return true;
        }
        if (preg_match('/(?:^|\/)(?:logo|white_logo|favicon|whatsapp|icon|sprite|badge)[^\/]*$/i', basename($rel))) {
            return true;
        }
        if (preg_match('/(?:logo|whatsapp|favicon|icon|wa-float|navbar|header-logo|footer-logo)/i', $rel . ' ' . $attrs)) {
            return true;
        }
        if (str_contains($rel, 'frontend/images/svgs/') || str_contains($rel, 'frontend/images/pngs/header-logo')) {
            return true;
        }

        return false;
    }
}

if (! function_exists('seo_add_responsive_srcset')) {
    function seo_add_responsive_srcset(string $html): string
    {
        return preg_replace_callback('/<img\b([^>]*?)>/i', static function (array $m) {
            $attrs = $m[1];
            if (! preg_match('/\ssrc=["\']([^"\']+)["\']/i', $attrs, $srcMatch)) {
                return $m[0];
            }
            $src = html_entity_decode($srcMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $srcHost = strtolower((string) parse_url($src, PHP_URL_HOST));
            if ($srcHost !== '') {
                $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
                $ownHosts = array_values(array_filter([
                    $appHost,
                    $appHost !== '' ? 'www.' . $appHost : '',
                    'eduberkeley.com',
                    'www.eduberkeley.com',
                    'berkeleyschool.org',
                    'www.berkeleyschool.org',
                ]));
                if (! in_array($srcHost, $ownHosts, true)) {
                    return $m[0];
                }
            }
            $path = parse_url($src, PHP_URL_PATH) ?: $src;
            $path = ltrim((string) $path, '/');
            if (str_starts_with($path, 'public/')) {
                $path = substr($path, 7);
            }

            $rel = function_exists('normalize_public_media_relative_path')
                ? (normalize_public_media_relative_path($path) ?: $path)
                : $path;
            if (function_exists('prefer_compressed_library_relative')) {
                $rel = prefer_compressed_library_relative($rel);
            }

            // Strip previously injected generic photo aspect-ratio (shrinks logos,
            // distorts WhatsApp icons, and opens white gaps under banners).
            if (preg_match('/\sstyle=(["\'])(.*?)\1/i', $attrs, $styleMatch)) {
                $style = $styleMatch[2];
                $hadFakeRatio = (bool) preg_match('/aspect-ratio\s*:\s*8\s*\/\s*5/i', $style);
                $cleaned = trim((string) preg_replace('/(?:^|;)\s*aspect-ratio\s*:\s*8\s*\/\s*5\s*/i', ';', $style), '; ');
                if ($hadFakeRatio) {
                    $cleaned = trim((string) preg_replace('/(?:^|;)\s*height\s*:\s*auto\s*/i', ';', $cleaned), '; ');
                }
                $cleaned = trim((string) preg_replace('/;;+/', ';', $cleaned), '; ');
                if ($cleaned === '') {
                    $attrs = preg_replace('/\sstyle=(["\']).*?\1/i', '', $attrs, 1) ?? $attrs;
                } elseif ($cleaned !== $style) {
                    $attrs = preg_replace('/\sstyle=(["\']).*?\1/i', ' style="' . e($cleaned) . '"', $attrs, 1) ?? $attrs;
                }
            }

            if (seo_is_ui_chrome_image($rel, $attrs)) {
                // Keep authoring width/height/CSS intact for logos & icons.
                $compressedUrl = asset($rel);
                if ($compressedUrl !== $src) {
                    $attrs = preg_replace('/\ssrc=["\'][^"\']+["\']/i', ' src="' . e($compressedUrl) . '"', $attrs, 1) ?? $attrs;
                }
                // Drop bogus content srcset/sizes left from older sanitizer passes.
                $attrs = preg_replace('/\ssrcset=["\'][^"\']*["\']/i', '', $attrs) ?? $attrs;
                $attrs = preg_replace('/\ssizes=["\'][^"\']*["\']/i', '', $attrs) ?? $attrs;

                return '<img' . rtrim($attrs) . '>';
            }

            $compressedUrl = asset($rel);
            if ($compressedUrl !== $src) {
                $attrs = preg_replace('/\ssrc=["\'][^"\']+["\']/i', ' src="' . e($compressedUrl) . '"', $attrs, 1) ?? $attrs;
            }

            // Only add missing dimensions for content photos — never invent 8/5 on UI chrome.
            if (! preg_match('/\bwidth\s*=/i', $attrs)) {
                $attrs .= ' width="800"';
            }
            if (! preg_match('/\bheight\s*=/i', $attrs)) {
                $attrs .= ' height="500"';
            }

            $srcset = '';
            if (stripos($attrs, 'srcset=') === false) {
                $srcset = app(\App\Services\ImageOptimizationService::class)->srcsetForPublicPath($rel) ?: '';
                if ($srcset === '' && preg_match('/\.(jpe?g|png|webp)$/i', $rel)) {
                    $srcset = $compressedUrl . ' 800w';
                }
                if ($srcset !== '') {
                    $attrs .= ' srcset="' . e($srcset) . '" sizes="(max-width: 768px) 100vw, 1200px"';
                }
            }

            $img = '<img' . rtrim($attrs) . '>';
            $webp = app(\App\Services\ImageOptimizationService::class)->webpUrl($rel);
            if ($webp && stripos($m[0], 'image/webp') === false && ! str_ends_with(strtolower($rel), '.webp')) {
                return '<picture><source srcset="' . e($webp) . '" type="image/webp">' . $img . '</picture>';
            }

            return $img;
        }, $html) ?? $html;
    }
}

if (!function_exists('ensure_seo_focus_keyword_column_exists')) {
    function ensure_seo_focus_keyword_column_exists(): bool
    {
        static $ready = null;

        if ($ready === true) {
            return true;
        }

        if ($ready === false) {
            return false;
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('pages_s_e_o_s')
                && ! \Illuminate\Support\Facades\Schema::hasColumn('pages_s_e_o_s', 'focus_keyword')) {
                \Illuminate\Support\Facades\Schema::table('pages_s_e_o_s', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('focus_keyword', 80)->nullable()->after('meta_description');
                });
            }

            $ready = true;

            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Could not ensure focus_keyword column: ' . $e->getMessage());
            $ready = false;

            return false;
        }
    }
}

if (!function_exists('ensure_seo_thumbnail_alt_column_exists')) {
    function ensure_seo_thumbnail_alt_column_exists(): bool
    {
        static $ready = null;

        if ($ready === true) {
            return true;
        }

        if ($ready === false) {
            return false;
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('pages_s_e_o_s')
                && ! \Illuminate\Support\Facades\Schema::hasColumn('pages_s_e_o_s', 'thumbnail_alt')) {
                \Illuminate\Support\Facades\Schema::table('pages_s_e_o_s', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('thumbnail_alt', 255)->nullable();
                });
            }

            $ready = true;

            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Could not ensure thumbnail_alt column: ' . $e->getMessage());
            $ready = false;

            return false;
        }
    }
}

if (!function_exists('ensure_image_alt_columns_exist')) {
    function ensure_image_alt_columns_exist(): bool
    {
        static $ready = null;

        if ($ready === true) {
            return true;
        }

        if ($ready === false) {
            return false;
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('courses')
                && ! \Illuminate\Support\Facades\Schema::hasColumn('courses', 'image_alts')) {
                \Illuminate\Support\Facades\Schema::table('courses', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->json('image_alts')->nullable();
                });
            }

            if (\Illuminate\Support\Facades\Schema::hasTable('course_dynamic_labels')
                && ! \Illuminate\Support\Facades\Schema::hasColumn('course_dynamic_labels', 'image_alts')) {
                \Illuminate\Support\Facades\Schema::table('course_dynamic_labels', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->json('image_alts')->nullable();
                });
            }

            $ready = true;

            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Could not ensure image_alts columns: ' . $e->getMessage());
            $ready = false;

            return false;
        }
    }
}

if (!function_exists('request_image_alts')) {
    function request_image_alts(\Illuminate\Http\Request $request, string $dotKey): ?array
    {
        $value = $request->input($dotKey);

        if (is_array($value)) {
            return $value;
        }

        if ($dotKey === 'label.image_alts') {
            $label = $request->input('label');

            if (is_array($label) && is_array($label['image_alts'] ?? null)) {
                return $label['image_alts'];
            }
        }

        if ($dotKey === 'image_alts' && is_array($request->input('image_alts'))) {
            return $request->input('image_alts');
        }

        return null;
    }
}

if (!function_exists('persist_model_image_alts')) {
    function persist_model_image_alts($model, ?array $incoming): bool
    {
        if (! $model || ! is_array($incoming)) {
            return false;
        }

        $model->setAttribute('image_alts', merge_image_alts($model->image_alts ?? null, $incoming));

        try {
            $ok = $model->save();
            if ($ok && function_exists('sync_media_asset_from_path')) {
                foreach ($incoming as $key => $alt) {
                    $alt = trim((string) $alt);
                    if ($alt === '') {
                        continue;
                    }
                    $path = null;
                    if ($key === 'image_text_2col') {
                        $twoCol = $model->image_text_2col_card ?? null;
                        if (is_string($twoCol)) {
                            $decoded = json_decode($twoCol, true);
                            $twoCol = is_array($decoded) ? $decoded : null;
                        }
                        $path = is_array($twoCol) ? ($twoCol['image'] ?? null) : null;
                    } elseif (is_object($model) && isset($model->{$key})) {
                        $path = $model->{$key};
                    }
                    if (is_string($path) && $path !== '') {
                        sync_media_asset_from_path($path, ['alt' => $alt]);
                    }
                }
            }

            return $ok;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning(
                'Failed to save image_alts on ' . $model->getTable() . ': ' . $e->getMessage()
            );

            return false;
        }
    }
}

if (!function_exists('label_request_has_content')) {
    function label_request_has_content(?array $labelData): bool
    {
        if (! is_array($labelData) || $labelData === []) {
            return false;
        }

        foreach ($labelData as $key => $value) {
            if ($key === 'image_alts' && is_array($value)) {
                foreach ($value as $alt) {
                    if (trim((string) $alt) !== '') {
                        return true;
                    }
                }

                continue;
            }

            if (is_array($value)) {
                if ($value !== []) {
                    return true;
                }

                continue;
            }

            if ($value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('pages_status_enabled')) {
    function pages_status_enabled(): bool
    {
        static $enabled = null;

        if ($enabled === null) {
            $enabled = \Illuminate\Support\Facades\Schema::hasColumn('pages', 'status');
        }

        return $enabled;
    }
}

if (!function_exists('normalize_page_status')) {
    function normalize_page_status(mixed $value): int
    {
        if (in_array($value, ['disable', 'disabled', '0', 0, false], true)) {
            return 0;
        }

        return 1;
    }
}

if (!function_exists('save_uploaded_profile_image')) {
    function save_uploaded_profile_image(
        \Illuminate\Http\Request $request,
        string $field = 'image',
        ?string $currentPath = null
    ): ?string {
        $alternateFields = $field === 'image'
            ? ['local_file_input']
            : [];

        foreach (array_merge([$field], $alternateFields) as $uploadField) {
            if ($request->hasFile($uploadField)) {
                $file = $request->file($uploadField);
                $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $extension = $file->getClientOriginalExtension();
                $fileName = \Illuminate\Support\Str::slug($originalName) . '-' . time() . '.' . $extension;
                $destinationPath = public_path('images/profiles/');

                if (! is_dir($destinationPath)) {
                    mkdir($destinationPath, 0755, true);
                }

                public_upload_move($file, $destinationPath, $fileName, lms_profile_image_max_kb());

                if ($currentPath && $currentPath !== 'images/profiles/' . $fileName) {
                    forget_public_upload($currentPath);
                }

                return 'images/profiles/' . $fileName;
            }
        }

        if ($request->boolean('remove_image')) {
            if ($currentPath) {
                forget_public_upload($currentPath);
            }

            return '';
        }

        if ($request->filled('image_path')) {
            $rawPath = trim(str_replace('\\', '/', (string) $request->input('image_path')));
            $normalized = normalize_profile_image_path($rawPath);

            if ($normalized === null) {
                return $currentPath;
            }

            $hasUpload = collect(array_merge([$field], $alternateFields, ['image', 'local_file_input']))
                ->contains(fn (string $uploadField) => $request->hasFile($uploadField));

            if (
                ! $hasUpload
                && ! str_contains($rawPath, '/')
                && $currentPath !== null
                && basename($currentPath) !== basename($rawPath)
            ) {
                return $currentPath;
            }

            return $normalized;
        }

        $submittedCurrent = $request->input('current_image');
        if (is_string($submittedCurrent) && trim($submittedCurrent) !== '') {
            return normalize_profile_image_path($submittedCurrent) ?? $currentPath;
        }

        return $currentPath;
    }
}

if (!function_exists('set_profile_image_column')) {
    function set_profile_image_column($model, string $column, mixed $value): void
    {
        if (! $model) {
            return;
        }

        if (in_array($model->getTable(), ['users', 'admins'], true)) {
            $model->setAttribute($column, $value);

            return;
        }

        assign_column_if_exists($model, $column, $value);
    }
}

if (!function_exists('apply_profile_image_from_request')) {
    function apply_profile_image_from_request(
        $model,
        \Illuminate\Http\Request $request,
        string $field = 'image',
        string $column = 'image'
    ): void {
        if (! $model) {
            return;
        }

        $currentPath = normalize_profile_image_path($model->{$column} ?? null);
        $submittedCurrent = $request->input('current_image');

        if (is_string($submittedCurrent) && trim($submittedCurrent) !== '') {
            $currentPath = normalize_profile_image_path($submittedCurrent) ?? $currentPath;
        }

        $newPath = save_uploaded_profile_image($request, $field, $currentPath);

        if ($newPath === null) {
            if ($currentPath !== null) {
                set_profile_image_column($model, $column, $currentPath);
            }

            return;
        }

        if ($newPath === '') {
            set_profile_image_column($model, $column, null);

            return;
        }

        set_profile_image_column($model, $column, $newPath);
    }
}

if (!function_exists('assign_column_if_exists')) {
    function assign_column_if_exists($model, string $column, mixed $value): void
    {
        if (! $model) {
            return;
        }

        $table = $model->getTable();

        if (\Illuminate\Support\Facades\Schema::hasColumn($table, $column)) {
            $model->setAttribute($column, $value);
        }
    }
}

if (!function_exists('stored_image_alt')) {
    function stored_image_alt($model, string $key, ?string $fallback = null): string
    {
        if (! $model) {
            return image_alt(null, $fallback);
        }

        $alts = $model->image_alts ?? null;

        return image_alt(data_get(is_array($alts) ? $alts : (json_decode((string) $alts, true) ?: []), $key), $fallback);
    }
}

if (!function_exists('course_image_alt')) {
    function course_image_alt($course, string $imageKey, ?string $sectionFallback = null): string
    {
        $fallback = $sectionFallback ?? $course?->title ?? 'Course image';

        if ($imageKey === 'overview_img') {
            return stored_image_alt($course, 'overview_img', $fallback);
        }

        return stored_image_alt($course?->dynamicLabel, $imageKey, $fallback);
    }
}

if (!function_exists('activity_audience_for_role')) {
    function activity_audience_for_role(?string $role): string
    {
        $normalized = normalize_panel_role($role);

        if (in_array($normalized, ['admin', 'instructor', 'content_writer', 'accountant'], true)) {
            return 'staff';
        }

        return 'student';
    }
}

if (!function_exists('course_instructor_ids')) {
    function course_instructor_ids($course): array
    {
        if (! $course) {
            return [];
        }

        $raw = method_exists($course, 'getRawOriginal')
            ? ($course->getRawOriginal('instructor_id') ?? $course->instructor_id)
            : ($course->instructor_id ?? null);

        if (is_array($raw)) {
            return array_values(array_filter(array_map('intval', $raw)));
        }

        if (is_string($raw)) {
            $trimmed = trim($raw);

            if ($trimmed !== '' && str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    return array_values(array_filter(array_map('intval', $decoded)));
                }
            }

            return array_values(array_filter(array_map('intval', explode(',', $raw))));
        }

        if (is_numeric($raw)) {
            $id = (int) $raw;

            return $id > 0 ? [$id] : [];
        }

        return [];
    }
}

if (!function_exists('course_details_url')) {
    function course_details_url($course): ?string
    {
        if (! $course) {
            return null;
        }

        $key = trim((string) ($course->slug ?? ''));
        if ($key === '') {
            $key = (string) ($course->id ?? '');
        }

        return $key !== '' ? route('course.details', ['course' => $key]) : null;
    }
}

if (!function_exists('page_public_url')) {
    function page_public_url($page): ?string
    {
        if (! $page) {
            return null;
        }

        if (method_exists($page, 'loadMissing')) {
            $page->loadMissing('parent');
        }

        $categoryPerma = \App\Models\SiteSettings::value('category_perma') ?? 'category';

        if (! empty($page->parent_id) && $page->parent) {
            $path = trim((string) ($page->parent->url . '/' . $page->url), '/');
        } elseif (! empty($page->category_id)) {
            $path = trim((string) (($categoryPerma ?: 'category') . '/' . $page->url), '/');
        } else {
            $path = trim((string) ($page->url ?? ''), '/');
        }

        return $path !== '' ? url($path) : null;
    }
}

if (!function_exists('courses_for_instructor')) {
    function courses_for_instructor(int $instructorId): \Illuminate\Support\Collection
    {
        return \App\Models\Course::query()
            ->where('status', 1)
            ->whereNotNull('instructor_id')
            ->where('instructor_id', '!=', '')
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'description', 'instructor_id', 'status'])
            ->filter(fn ($course) => in_array($instructorId, course_instructor_ids($course), true))
            ->values();
    }
}

if (!function_exists('activity_audience_for_user')) {
    function activity_audience_for_user(?\App\Models\User $user): string
    {
        if (! $user) {
            return 'staff';
        }

        // Prefer staff when the user has any staff role (e.g. instructor + student).
        $roleNames = $user->roles()->pluck('name')->all();
        foreach ($roleNames as $roleName) {
            if (activity_audience_for_role($roleName) === 'staff') {
                return 'staff';
            }
        }

        return activity_audience_for_role($roleNames[0] ?? null);
    }
}

if (!function_exists('record_user_activity')) {
    function record_user_activity(
        string $action,
        ?string $item = null,
        ?string $url = null,
        ?string $audience = null,
        ?int $userId = null,
        ?int $adminId = null,
        ?\Illuminate\Http\Request $request = null,
        ?string $sessionId = null
    ): void {
        $request = $request ?? request();

        if ($sessionId === null && $request?->hasSession()) {
            $sessionId = $request->session()->getId();
        }

        $ipAddress = function_exists('visitor_client_ip')
            ? (visitor_client_ip($request) ?: $request?->ip())
            : $request?->ip();

        app(\App\Services\UserActivityLogService::class)->log(
            $action,
            $audience ?? 'staff',
            $item,
            $url,
            $userId,
            $adminId,
            $ipAddress,
            $sessionId,
            function_exists('activity_log_location_meta') ? activity_log_location_meta($ipAddress, $request) : null,
        );
    }
}

if (!function_exists('record_panel_activity')) {
    function record_panel_activity(
        string $action,
        ?string $item = null,
        ?string $url = null,
        ?\Illuminate\Http\Request $request = null
    ): void {
        $request = $request ?? request();

        // Prevent LogAdminPanelActivity middleware from double-writing the same request.
        if ($request) {
            $request->attributes->set('panel_activity_recorded', true);
        }

        if (\Illuminate\Support\Facades\Auth::guard('admin')->check()) {
            record_user_activity(
                $action,
                $item,
                $url,
                'staff',
                null,
                \Illuminate\Support\Facades\Auth::guard('admin')->id(),
                $request
            );

            return;
        }

        if (\Illuminate\Support\Facades\Auth::check()) {
            record_user_activity(
                $action,
                $item,
                $url,
                activity_audience_for_user(\Illuminate\Support\Facades\Auth::user()),
                \Illuminate\Support\Facades\Auth::id(),
                null,
                $request
            );
        }
    }
}

if (!function_exists('ensure_user_update_email_template')) {
    function ensure_user_update_email_template(): ?\App\Models\Email
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('emails')) {
            return null;
        }

        $template = \App\Models\Email::query()
            ->whereIn('name', ['user-update', 'User Update', 'profile-update', 'user-profile-update'])
            ->orderByRaw("CASE name WHEN 'user-update' THEN 0 ELSE 1 END")
            ->first();

        if ($template) {
            return $template;
        }

        return \App\Models\Email::query()->firstOrCreate(
            ['name' => 'user-update'],
            [
                'subject' => 'Your profile was updated | Berkeley School of Business',
                'cc' => null,
                'bcc' => null,
                'body' => 'Dear {name},<br><br>Your profile has been updated successfully.<br><br>Email on file: {email}<br><br>If you did not make this change, please contact support.',
            ]
        );
    }
}

if (!function_exists('send_user_profile_update_email')) {
    /**
     * Send the User Update email template after a student/instructor/staff user saves their profile.
     * @return string|null Error message when sending fails; null on success or when skipped.
     */
    function send_user_profile_update_email($user): ?string
    {
        if (! $user || empty($user->email)) {
            return 'Profile email skipped: user has no email address.';
        }

        $emailTemplate = ensure_user_update_email_template();
        if (! $emailTemplate) {
            return 'Profile email skipped: User Update template is missing.';
        }

        try {
            $placeholders = ['{name}', '{email}', '{password}'];
            $values = [$user->name ?? '', $user->email ?? '', ''];
            $emailBody = str_replace($placeholders, $values, (string) $emailTemplate->body);

            $cc = ! empty($emailTemplate->cc) ? array_filter(array_map('trim', explode(',', $emailTemplate->cc))) : [];
            $bcc = ! empty($emailTemplate->bcc) ? array_filter(array_map('trim', explode(',', $emailTemplate->bcc))) : [];

            \Illuminate\Support\Facades\Mail::to($user->email)->cc($cc)->bcc($bcc)
                ->send(new \App\Mail\UserMail($user, $emailTemplate->subject, $emailBody));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Profile update email failed: ' . $e->getMessage());

            return 'Email sending failed: ' . $e->getMessage();
        }

        return null;
    }
}

if (!function_exists('touch_content_audit')) {
    function touch_content_audit(\Illuminate\Database\Eloquent\Model $model): void
    {
        $actorId = audit_user_id();

        if (! $actorId) {
            return;
        }

        $table = $model->getTable();

        if (! \Illuminate\Support\Facades\Schema::hasColumn($table, 'updated_by')) {
            return;
        }

        \Illuminate\Support\Facades\DB::table($table)
            ->where('id', $model->getKey())
            ->update([
                'updated_by' => $actorId,
                'updated_at' => now(),
            ]);
    }
}

if (!function_exists('log_panel_course_update')) {
    function log_panel_course_update(\App\Models\Course $course): void
    {
        static $loggedCourseKeys = [];

        $module = trim((string) request()->input('course_module', ''));
        $logKey = $course->id . ':' . ($module !== '' ? $module : 'save');

        if (isset($loggedCourseKeys[$logKey])) {
            return;
        }

        $loggedCourseKeys[$logKey] = true;

        $item = $course->title ?: 'Course #' . $course->id;
        if ($module !== '') {
            $sectionLabel = ucwords(str_replace('_', ' ', preg_replace('/_section$/', '', $module)));
            $item .= ' — ' . $sectionLabel;
        }

        record_panel_activity(
            'Course Updated',
            $item,
            route('course.edit', $course->id)
        );
    }
}

if (!function_exists('log_panel_seo_activity')) {
    function log_panel_seo_activity(\App\Models\PagesSEO $seo, string $action): void
    {
        $seo->loadMissing(['page', 'course']);

        $type = $seo->course_id ? 'Course' : 'Page';
        $name = $seo->course_id
            ? ($seo->course?->title ?: 'Course #' . $seo->course_id)
            : ($seo->page?->page_name ?: 'Page #' . $seo->page_id);

        $item = $type . ': ' . $name;
        $seoTitle = trim((string) $seo->title);
        if ($seoTitle !== '') {
            $item .= ' — ' . $seoTitle;
        }

        $url = $seo->id
            ? route('courses-pages-seo.edit', $seo->id)
            : null;

        record_panel_activity($action, $item, $url);
    }
}

if (!function_exists('cart_item_count')) {
    function cart_item_count(): int
    {
        if (!Auth::check()) {
            return 0;
        }

        $query = \App\Models\CartItem::where('user_id', Auth::id())
            ->where(function ($q) {
                $q->whereHas('courseFee');
                if (\Illuminate\Support\Facades\Schema::hasColumn('cart_items', 'page_fee_package_id')) {
                    $q->orWhereHas('pageFeePackage');
                }
            });

        return (int) $query->sum('quantity');
    }
}

if (!function_exists('currency_rates_to_aed')) {
    function currency_rates_to_aed(): array
    {
        static $rates = null;

        if ($rates === null) {
            $rates = ['AED' => 1.0];

            try {
                $rows = \App\Models\CurrencyRate::query()
                    ->join('currencies', 'currencies.id', '=', 'currency_rates.currency_id')
                    ->pluck('currency_rates.rate_to_aed', 'currencies.code');

                foreach ($rows as $code => $rate) {
                    $rates[strtoupper((string) $code)] = (float) $rate;
                }
            } catch (\Throwable $e) {
                // Keep AED fallback when rates are unavailable.
            }
        }

        return $rates;
    }
}

if (!function_exists('convert_to_aed')) {
    function convert_to_aed($amount, ?string $currency = 'AED'): float
    {
        $amount = (float) $amount;
        $currency = strtoupper(trim($currency ?: 'AED'));

        if ($currency === 'AED') {
            return round($amount, 2);
        }

        $rate = currency_rates_to_aed()[$currency] ?? null;

        if (!$rate) {
            return round($amount, 2);
        }

        return round($amount * $rate, 2);
    }
}

if (!function_exists('convert_from_aed')) {
    function convert_from_aed(float $aedAmount, ?string $currency = 'AED'): float
    {
        $currency = strtoupper(trim($currency ?: 'AED'));

        if ($currency === 'AED') {
            return round($aedAmount, 2);
        }

        $rate = currency_rates_to_aed()[$currency] ?? null;

        if (!$rate) {
            return round($aedAmount, 2);
        }

        return round($aedAmount / $rate, 2);
    }
}

if (!function_exists('payment_display_currency')) {
    function payment_display_currency($payment): string
    {
        $currency = trim((string) ($payment->currency ?? ''));

        // Some historical records have `payments.currency` stored as empty string.
        // Treat it as missing so we can fall back to the package currency.
        if ($currency === '') {
            $currency = trim((string) (optional($payment->courseFee)->currency ?? ''));
        }

        return package_currency_code($currency !== '' ? $currency : 'AED');
    }
}

if (!function_exists('payment_display_amount_from_aed')) {
    function payment_display_amount_from_aed($payment, float $aedAmount): float
    {
        $currency = payment_display_currency($payment);

        if ($currency === 'AED') {
            return round($aedAmount, 2);
        }

        $settlingTotal = (float) ($payment->price ?? 0);

        if ($settlingTotal > 0) {
            $fullDisplay = convert_from_aed($settlingTotal, $currency);

            return round(($aedAmount / $settlingTotal) * $fullDisplay, 2);
        }

        return convert_from_aed($aedAmount, $currency);
    }
}

if (!function_exists('payment_aed_from_display_amount')) {
    function payment_aed_from_display_amount($payment, float $displayAmount): float
    {
        $currency = payment_display_currency($payment);

        if ($currency === 'AED') {
            return round($displayAmount, 2);
        }

        $settlingTotal = (float) ($payment->price ?? 0);
        $packagePrice = (float) (optional($payment->courseFee)->price ?? 0);

        if ($settlingTotal > 0 && $packagePrice > 0) {
            return round(($displayAmount / $packagePrice) * $settlingTotal, 2);
        }

        return convert_to_aed($displayAmount, $currency);
    }
}

if (!function_exists('payment_bracket_aed_from_display')) {
    function payment_bracket_aed_from_display($payment, float $displayAmount): float
    {
        $currency = payment_display_currency($payment);

        if ($currency === 'AED') {
            return round($displayAmount, 2);
        }

        return convert_to_aed($displayAmount, $currency);
    }
}

if (!function_exists('format_payment_aed_amount')) {
    function format_payment_aed_amount($payment, float $aedAmount): string
    {
        $currency = payment_display_currency($payment);
        $amount = payment_display_amount_from_aed($payment, $aedAmount);

        return $currency . ' ' . number_format($amount, 2);
    }
}

if (!function_exists('format_payment_amount_admin')) {
    function format_payment_amount_admin($payment): string
    {
        $info = format_payment_amount($payment);

        if ($info['currency'] === 'AED') {
            return e($info['display']);
        }

        return e('AED ' . number_format($info['settling_aed'], 2))
            . ' <span class="text-muted">(' . e($info['display']) . ')</span>';
    }
}

if (!function_exists('format_payment_aed_amount_admin')) {
    function format_payment_aed_amount_admin($payment, float $aedAmount): string
    {
        $currency = payment_display_currency($payment);
        $displayAmount = payment_display_amount_from_aed($payment, $aedAmount);
        $aedDisplay = 'AED ' . number_format($aedAmount, 2);

        if ($currency === 'AED') {
            return e($aedDisplay);
        }

        return e($aedDisplay)
            . ' <span class="text-muted">(' . e($currency . ' ' . number_format($displayAmount, 2)) . ')</span>';
    }
}

if (!function_exists('format_aed_price')) {
    function format_aed_price($amount, ?string $currency = 'AED'): string
    {
        return 'AED ' . number_format(convert_to_aed($amount, $currency), 2);
    }
}

if (!function_exists('package_currency_code')) {
    function package_currency_code(?string $currency): string
    {
        return strtoupper(trim($currency ?: 'AED'));
    }
}

if (!function_exists('package_settling_amount')) {
    function package_settling_amount($amount, ?string $currency): float
    {
        return convert_to_aed($amount, package_currency_code($currency));
    }
}

if (!function_exists('format_package_price')) {
    function format_package_price($amount, ?string $currency, int $quantity = 1): array
    {
        $currency = package_currency_code($currency);
        $amount = (float) $amount * $quantity;

        if ($currency === 'AED') {
            return [
                'display' => 'AED ' . number_format($amount, 2),
                'settling_aed' => round($amount, 2),
                'currency' => 'AED',
                'show_settling_note' => false,
            ];
        }

        $settling = convert_to_aed($amount, $currency);
        $display = $currency . ' ' . number_format($amount, 2);

        return [
            'display' => $display,
            'settling_aed' => $settling,
            'currency' => $currency,
            'show_settling_note' => false,
            'admin_display' => $display . ' <span class="text-muted">(AED ' . number_format($settling, 2) . ')</span>',
        ];
    }
}

if (!function_exists('payment_invoice_status')) {
    function payment_invoice_status($payment): string
    {
        if (! $payment) {
            return 'Pending';
        }

        $payment->loadMissing('installments');
        $totalPaid = (float) $payment->installments->sum('paid_amount');
        $price = (float) ($payment->price ?? 0);

        if ($price > 0 && $totalPaid >= $price) {
            return 'Paid';
        }

        if ($totalPaid > 0) {
            return 'Partial';
        }

        return 'Pending';
    }
}

if (!function_exists('installment_fx_dust_threshold')) {
    /** Max remaining AED treated as fully paid (currency conversion pennies). */
    function installment_fx_dust_threshold(): float
    {
        return 0.05;
    }
}

if (!function_exists('installment_is_effectively_paid')) {
    /**
     * Receipt/installment row is fully paid (not the overall invoice status).
     * Allows tiny FX remainders so status stays "paid" with a receipt number.
     */
    function installment_is_effectively_paid($installment): bool
    {
        if (! $installment) {
            return false;
        }

        $paid = round((float) ($installment->paid_amount ?? 0), 2);
        $remaining = round((float) ($installment->remaining_amount ?? 0), 2);

        if ($paid <= 0) {
            return false;
        }

        if (($installment->status ?? '') === 'paid') {
            return true;
        }

        return $remaining <= installment_fx_dust_threshold();
    }
}

if (!function_exists('installment_normalize_fx_dust_paid')) {
    /**
     * Persist FX-dust "partial" rows as paid so Receipt No / All Receipts match reality.
     * Does not change overall invoice status (invoice stays Partial while other installments are unpaid).
     */
    function installment_normalize_fx_dust_paid(): int
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('installments')) {
            return 0;
        }

        $threshold = installment_fx_dust_threshold();

        return (int) \App\Models\Installment::query()
            ->where('paid_amount', '>', 0)
            ->where('remaining_amount', '<=', $threshold)
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'paid');
            })
            ->update([
                'remaining_amount' => 0,
                'status' => 'paid',
            ]);
    }
}

if (!function_exists('format_payment_amount')) {
    function format_payment_amount($payment): array
    {
        $currency = payment_display_currency($payment);
        $settlingAed = (float) ($payment->price ?? 0);
        $displayAmount = payment_display_amount_from_aed($payment, $settlingAed);

        return [
            'display' => $currency . ' ' . number_format($displayAmount, 2),
            'settling_aed' => $settlingAed,
            'currency' => $currency,
            'show_settling_note' => false,
        ];
    }
}

if (!function_exists('normalize_payment_email_body')) {
    function normalize_payment_email_body(string $body, ?string $paidDisplay = null): string
    {
        if ($paidDisplay !== null && $paidDisplay !== '') {
            $replaced = preg_replace(
                '/Amount Paid:\s*(?:(?:AED|USD|GBP|EUR)\s+){0,2}(?:' . preg_quote($paidDisplay, '/') . '|[\d,]+\.?\d*)/i',
                'Amount Paid: ' . $paidDisplay,
                $body,
                1
            );

            if (is_string($replaced)) {
                $body = $replaced;
            }
        }

        $stripped = preg_replace(
            '/Amount Paid:\s*AED\s+(?=(USD|GBP|AED|EUR)\s)/i',
            'Amount Paid: ',
            $body
        );

        return is_string($stripped) ? $stripped : $body;
    }
}

if (!function_exists('analytics_hidden_url')) {
    function analytics_hidden_url(?string $url): bool
    {
        $url = trim((string) $url);
        if ($url === '') {
            return true;
        }
        $lower = strtolower($url);
        if (
            str_contains($lower, 'hostingersite.com')
            || str_contains($lower, 'hostingsite.com')
            || str_contains($lower, 'lscwp_ctrl')
            || str_contains($lower, 'preview-')
        ) {
            return true;
        }

        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            $path = $url;
        }
        $path = '/' . ltrim(strtolower($path), '/');
        $path = rtrim($path, '/') ?: '/';

        $exact = ['/user-behavior', '/analytics/ping', '/login/captcha'];
        if (in_array($path, $exact, true)) {
            return true;
        }

        $prefixes = [
            '/admin', '/api', '/user', '/login', '/register', '/logout',
            '/password', '/email', '/sanctum', '/broadcasting', '/livewire',
            '/captcha', '/analytics', '/skin', '/room/webhook', '/verify-email',
        ];
        foreach ($prefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('analytics_time_spent_label')) {
    function analytics_time_spent_label($row): string
    {
        $seconds = (int) ($row->duration_seconds ?? 0);
        if ($seconds <= 0 && ! empty($row->created_at) && ! empty($row->updated_at)) {
            try {
                $from = $row->created_at instanceof \Carbon\Carbon ? $row->created_at : \Carbon\Carbon::parse($row->created_at);
                $to = $row->updated_at instanceof \Carbon\Carbon ? $row->updated_at : \Carbon\Carbon::parse($row->updated_at);
                $seconds = max(0, $from->diffInSeconds($to));
            } catch (\Throwable $e) {
                $seconds = 0;
            }
        }
        $seconds = min($seconds, 8 * 3600);
        if ($seconds < 5) {
            return '< 5s';
        }
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;
        if ($hours > 0) {
            return $hours . 'h ' . $minutes . 'm';
        }
        if ($minutes > 0) {
            return $minutes . 'm ' . $secs . 's';
        }

        return $secs . 's';
    }
}

if (!function_exists('analytics_channel')) {
    function analytics_channel(?string $referrer, ?string $url = null): string
    {
        if (empty($referrer)) {
            return 'Direct';
        }

        $ref = strtolower($referrer);
        $host = parse_url($ref, PHP_URL_HOST) ?? '';
        $appHost = strtolower(parse_url(config('app.url'), PHP_URL_HOST) ?? '');

        if ($host === '' || ($appHost && str_contains($host, $appHost))) {
            return 'Direct';
        }

        if (preg_match('/google\.|bing\.|yahoo\.|duckduckgo\.|baidu\./', $host)) {
            return 'Organic Search';
        }

        if (preg_match('/facebook\.|fb\.|twitter\.|t\.co|instagram\.|linkedin\.|tiktok\.|youtube\.|pinterest\./', $host)) {
            return 'Organic Social';
        }

        return 'Referral';
    }
}

if (!function_exists('visitor_client_ip')) {
    function visitor_client_ip($request = null): ?string
    {
        $request = $request ?? request();
        if (! $request) {
            return null;
        }

        foreach (['CF-Connecting-IP', 'True-Client-IP', 'X-Real-IP'] as $header) {
            $ip = trim((string) $request->header($header));
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }

        $ip = (string) $request->ip();

        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
    }
}

if (!function_exists('visitor_country_header')) {
    function visitor_country_header($request = null): ?string
    {
        $request = $request ?? request();
        if (! $request) {
            return null;
        }

        $code = strtoupper(trim((string) ($request->header('CF-IPCountry') ?: $request->header('X-Country-Code') ?: '')));
        if ($code === '' || in_array($code, ['XX', 'T1', 'ZZ'], true)) {
            return null;
        }

        return preg_match('/^[A-Z]{2}$/', $code) ? $code : null;
    }
}

if (!function_exists('getUserLocation')) {
    function getUserLocation($ip = null)
    {
        $ip = $ip ?? visitor_client_ip();

        if (! $ip || in_array($ip, ['127.0.0.1', '::1'], true)) {
            $header = visitor_country_header();
            return $header ? ['country' => $header, 'city' => null, 'region' => null, 'postal' => null, 'loc' => null] : ['error' => 'Local IP'];
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            $header = visitor_country_header();
            return $header ? ['country' => $header, 'city' => null, 'region' => null, 'postal' => null, 'loc' => null] : ['error' => 'Private IP'];
        }

        $mmdb = storage_path('app/geoip.mmdb');
        if (is_file($mmdb) && class_exists(\Torann\GeoIP\Facades\GeoIP::class)) {
            try {
                $loc = \Torann\GeoIP\Facades\GeoIP::getLocation($ip);
                $isDefault = is_object($loc) ? ! empty($loc->default) : ! empty($loc['default']);
                $iso = is_object($loc) ? ($loc->iso_code ?? null) : ($loc['iso_code'] ?? null);
                if (! $isDefault && $iso) {
                    return [
                        'country' => $iso,
                        'city' => is_object($loc) ? ($loc->city ?? null) : ($loc['city'] ?? null),
                        'region' => is_object($loc) ? ($loc->state_name ?? $loc->state ?? null) : ($loc['state_name'] ?? null),
                        'postal' => is_object($loc) ? ($loc->postal_code ?? null) : ($loc['postal_code'] ?? null),
                        'loc' => null,
                    ];
                }
            } catch (\Throwable $e) {
                // fall through to HTTP providers
            }
        }

        $providers = [];
        $token = env('IPINFO_TOKEN');
        if ($token) {
            $providers[] = "https://ipinfo.io/{$ip}?token={$token}";
        }
        $providers[] = "http://ip-api.com/json/{$ip}?fields=status,country,countryCode,regionName,city,zip,lat,lon";
        $providers[] = "https://ipwho.is/{$ip}";

        foreach ($providers as $url) {
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(2)->get($url);
                if (! $response->successful()) {
                    continue;
                }
                $data = $response->json();
                if (! is_array($data)) {
                    continue;
                }
                if (($data['status'] ?? null) === 'fail' || ($data['success'] ?? true) === false) {
                    continue;
                }

                $code = $data['countryCode'] ?? $data['country_code'] ?? $data['country'] ?? null;
                if (is_string($code) && strlen($code) > 2 && isset($data['countryCode'])) {
                    $code = $data['countryCode'];
                }
                if (empty($code)) {
                    continue;
                }

                return [
                    'country' => $code,
                    'city' => $data['city'] ?? null,
                    'region' => $data['regionName'] ?? $data['region'] ?? null,
                    'postal' => $data['zip'] ?? $data['postal'] ?? null,
                    'loc' => isset($data['lat'], $data['lon']) ? ($data['lat'] . ',' . $data['lon']) : ($data['loc'] ?? null),
                ];
            } catch (\Throwable $e) {
                continue;
            }
        }

        $header = visitor_country_header();
        if ($header) {
            return ['country' => $header, 'city' => null, 'region' => null, 'postal' => null, 'loc' => null];
        }

        return ['error' => 'Failed to get location.'];
    }
}

if (!function_exists('resolve_ip_location')) {
    function resolve_ip_location(?string $ip): array
    {
        $empty = [
            'country' => null,
            'city' => null,
            'region' => null,
            'postal' => null,
            'location' => null,
        ];

        if (! $ip) {
            $header = visitor_country_header();
            if ($header) {
                $name = \App\Models\Country::where('iso_code', $header)->value('name') ?: $header;
                return array_merge($empty, ['country' => $name]);
            }

            return $empty;
        }

        if (in_array($ip, ['127.0.0.1', '::1'], true)) {
            return $empty;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return $empty;
        }

        $cached = \Illuminate\Support\Facades\Cache::get('ip_location:' . $ip);
        if (is_array($cached) && ! empty($cached['country'])) {
            return $cached;
        }

        $data = getUserLocation($ip);

        if (empty($data) || isset($data['error'])) {
            \Illuminate\Support\Facades\Cache::put('ip_location_miss:' . $ip, 1, now()->addMinutes(30));
            return $empty;
        }

        $countryCode = $data['country'] ?? null;
        $countryName = $countryCode;

        if ($countryCode && strlen((string) $countryCode) === 2) {
            $name = \App\Models\Country::where('iso_code', $countryCode)->value('name');
            if ($name) {
                $countryName = $name;
            }
        }

        $resolved = [
            'country' => $countryName ?: $countryCode,
            'city' => $data['city'] ?? null,
            'region' => $data['region'] ?? null,
            'postal' => $data['postal'] ?? null,
            'location' => $data['loc'] ?? null,
        ];

        if (! empty($resolved['country'])) {
            \Illuminate\Support\Facades\Cache::put('ip_location:' . $ip, $resolved, now()->addDays(30));
        }

        return $resolved;
    }
}

if (!function_exists('activity_country_display_name')) {
    function activity_country_display_name(?string $country): ?string
    {
        $country = trim((string) $country);
        if ($country === '') {
            return null;
        }

        if (strlen($country) === 2) {
            static $names = [];
            $iso = strtoupper($country);
            if (! array_key_exists($iso, $names)) {
                $names[$iso] = null;
                try {
                    if (class_exists(\App\Models\Country::class)) {
                        $names[$iso] = \App\Models\Country::where('iso_code', $iso)->value('name') ?: null;
                    }
                } catch (\Throwable $e) {
                    $names[$iso] = null;
                }
            }
            if (! empty($names[$iso])) {
                return $names[$iso];
            }
        }

        return $country;
    }
}

if (!function_exists('activity_place_label')) {
    function activity_place_label(?string $city, ?string $country): string
    {
        $city = trim((string) $city);
        $country = trim((string) (activity_country_display_name($country) ?? ''));
        $parts = array_values(array_filter([$city, $country], fn ($part) => $part !== ''));

        return $parts !== [] ? implode(', ', $parts) : '—';
    }
}

if (!function_exists('activity_local_ip_location')) {
    function activity_local_ip_location(?string $ip): array
    {
        $empty = ['city' => null, 'country' => null];
        $ip = trim((string) $ip);
        if ($ip === '' || in_array($ip, ['127.0.0.1', '::1'], true)) {
            return $empty;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return $empty;
        }

        $mmdb = storage_path('app/geoip.mmdb');
        if (! is_file($mmdb) || ! class_exists(\Torann\GeoIP\Facades\GeoIP::class)) {
            return $empty;
        }

        try {
            $loc = \Torann\GeoIP\Facades\GeoIP::getLocation($ip);
            $isDefault = is_object($loc) ? ! empty($loc->default) : ! empty($loc['default']);
            $iso = is_object($loc) ? ($loc->iso_code ?? null) : ($loc['iso_code'] ?? null);
            if ($isDefault || ! $iso) {
                return $empty;
            }

            return [
                'city' => is_object($loc) ? ($loc->city ?? null) : ($loc['city'] ?? null),
                'country' => activity_country_display_name((string) $iso),
            ];
        } catch (\Throwable $e) {
            return $empty;
        }
    }
}

if (!function_exists('activity_location_for_ip')) {
    function activity_location_for_ip(?string $ip, bool $allowLookup = true): array
    {
        static $memo = [];
        static $lookups = 0;

        $empty = ['city' => null, 'country' => null];
        $ip = trim((string) $ip);
        if ($ip === '') {
            return $empty;
        }
        if (isset($memo[$ip])) {
            return $memo[$ip];
        }

        try {
            $cached = \Illuminate\Support\Facades\Cache::get('ip_location:' . $ip);
            if (is_array($cached) && (! empty($cached['city']) || ! empty($cached['country']))) {
                return $memo[$ip] = [
                    'city' => $cached['city'] ?? null,
                    'country' => activity_country_display_name($cached['country'] ?? null),
                ];
            }
            if (\Illuminate\Support\Facades\Cache::get('ip_location_miss:' . $ip)) {
                return $memo[$ip] = $empty;
            }
        } catch (\Throwable $e) {
            // Cache may be unavailable; continue with local lookup.
        }

        $local = activity_local_ip_location($ip);
        if (! empty($local['city']) || ! empty($local['country'])) {
            return $memo[$ip] = $local;
        }

        if (! $allowLookup || $lookups >= 3 || ! function_exists('resolve_ip_location')) {
            return $empty;
        }

        $lookups++;
        $resolved = resolve_ip_location($ip);

        return $memo[$ip] = [
            'city' => $resolved['city'] ?? null,
            'country' => activity_country_display_name($resolved['country'] ?? null),
        ];
    }
}

if (!function_exists('activity_log_location_meta')) {
    function activity_log_location_meta(?string $ip, $request = null): ?array
    {
        $request = $request ?? request();
        $city = '';
        $country = null;

        if ($request) {
            $city = trim((string) $request->header('CF-IPCity'));
            $headerCountry = function_exists('visitor_country_header') ? visitor_country_header($request) : null;
            if ($headerCountry) {
                $country = activity_country_display_name($headerCountry);
            }
        }

        $place = activity_location_for_ip($ip, false);
        if ($city === '' && ! empty($place['city'])) {
            $city = trim((string) $place['city']);
        }
        if (! empty($place['country'])) {
            $country = $place['country'];
        }

        $meta = array_filter([
            'city' => $city !== '' ? $city : null,
            'country' => $country ?: null,
        ], fn ($value) => $value !== null && $value !== '');

        return $meta !== [] ? $meta : null;
    }
}

if (!function_exists('activity_ip_location_display')) {
    function activity_ip_location_display($source, bool $allowLookup = true): array
    {
        $ip = '';
        $city = '';
        $country = '';
        $meta = [];

        if (is_array($source)) {
            $ip = trim((string) ($source['ip_address'] ?? $source['ip'] ?? ''));
            $city = trim((string) ($source['location_city'] ?? ''));
            $country = trim((string) ($source['location_country'] ?? ''));
            $meta = is_array($source['meta'] ?? null) ? $source['meta'] : [];
        } elseif (is_object($source)) {
            $ip = trim((string) ($source->ip_address ?? $source->ip ?? ''));
            $meta = $source->meta ?? [];
            if (is_string($meta)) {
                $decoded = json_decode($meta, true);
                $meta = is_array($decoded) ? $decoded : [];
            }
            if (! is_array($meta)) {
                $meta = [];
            }
            $city = trim((string) ($source->location_city ?? ''));
            $country = trim((string) ($source->location_country ?? ''));
        }

        if ($city === '') {
            $city = trim((string) ($meta['city'] ?? $meta['location_city'] ?? ''));
        }
        if ($country === '') {
            $country = trim((string) ($meta['country'] ?? $meta['location_country'] ?? ''));
        }

        if (($city === '' || $country === '') && $ip !== '') {
            $place = activity_location_for_ip($ip, $allowLookup);
            if ($city === '') {
                $city = trim((string) ($place['city'] ?? ''));
            }
            if ($country === '') {
                $country = trim((string) ($place['country'] ?? ''));
            }
        }

        return [
            'ip' => $ip !== '' ? $ip : '—',
            'location' => activity_place_label($city, $country),
        ];
    }
}

if (!function_exists('certificate_parse_hours')) {
    function certificate_parse_hours($value): ?float
    {
        $minutes = certificate_parse_duration_minutes($value);
        if ($minutes === null) {
            return null;
        }

        return $minutes / 60;
    }
}

if (!function_exists('certificate_parse_duration_minutes')) {
    function certificate_parse_duration_minutes($value): ?int
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/(\d+)\s*:\s*(\d{1,2})/', $raw, $clock)) {
            return ((int) $clock[1] * 60) + min(59, (int) $clock[2]);
        }

        $hours = 0;
        $minutes = 0;
        $found = false;
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:hours?|hrs?|h)\b/i', $raw, $hourMatch)) {
            $hours = (float) $hourMatch[1];
            $found = true;
        }
        if (preg_match('/(\d+)\s*(?:minutes?|mins?|m)\b/i', $raw, $minuteMatch)) {
            $minutes = (int) $minuteMatch[1];
            $found = true;
        }
        if ($found) {
            return (int) round(($hours * 60) + $minutes);
        }

        if (! preg_match('/^\d+(?:\.\d+)?$/', $raw)) {
            return null;
        }

        return (int) round(((float) $raw) * 60);
    }
}

if (!function_exists('certificate_duration_parts')) {
    function certificate_duration_parts($value): array
    {
        $minutes = certificate_parse_duration_minutes($value);
        if ($minutes === null) {
            return ['hours' => '', 'minutes' => ''];
        }

        return [
            'hours' => (string) intdiv($minutes, 60),
            'minutes' => (string) ($minutes % 60),
        ];
    }
}

if (!function_exists('certificate_format_duration')) {
    function certificate_format_duration($value): string
    {
        $minutes = is_int($value) ? $value : certificate_parse_duration_minutes($value);
        if ($minutes === null) {
            return trim((string) $value);
        }
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;
        $hourLabel = $hours === 1 ? 'Hour' : 'Hours';
        if ($mins === 0) {
            return $hours . ' ' . $hourLabel;
        }
        $minuteLabel = $mins === 1 ? 'Minute' : 'Minutes';

        return $hours . ' ' . $hourLabel . ' ' . $mins . ' ' . $minuteLabel;
    }
}

if (!function_exists('certificate_format_credit')) {
    function certificate_format_credit($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (! is_numeric($value)) {
            return trim((string) $value);
        }
        $number = round((float) $value, 2);
        if (abs($number - round($number)) < 0.001) {
            return (string) (int) round($number);
        }

        return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
    }
}

if (!function_exists('certificate_credits_from_hours')) {
    function certificate_credits_from_hours($hours): ?array
    {
        $minutes = certificate_parse_duration_minutes($hours);
        if ($minutes === null) {
            return null;
        }

        return [
            'total_hours' => certificate_format_duration($minutes),
            'cpd_credits' => certificate_format_credit($minutes / 60),
            'cpe_credits' => certificate_format_credit($minutes / 50),
        ];
    }
}

if (!function_exists('certificate_normalize_credits')) {
    function certificate_normalize_credits(array $data): array
    {
        $hours = trim((string) ($data['total_hours'] ?? ''));
        if ($hours === '' && (isset($data['total_hour_part']) || isset($data['total_minute_part']))) {
            $hourPart = (int) ($data['total_hour_part'] ?? 0);
            $minutePart = (int) ($data['total_minute_part'] ?? 0);
            if ($hourPart > 0 || $minutePart > 0) {
                $hours = certificate_format_duration(($hourPart * 60) + $minutePart);
            }
        }
        $cpd = trim((string) ($data['cpd_hours'] ?? $data['cpd_credits'] ?? ''));
        $cpe = trim((string) ($data['cpe_credits'] ?? ''));
        $calc = $hours !== '' ? certificate_credits_from_hours($hours) : null;
        if ($calc) {
            $hours = $calc['total_hours'];
            if ($cpd === '') {
                $cpd = $calc['cpd_credits'];
            }
            if ($cpe === '') {
                $cpe = $calc['cpe_credits'];
            }
        }

        return [
            'total_hours' => $hours !== '' ? $hours : null,
            'cpd_hours' => $cpd !== '' ? $cpd : null,
            'cpe_credits' => $cpe !== '' ? $cpe : null,
        ];
    }
}

if (!function_exists('certificate_credit_display')) {
    function certificate_credit_display($source): array
    {
        $total = '';
        $cpd = '';
        $cpe = '';
        if (is_array($source)) {
            $total = trim((string) ($source['total_hours'] ?? ''));
            $cpd = trim((string) ($source['cpd_hours'] ?? $source['cpd_credits'] ?? ''));
            $cpe = trim((string) ($source['cpe_credits'] ?? ''));
        } elseif (is_object($source)) {
            $total = trim((string) ($source->total_hours ?? ''));
            $cpd = trim((string) ($source->cpd_hours ?? ''));
            $cpe = trim((string) ($source->cpe_credits ?? ''));
        }

        if ($total === '' && certificate_parse_duration_minutes($cpd) !== null && ! preg_match('/[A-Za-z]/', $cpd)) {
            $total = (string) $cpd;
        }
        if ($total !== '') {
            $total = certificate_format_duration($total);
        }
        if ($cpe === '' && $total !== '') {
            $calc = certificate_credits_from_hours($total);
            $cpe = $calc['cpe_credits'] ?? '';
        }

        return [
            'total_hours' => $total,
            'cpd_credits' => $cpd,
            'cpe_credits' => $cpe,
        ];
    }
}

if (!function_exists('invoice_footer_settings')) {
    function invoice_footer_settings(): array
    {
        $defaults = [
            'usa' => '<strong>USA &amp; Canada:</strong> 2001 Addison Street, Suite 300, Berkeley, CA, 94704. &nbsp; | &nbsp; <strong>T:</strong> +1 (407) 371 9886',
            'uk' => '<strong>UK &amp; Europe:</strong> 124 City Road, London EC1V 2NX, United Kingdom. &nbsp; | &nbsp; <strong>T:</strong> +44 7 306 279 111',
            'middle_east' => '<strong>Middle East:</strong> Floor 25, Sheikh Rashid Tower, Dubai World Trade Centre, Dubai, UAE. &nbsp; | &nbsp; <strong>T:</strong> +971 585 55 56 57',
            'email' => 'finance@eduberkeley.com',
            'website' => 'www.eduberkeley.com',
            'presence' => 'USA &nbsp; | &nbsp; Canada &nbsp; | &nbsp; UK &nbsp; | &nbsp; UAE &nbsp; | &nbsp; KSA &nbsp; | &nbsp; China &nbsp; | &nbsp; Africa',
        ];

        try {
            $row = \Illuminate\Support\Facades\DB::table('site_settings')->first();
        } catch (\Throwable $e) {
            $row = null;
        }

        if (! $row) {
            return $defaults;
        }

        $field = static function (string $column, string $defaultKey) use ($row, $defaults) {
            if (! is_object($row) || ! property_exists($row, $column)) {
                return $defaults[$defaultKey];
            }

            $value = $row->{$column};

            return ($value !== null && $value !== '') ? $value : $defaults[$defaultKey];
        };

        return [
            'usa' => $field('invoice_footer_usa', 'usa'),
            'uk' => $field('invoice_footer_uk', 'uk'),
            'middle_east' => $field('invoice_footer_middle_east', 'middle_east'),
            'email' => $field('invoice_footer_email', 'email'),
            'website' => $field('invoice_footer_website', 'website'),
            'presence' => $field('invoice_footer_presence', 'presence'),
        ];
    }
}

if (!function_exists('invoice_header_email')) {
    function invoice_header_email(): string
    {
        $default = 'training@eduberkeley.com';

        try {
            $row = \Illuminate\Support\Facades\DB::table('site_settings')->first();
        } catch (\Throwable $e) {
            $row = null;
        }

        if ($row && !empty($row->invoice_header_email)) {
            return $row->invoice_header_email;
        }

        return $default;
    }
}

if (!function_exists('is_valid_timezone')) {
    function is_valid_timezone(?string $tz): bool
    {
        $tz = trim((string) $tz);

        return $tz !== '' && in_array($tz, \DateTimeZone::listIdentifiers(), true);
    }
}

if (!function_exists('viewer_timezone')) {
    /** Timezone for the person looking at the page (browser cookie, else GeoIP, else site default). */
    function viewer_timezone($request = null): string
    {
        $request = $request ?? request();
        $fallback = (string) config('app.timezone', 'Asia/Dubai');

        $cookie = $request ? trim((string) $request->cookie('viewer_tz', '')) : '';
        if (is_valid_timezone($cookie)) {
            return $cookie;
        }

        $ip = function_exists('visitor_client_ip') ? visitor_client_ip() : ($request?->ip());
        if ($ip) {
            $cached = \Illuminate\Support\Facades\Cache::get('ip_tz:' . $ip);
            if (is_valid_timezone(is_string($cached) ? $cached : null)) {
                return $cached;
            }
            $mmdb = storage_path('app/geoip.mmdb');
            if (is_file($mmdb) && class_exists(\Torann\GeoIP\Facades\GeoIP::class)
                && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
            ) {
                try {
                    $loc = \Torann\GeoIP\Facades\GeoIP::getLocation($ip);
                    $tz = is_object($loc) ? (string) ($loc->timezone ?? '') : (string) ($loc['timezone'] ?? '');
                    if (is_valid_timezone($tz)) {
                        \Illuminate\Support\Facades\Cache::put('ip_tz:' . $ip, $tz, now()->addDay());

                        return $tz;
                    }
                } catch (\Throwable $e) {
                    // keep fallback
                }
            }
        }

        return is_valid_timezone($fallback) ? $fallback : 'UTC';
    }
}

if (!function_exists('viewer_timezone_label')) {
    function viewer_timezone_label(?string $tz = null): string
    {
        $tz = $tz ?: viewer_timezone();
        try {
            return now()->timezone($tz)->format('T P');
        } catch (\Throwable $e) {
            return '';
        }
    }
}

if (!function_exists('format_in_viewer_tz')) {
    function format_in_viewer_tz($value, string $fmt = 'M j, Y g:i A T'): string
    {
        if (! $value) {
            return '—';
        }
        try {
            $dt = $value instanceof \Carbon\Carbon ? $value->copy() : \Carbon\Carbon::parse($value);
            $out = $dt->timezone(viewer_timezone())->format($fmt);
            $label = viewer_timezone_label();
            if ($label !== '' && preg_match('/[HghisAa]/', $fmt) && ! str_contains($out, $label) && ! str_contains($fmt, 'T') && ! str_contains($fmt, 'e')) {
                $out .= ' (' . $label . ')';
            }

            return $out;
        } catch (\Throwable $e) {
            return (string) $value;
        }
    }
}

if (!function_exists('global_women_card')) {
    function global_women_card(): array
    {
        $description = '<p>A Social Enterprise aims at bringing change in women\'s development and future leaders as the ratio of women vs men is drastically getting higher and women have to prepare themselves for leading the world by empowering and inspiring future women leaders, fostering entrepreneurship, and championing their education and healthcare for all.</p>'
            . '<ul>'
            . '<li><a href="https://women.berkeleyme.com/" target="_blank" rel="noopener">Power to Women Entrepreneurs</a></li>'
            . '<li><a href="https://women.berkeleyme.com/" target="_blank" rel="noopener">Past Conferences</a></li>'
            . '<li><a href="https://women.berkeleyme.com/" target="_blank" rel="noopener">Be a Woman Supporter</a></li>'
            . '<li><a href="https://women.berkeleyme.com/" target="_blank" rel="noopener">Be a Supporter of Women Entrepreneurs Support Centre</a></li>'
            . '</ul>';

        $card = [
            'title' => 'BERKELEY & MS VOICE GLOBAL WOMEN',
            'description' => $description,
            'image' => null,
            'icon' => null,
            'url' => 'https://women.berkeleyme.com/',
            'url_text' => 'Learn More',
            'url_target' => '0',
            'image_placement' => 'left',
            'layout' => 'layout-1',
            'background_color' => 'transparent',
            'content_background' => 'transparent',
            'color' => '#000000',
        ];

        try {
            if (! class_exists(\App\Models\PageSection::class)
                || ! \Illuminate\Support\Facades\Schema::hasTable('page_sections')) {
                return $card;
            }
            $sections = \App\Models\PageSection::query()
                ->where('section_type', 'media-section')
                ->orderBy('id')
                ->get();
            $found = $sections->first(function ($section) {
                $data = is_string($section->data) ? json_decode($section->data, true) : $section->data;
                $title = strtolower((string) ($data['title'] ?? ''));

                return str_contains($title, 'global women')
                    || str_contains($title, 'ms voice')
                    || str_contains($title, 'voice of global');
            });
            if ($found) {
                $data = is_string($found->data) ? json_decode($found->data, true) : $found->data;
                if (is_array($data)) {
                    $card = array_merge($card, array_filter($data, fn ($v) => $v !== null && $v !== ''));
                }
            }
        } catch (\Throwable $e) {
        }

        return $card;
    }
}

if (!function_exists('should_show_global_women_card')) {
    function should_show_global_women_card($page = null): bool
    {
        if (! $page || empty($page->sections)) {
            return true;
        }
        foreach ($page->sections as $section) {
            if (($section->section_type ?? '') !== 'media-section') {
                continue;
            }
            $data = is_string($section->data) ? json_decode($section->data, true) : $section->data;
            $title = strtolower((string) ($data['title'] ?? ''));
            if (str_contains($title, 'global women')
                || str_contains($title, 'ms voice')
                || str_contains($title, 'voice of global')) {
                return false;
            }
        }

        return true;
    }
}

if (!function_exists('ensure_image_text_2col_card_column')) {
    function ensure_image_text_2col_card_column(): bool
    {
        static $ready = null;

        if ($ready === true) {
            return true;
        }

        if ($ready === false) {
            return false;
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('courses')
                && ! \Illuminate\Support\Facades\Schema::hasColumn('courses', 'image_text_2col_card')) {
                \Illuminate\Support\Facades\Schema::table('courses', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->json('image_text_2col_card')->nullable();
                });
            }

            $ready = \Illuminate\Support\Facades\Schema::hasTable('courses')
                && \Illuminate\Support\Facades\Schema::hasColumn('courses', 'image_text_2col_card');

            return $ready;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Could not ensure image_text_2col_card column: ' . $e->getMessage());
            $ready = false;

            return false;
        }
    }
}

if (!function_exists('course_image_text_2col_card')) {
    function course_image_text_2col_card($course): array
    {
        if (! $course || ! ensure_image_text_2col_card_column()) {
            return [];
        }

        $raw = $course->image_text_2col_card ?? null;
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        return is_array($raw) ? $raw : [];
    }
}

if (!function_exists('should_show_course_image_text_2col_card')) {
    function should_show_course_image_text_2col_card($course): bool
    {
        $card = course_image_text_2col_card($course);
        if ((int) ($card['status'] ?? 0) !== 1) {
            return false;
        }

        $title = trim((string) ($card['title'] ?? ''));
        $description = trim(strip_tags((string) ($card['description'] ?? '')));
        $image = trim((string) ($card['image'] ?? ''));

        return $title !== '' || $description !== '' || $image !== '';
    }
}

if (!function_exists('payment_type_options')) {
    function payment_type_options(): array
    {
        return [
            'bank' => 'Bank',
            'cash' => 'Cash',
            'card' => 'Card',
            'cheque' => 'Cheque',
        ];
    }
}

if (! function_exists('invoice_payment_section')) {
    function invoice_payment_section($payment): string
    {
        if (! $payment) {
            return 'school';
        }

        $page = $payment->page ?? null;
        if (! $page && ! empty($payment->page_id) && class_exists(\App\Models\Page::class)) {
            $page = \App\Models\Page::query()->find($payment->page_id);
        }

        if ($page && function_exists('cms_page_section')) {
            return cms_page_section($page);
        }

        return 'school';
    }
}

if (! function_exists('invoice_consulting_terms_html')) {
    function invoice_consulting_terms_html($payment = null): string
    {
        $package = null;
        if ($payment && method_exists($payment, 'pageFeePackage')) {
            $package = $payment->pageFeePackage;
        }

        $template = $package?->invoiceTermsTemplate;
        $section = strtolower(trim((string) ($template->section ?? '')));
        if ($template && ($section === 'consulting' || $section === '')) {
            $body = trim((string) ($template->body ?? ''));
            if ($body !== '' && $section === 'consulting') {
                return $body;
            }
        }

        if (class_exists(\App\Models\InvoiceTermsTemplate::class)) {
            \App\Models\InvoiceTermsTemplate::ensureTable();
            $query = \App\Models\InvoiceTermsTemplate::query()->where('is_active', true)->orderBy('id');
            if (\Illuminate\Support\Facades\Schema::hasColumn('invoice_terms_templates', 'section')) {
                $query->where('section', 'consulting');
            } else {
                return '';
            }
            $consulting = $query->first();
            $body = trim((string) ($consulting->body ?? ''));
            if ($body !== '') {
                return $body;
            }
        }

        return '';
    }
}

if (! function_exists('invoice_terms_html')) {
    function invoice_terms_html($payment): string
    {
        if (invoice_payment_section($payment) === 'consulting') {
            return invoice_consulting_terms_html($payment);
        }

        return (string) ($payment->terms_conditions ?? '');
    }
}

if (! function_exists('invoice_document_branding')) {
    /**
     * @return array{section:string,logo_src:string,logo_path:?string,company:string,address:string,phone:string,email:string,website:string,party_label:string,footer:array<string,string>}
     */
    function invoice_document_branding($payment = null, bool $forPdf = false): array
    {
        $section = invoice_payment_section($payment);
        $schoolLogoPath = public_path('frontend/images/pngs/logo-color.png');
        $school = [
            'section' => 'school',
            'logo_src' => $forPdf ? $schoolLogoPath : asset('frontend/images/pngs/logo-color.png'),
            'logo_path' => is_file($schoolLogoPath) ? $schoolLogoPath : null,
            'company' => 'Berkeley School of Business, Arts & Sciences',
            'address' => 'Berkeley Square, Mayfair, London, W1J, UK',
            'phone' => '+44 7306 279111',
            'email' => invoice_header_email(),
            'website' => 'www.eduberkeley.com',
            'party_label' => 'Student Details',
            'footer' => invoice_footer_settings(),
        ];

        if ($section !== 'consulting') {
            return $school;
        }

        $branding = function_exists('resolve_site_path_branding') ? resolve_site_path_branding('consulting') : null;
        $logoPath = $branding && method_exists($branding, 'logoLocalPath') ? $branding->logoLocalPath() : null;
        $logoUrl = $branding && method_exists($branding, 'logoUrl') ? (string) $branding->logoUrl() : '';
        $company = trim((string) ($branding->invoice_company_name ?? ''));
        if ($company === '') {
            $company = trim((string) ($branding->name ?? '')) ?: 'Berkeley Consulting';
        }
        $email = trim((string) ($branding->invoice_email ?? ''));
        if ($email === '') {
            $email = trim((string) ($branding->mail_from_address ?? '')) ?: 'consulting@eduberkeley.com';
        }
        $website = trim((string) ($branding->invoice_website ?? '')) ?: 'www.eduberkeley.com/consulting';
        $footerLine = trim((string) ($branding->invoice_footer ?? ''));

        return [
            'section' => 'consulting',
            'logo_src' => $forPdf ? (string) ($logoPath ?: '') : ($logoUrl !== '' ? $logoUrl : ''),
            'logo_path' => $logoPath,
            'company' => $company,
            'address' => trim((string) ($branding->invoice_address ?? '')),
            'phone' => trim((string) ($branding->invoice_phone ?? '')),
            'email' => $email,
            'website' => $website,
            'party_label' => 'Client Details',
            'footer' => [
                'usa' => '',
                'uk' => '',
                'middle_east' => $footerLine,
                'email' => $email,
                'website' => $website,
                'presence' => '',
            ],
        ];
    }
}
