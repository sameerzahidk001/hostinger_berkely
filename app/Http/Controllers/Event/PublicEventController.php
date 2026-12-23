<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventTopic;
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
        $typeFilter = $request->query('type', '');
        $topicSlug = trim((string) $request->query('topic', ''));
        $yearMode = $request->query('year', 'all'); // this|next|custom|all
        $from = $request->query('from');
        $to = $request->query('to');
        $location = trim((string) $request->query('location', ''));
        $now = now();

        $query = Event::query()->with('topics')->where('status', 'published');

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

        if (in_array($typeFilter, ['physical_conference', 'online_conference'], true)) {
            $query->where('event_type', $typeFilter);
        }

        if ($topicSlug !== '') {
            $query->whereHas('topics', fn ($q) => $q->where('event_topics.slug', $topicSlug));
        }

        if ($location !== '') {
            $query->where(function ($q) use ($location) {
                $q->where('city', 'like', '%' . $location . '%')
                    ->orWhere('country', 'like', '%' . $location . '%')
                    ->orWhere('venue', 'like', '%' . $location . '%');
            });
        }

        $year = (int) $now->format('Y');
        if ($yearMode === 'this') {
            $query->where(function ($q) use ($year) {
                $q->whereNull('starts_at')
                    ->orWhereYear('starts_at', $year);
            });
        } elseif ($yearMode === 'next') {
            $query->whereYear('starts_at', $year + 1);
        } elseif ($yearMode === 'custom') {
            if ($from) {
                $query->whereDate('starts_at', '>=', $from);
            }
            if ($to) {
                $query->whereDate('starts_at', '<=', $to);
            }
        }

        $rows = $query->paginate(20)->withQueryString();
        $now = now();
        $topics = EventTopic::query()
            ->where('is_active', true)
            ->withCount(['publishedEvents as upcoming_events_count' => function ($q) use ($now) {
                $q->where(function ($q2) use ($now) {
                    $q2->whereNull('starts_at')
                        ->orWhere('starts_at', '>=', $now)
                        ->orWhere(function ($q3) use ($now) {
                            $q3->whereNotNull('ends_at')->where('ends_at', '>=', $now);
                        });
                });
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $cmsSections = $this->listingCmsSections($tab);
        $listingRoute = $tab === 'past' ? 'events.past' : ($request->routeIs('events.upcoming') ? 'events.upcoming' : 'events.index');
        $hasCmsBanner = $cmsSections->contains(function ($section) {
            return in_array($section->section_type, ['banner', 'hero-banner'], true);
        });

        return view('events.public.index', compact(
            'rows', 'tab', 'topics', 'typeFilter', 'topicSlug', 'yearMode', 'from', 'to', 'location', 'year',
            'cmsSections', 'listingRoute', 'hasCmsBanner'
        ));
    }

    private function listingCmsSections(string $tab)
    {
        $paths = $tab === 'past'
            ? ['events/past', 'events']
            : ['events', 'events/upcoming'];

        $sections = collect();
        $seen = [];
        foreach ($paths as $path) {
            if (! function_exists('resolve_public_page_by_path')) {
                continue;
            }
            $page = resolve_public_page_by_path($path);
            if (! $page) {
                continue;
            }
            $page->load('sections');
            foreach ($page->sections as $section) {
                if (isset($seen[$section->id])) {
                    continue;
                }
                $seen[$section->id] = true;
                $decoded = is_string($section->data) ? json_decode($section->data, true) : $section->data;
                $section->data = is_array($decoded) ? $decoded : [];
                $sections->push($section);
            }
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

        return view('events.public.topic', compact('topic', 'rows', 'tab'));
    }

    public function show(string $slug)
    {
        \App\Models\EventPartner::ensureTable();
        \App\Models\EventLivestream::ensureTable();
        $row = Event::query()
            ->with([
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
            ])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        $agendaByDay = $row->agendaSessions->groupBy(function ($session) {
            return optional($session->day_date)->format('Y-m-d') ?: 'undated';
        });

        $featured = $row->publicSpeakers->where('is_featured', true)->values();
        $regularSpeakers = $row->publicSpeakers->where('is_featured', false)->values();
        $canReview = false;
        $myReview = null;
        if (\Illuminate\Support\Facades\Auth::check()) {
            \App\Models\EventReview::ensureTable();
            $canReview = \App\Models\EventReview::userCanReview((int) $row->id, (int) \Illuminate\Support\Facades\Auth::id());
            $myReview = \App\Models\EventReview::query()
                ->where('event_id', $row->id)
                ->where('user_id', \Illuminate\Support\Facades\Auth::id())
                ->first();
        }

        return view('events.public.show', compact('row', 'agendaByDay', 'featured', 'regularSpeakers', 'canReview', 'myReview'));
    }
}
