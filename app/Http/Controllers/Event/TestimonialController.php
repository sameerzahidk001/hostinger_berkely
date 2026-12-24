<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventApplication;
use App\Models\EventTestimonial;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TestimonialController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventTestimonial::ensureTable();
    }

    public function publicIndex(Request $request)
    {
        $eventSlug = trim((string) $request->query('event', ''));
        $search = trim((string) $request->query('search', ''));
        $sort = trim((string) $request->query('sort', ''));

        $query = EventTestimonial::query()
            ->with(['event', 'user'])
            ->where('status', 'show');

        $event = null;
        if ($eventSlug !== '') {
            $event = Event::query()->where('slug', $eventSlug)->first();
            if ($event) {
                $query->where('event_id', $event->id);
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('city', 'like', '%' . $search . '%')
                    ->orWhere('country', 'like', '%' . $search . '%')
                    ->orWhere('text', 'like', '%' . $search . '%')
                    ->orWhereHas('event', function ($eventQuery) use ($search) {
                        $eventQuery->where('title', 'like', '%' . $search . '%');
                    });
            });
        }

        switch ($sort) {
            case 'latest':
                $query->orderByDesc('date')->orderByDesc('id');
                break;
            case 'oldest':
                $query->orderBy('date')->orderBy('id');
                break;
            case 'rating_high':
                $query->orderByDesc('rating')->orderByDesc('id');
                break;
            case 'rating_low':
                $query->orderBy('rating')->orderByDesc('id');
                break;
            default:
                $query->orderByRaw('ISNULL(priority), priority ASC')
                    ->orderByDesc('id');
                break;
        }

        $events = Event::query()
            ->whereIn('id', EventTestimonial::query()->where('status', 'show')->pluck('event_id')->filter()->unique())
            ->orderBy('title')
            ->get(['id', 'title', 'slug']);

        $cmsSections = $this->testimonialCmsSections()->reject(function ($section) {
            return ($section->section_type ?? '') === 'event-testimonials';
        })->values();
        $hasCmsBanner = $cmsSections->contains(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });

        return view('events.public.testimonials', [
            'testimonials' => $query->paginate(6)->withQueryString(),
            'events' => $events,
            'event' => $event,
            'search' => $search,
            'sort' => $sort,
            'cmsSections' => $cmsSections,
            'hasCmsBanner' => $hasCmsBanner,
        ]);
    }

    private function testimonialCmsSections()
    {
        if (! function_exists('resolve_public_page_by_path')) {
            return collect();
        }

        $page = resolve_public_page_by_path('events/testimonials');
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

    public function index()
    {
        $rows = EventTestimonial::query()
            ->with('event')
            ->where('user_id', Auth::id())
            ->orderByDesc('id')
            ->get();

        $registeredEventIds = EventApplication::query()
            ->where('user_id', Auth::id())
            ->whereIn('status', ['pending', 'approved'])
            ->pluck('event_id')
            ->unique()
            ->all();

        $events = Event::query()
            ->whereIn('id', $registeredEventIds ?: [0])
            ->orderByDesc('starts_at')
            ->get(['id', 'title']);

        return view('events.portal.testimonials', [
            'rows' => $rows,
            'events' => $events,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'event_id' => 'required|integer|exists:events,id',
            'text' => 'required|string|max:2000',
            'rating' => 'required|integer|min:1|max:5',
            'city' => 'nullable|string|max:120',
            'country' => 'nullable|string|max:120',
        ]);

        $registered = EventApplication::query()
            ->where('user_id', Auth::id())
            ->where('event_id', $data['event_id'])
            ->whereIn('status', ['pending', 'approved'])
            ->exists();
        if (! $registered) {
            return back()->withErrors(['event_id' => 'Register for this event before sending a testimonial.'])->withInput();
        }

        $existing = EventTestimonial::query()
            ->where('user_id', Auth::id())
            ->where('event_id', $data['event_id'])
            ->first();
        if ($existing) {
            return back()->with('fail', 'Your testimonial for this event is already submitted and locked.');
        }

        $user = Auth::user();
        $city = trim((string) ($data['city'] ?? ''));
        $country = trim((string) ($data['country'] ?? ''));
        if ($city === '') {
            $city = trim((string) ($user->city ?? ''));
        }
        if ($country === '') {
            $country = method_exists($user, 'displayCountryName')
                ? trim((string) $user->displayCountryName())
                : trim((string) ($user->country ?? ''));
            if ($country === '—') {
                $country = '';
            }
        }
        EventTestimonial::query()->create([
            'event_id' => $data['event_id'],
            'user_id' => $user->id,
            'name' => $user->name ?: 'Member',
            'city' => $city !== '' ? $city : null,
            'country' => $country !== '' ? $country : null,
            'text' => $data['text'],
            'rating' => $data['rating'],
            'image' => $user->image ?? null,
            'status' => 'hide',
            'is_locked' => true,
            'date' => now()->toDateString(),
        ]);

        return redirect()->route('events.testimonials.mine')
            ->with('success', 'Testimonial submitted. It will appear on the website after admin approval.');
    }
}
