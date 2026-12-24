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
        $query = EventTestimonial::query()
            ->with(['event', 'user'])
            ->where('status', 'show')
            ->orderByRaw('ISNULL(priority), priority ASC')
            ->orderByDesc('id');

        $event = null;
        if ($eventSlug !== '') {
            $event = Event::query()->where('slug', $eventSlug)->first();
            if ($event) {
                $query->where('event_id', $event->id);
            }
        }

        $events = Event::query()
            ->whereIn('id', EventTestimonial::query()->where('status', 'show')->pluck('event_id')->filter()->unique())
            ->orderBy('title')
            ->get(['id', 'title', 'slug']);

        return view('events.public.testimonials', [
            'testimonials' => $query->paginate(12)->withQueryString(),
            'events' => $events,
            'event' => $event,
        ]);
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
        EventTestimonial::query()->create([
            'event_id' => $data['event_id'],
            'user_id' => $user->id,
            'name' => $user->name ?: 'Member',
            'city' => $data['city'] ?? null,
            'country' => $data['country'] ?? null,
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
