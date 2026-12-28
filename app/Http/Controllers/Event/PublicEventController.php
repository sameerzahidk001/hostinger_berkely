<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventTopic;
use App\Services\EventListingService;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class PublicEventController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        remember_path_auth_prefix('events');
    }

    public function upcoming(Request $request)
    {
        return $this->index($request, 'upcoming');
    }

    public function past(Request $request)
    {
        return $this->index($request, 'past');
    }

    public function index(Request $request, ?string $listingTab = null)
    {
        if ($listingTab === null && $request->query('tab') === 'past') {
            return redirect()->route('events.past', $request->except('tab'));
        }
        if ($listingTab === null && $request->routeIs('events.index') && $request->query('tab') === 'upcoming') {
            return redirect()->route('events.upcoming', $request->except('tab'));
        }

        $tab = $listingTab === 'past' || ($listingTab === null && $request->query('tab') === 'past')
            ? 'past'
            : 'upcoming';
        $listing = app(EventListingService::class);
        $filters = $listing->resolveFilters($request, [
            'event_scope' => $tab,
            'show_tabs' => '0',
            'show_filters' => '1',
        ]);
        $filters['tab'] = $tab;
        $typeFilter = $filters['type'];
        $topicSlug = $filters['topic'];
        $yearMode = $filters['year'];
        $from = $filters['from'];
        $to = $filters['to'];
        $location = $filters['location'];
        $feeFilter = $filters['fee'] ?? '';
        $year = (int) now()->format('Y');

        $rows = $listing->paginate($filters);
        $topics = $listing->topics();

        $cmsSections = $this->listingCmsSections($request);
        $listingRoute = $tab === 'past' ? 'events.past' : ($request->routeIs('events.upcoming') ? 'events.upcoming' : 'events.index');
        $hasCmsBanner = $cmsSections->contains(function ($section) {
            return in_array($section->section_type, ['banner', 'hero-banner'], true);
        });
        $hasEventCards = $cmsSections->contains(function ($section) {
            return ($section->section_type ?? '') === 'event-cards';
        });
        $hasTopicCards = $cmsSections->contains(function ($section) {
            return ($section->section_type ?? '') === 'topic-cards';
        });

        return view('events.public.index', compact(
            'rows', 'tab', 'topics', 'typeFilter', 'topicSlug', 'yearMode', 'from', 'to', 'location', 'feeFilter', 'year',
            'cmsSections', 'listingRoute', 'hasCmsBanner', 'hasEventCards', 'hasTopicCards'
        ));
    }

    private function listingCmsSections(Request $request)
    {
        if ($request->routeIs('events.past')) {
            $paths = ['events/past', 'events', 'events/upcoming'];
        } elseif ($request->routeIs('events.upcoming')) {
            $paths = ['events/upcoming', 'events'];
        } else {
            $paths = ['events', 'events/upcoming'];
        }

        $sections = collect();
        $usedPath = null;
        foreach ($paths as $path) {
            $loaded = $this->decodedPageSections($path);
            if ($loaded->isEmpty()) {
                continue;
            }
            $sections = $loaded;
            $usedPath = $path;
            break;
        }

        if ($sections->isEmpty()) {
            return $sections;
        }

        $sections = $this->withSavedBannerImage($sections, $paths, $usedPath);

        return $this->withEventCardsIfMissing($sections, $paths, $usedPath);
    }

    private function decodedPageSections(string $path)
    {
        if (! function_exists('resolve_public_page_by_path')) {
            return collect();
        }
        $page = resolve_public_page_by_path($path);
        if (! $page) {
            return collect();
        }
        $page->load('sections');
        if ($page->sections->isEmpty()) {
            return collect();
        }

        return $page->sections->map(function ($section) {
            $decoded = is_string($section->data) ? json_decode($section->data, true) : $section->data;
            $section->data = is_array($decoded) ? $decoded : [];
            if (empty($section->section_type)) {
                $section->section_type = $section->data['section_type'] ?? null;
            }
            if (! empty($section->section_type) && is_string($section->section_type) && function_exists('normalize_section_type_key')) {
                $section->section_type = normalize_section_type_key($section->section_type) ?? $section->section_type;
            }

            return $section;
        })->values();
    }

    private function sectionBannerImagePath($section): ?string
    {
        $data = is_array($section->data ?? null) ? $section->data : [];
        $image = $data['image'] ?? null;
        if (is_array($image)) {
            $image = $image['path'] ?? $image['url'] ?? $image['image'] ?? null;
        }
        if (! is_string($image)) {
            return null;
        }
        $image = trim($image);
        if ($image === '' || strtolower($image) === 'null') {
            return null;
        }
        if (function_exists('displayable_media_url')) {
            return displayable_media_url($image) ? $image : null;
        }
        if (function_exists('media_url') && media_url($image)) {
            return $image;
        }

        return null;
    }

    private function withSavedBannerImage($sections, array $paths, ?string $usedPath)
    {
        $banner = $sections->first(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });
        if (! $banner || $this->sectionBannerImagePath($banner)) {
            return $sections;
        }

        foreach ($paths as $path) {
            if ($path === $usedPath) {
                continue;
            }
            foreach ($this->decodedPageSections($path) as $section) {
                if (! in_array($section->section_type ?? '', ['banner', 'hero-banner'], true)) {
                    continue;
                }
                $image = $this->sectionBannerImagePath($section);
                if (! $image) {
                    continue;
                }
                $data = is_array($banner->data) ? $banner->data : [];
                $data['image'] = $image;
                if (empty($data['image_alt']) && ! empty($section->data['image_alt'])) {
                    $data['image_alt'] = $section->data['image_alt'];
                }
                $banner->data = $data;

                return $sections;
            }
        }

        return $sections;
    }

    private function withEventCardsIfMissing($sections, array $paths, ?string $usedPath)
    {
        $hasCards = $sections->contains(function ($section) {
            return ($section->section_type ?? '') === 'event-cards';
        });
        if ($hasCards) {
            return $sections;
        }

        foreach ($paths as $path) {
            if ($path === $usedPath) {
                continue;
            }
            $cards = $this->decodedPageSections($path)->filter(function ($section) {
                return ($section->section_type ?? '') === 'event-cards';
            })->values();
            if ($cards->isEmpty()) {
                continue;
            }

            return $sections->concat($cards)->values();
        }

        return $sections;
    }

    public function topic(string $slug)
    {
        $topic = EventTopic::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $tab = request()->query('tab', 'upcoming') === 'past' ? 'past' : 'upcoming';
        $now = now();

        $query = $topic->publishedEvents()->with('topics');
        if ($tab === 'past') {
            $query->where(function ($q) use ($now) {
                $q->whereNotNull('ends_at')->where('ends_at', '<', $now)
                    ->orWhere(function ($q2) use ($now) {
                        $q2->whereNull('ends_at')->whereNotNull('starts_at')->where('starts_at', '<', $now);
                    });
            })->orderByDesc('starts_at');
        } else {
            $query->where(function ($q) use ($now) {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '>=', $now)
                    ->orWhere(function ($q2) use ($now) {
                        $q2->whereNotNull('ends_at')->where('ends_at', '>=', $now);
                    });
            })->orderBy('starts_at');
        }

        $rows = $query->paginate(12)->withQueryString();
        $paths = ['events', 'events/upcoming'];
        $sections = collect();
        $usedPath = null;
        foreach ($paths as $path) {
            $loaded = $this->decodedPageSections($path);
            if ($loaded->isEmpty()) {
                continue;
            }
            $sections = $loaded;
            $usedPath = $path;
            break;
        }
        if ($sections->isNotEmpty()) {
            $sections = $this->withSavedBannerImage($sections, $paths, $usedPath);
        }
        $bannerSection = $sections->first(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });
        $topics = app(EventListingService::class)->topics();

        return view('events.public.topic', compact('topic', 'rows', 'tab', 'bannerSection', 'topics'));
    }

    public function show(string $slug)
    {
        \App\Models\EventPartner::ensureTable();
        if (class_exists(\App\Models\EventCompany::class)) {
            \App\Models\EventCompany::ensureTable();
        }
        \App\Models\EventLivestream::ensureTable();
        Event::ensureFeatureColumns();
        $with = [
                'publicSpeakers.user',
                'partners',
                'agendaSessions',
                'topics',
                'packages',
                'sponsorPackages',
                'exhibitorPackages',
                'applications.user',
                'publicGalleryItems',
                'publicLivestreams',
                'publishedReviews.user',
            ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_gallery_items', 'speaker_id')) {
            $with[] = 'publicGalleryItems.speaker';
            $with[] = 'publicGalleryItems.member';
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('event_gallery_sections')) {
            $with[] = 'publicGallerySections';
        }
        $row = Event::query()
            ->with($with)
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        // CMS pages such as events/cfo-conferences share this slug route.
        // If no published event matches, render the saved page instead of 404.
        if (! $row) {
            return app(\App\Http\Controllers\WelcomeController::class)->pages('events/' . $slug);
        }

        $agendaSessions = $row->agendaSessions
            ->sortBy(function ($session) use ($row) {
                $day = method_exists($row, 'agendaDisplayDate')
                    ? $row->agendaDisplayDate($session)
                    : (optional($session->day_date)->format('Y-m-d') ?: 'undated');
                $time = trim((string) ($session->starts_at ?? '')) ?: '99:99';

                return $day . ' ' . $time . ' ' . str_pad((string) $session->id, 8, '0', STR_PAD_LEFT);
            })
            ->values();
        $agendaByDay = $agendaSessions->groupBy(function ($session) use ($row) {
            if (method_exists($row, 'agendaDisplayDate')) {
                return $row->agendaDisplayDate($session);
            }

            return optional($session->day_date)->format('Y-m-d') ?: 'undated';
        });

        $featured = $row->publicSpeakers->where('is_featured', true)->values();
        $regularSpeakers = $row->publicSpeakers->where('is_featured', false)->values();
        $canReview = false;
        $myReview = null;
        if (\Illuminate\Support\Facades\Auth::check()) {
            \App\Models\EventReview::ensureTable();
            $canReview = \Illuminate\Support\Facades\Auth::check();
            $myReview = \App\Models\EventReview::query()
                ->with('user')
                ->where('event_id', $row->id)
                ->where('user_id', \Illuminate\Support\Facades\Auth::id())
                ->first();
        }

        $relatedEvents = collect();
        $upcomingEvents = collect();
        $primaryTopic = $row->topics->first();
        if ($primaryTopic) {
            $now = now();
            $topicEvents = $primaryTopic->publishedEvents()
                ->with('topics')
                ->where('events.id', '!=', $row->id);

            $relatedEvents = (clone $topicEvents)
                ->where(function ($q) use ($now) {
                    $q->whereNotNull('ends_at')->where('ends_at', '<', $now)
                        ->orWhere(function ($q2) use ($now) {
                            $q2->whereNull('ends_at')->whereNotNull('starts_at')->where('starts_at', '<', $now);
                        });
                })
                ->orderByDesc('starts_at')
                ->limit(12)
                ->get();

            $upcomingEvents = (clone $topicEvents)
                ->where(function ($q) use ($now) {
                    $q->whereNull('starts_at')
                        ->orWhere('starts_at', '>=', $now)
                        ->orWhere(function ($q2) use ($now) {
                            $q2->whereNotNull('ends_at')->where('ends_at', '>=', $now);
                        });
                })
                ->orderBy('starts_at')
                ->limit(12)
                ->get();
        }

        return view('events.public.show', compact('row', 'agendaByDay', 'featured', 'regularSpeakers', 'canReview', 'myReview', 'relatedEvents', 'upcomingEvents'));
    }
}
