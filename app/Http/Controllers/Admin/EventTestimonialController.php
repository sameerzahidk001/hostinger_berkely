<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventReview;
use App\Models\EventTestimonial;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class EventTestimonialController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventTestimonial::ensureTable();
        EventReview::ensureTable();
    }

    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $rows = EventTestimonial::query()
            ->with(['event', 'user'])
            ->when($status === 'show', fn ($q) => $q->where('status', 'show'))
            ->when($status === 'hide', fn ($q) => $q->where('status', 'hide'))
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.events.testimonials', compact('rows', 'status'));
    }

    public function update(Request $request, string $id)
    {
        $row = EventTestimonial::query()->findOrFail($id);
        $data = $request->validate([
            'status' => 'nullable|in:show,hide',
            'is_locked' => 'nullable|in:0,1',
            'priority' => 'nullable|integer|min:0|max:9999',
        ]);
        if (array_key_exists('status', $data) && $data['status'] !== null) {
            $row->status = $data['status'];
            if ($row->status === 'show') {
                $row->is_locked = true;
            }
        }
        if (array_key_exists('is_locked', $data) && $data['is_locked'] !== null) {
            $row->is_locked = (bool) $data['is_locked'];
        }
        if (array_key_exists('priority', $data)) {
            $row->priority = $data['priority'];
        }
        $row->save();

        return back()->with('success', 'Testimonial updated.');
    }

    public function destroy(string $id)
    {
        EventTestimonial::query()->where('id', $id)->delete();

        return back()->with('success', 'Testimonial removed.');
    }

    public function pushReview(string $id)
    {
        $review = EventReview::query()->with(['event', 'user'])->findOrFail($id);
        EventTestimonial::ensureTable();

        $existing = EventTestimonial::query()->where('review_id', $review->id)->first();
        if ($existing) {
            return back()->with('success', 'This review is already on Testimonials.');
        }

        EventTestimonial::query()->create([
            'event_id' => $review->event_id,
            'user_id' => $review->user_id,
            'review_id' => $review->id,
            'name' => optional($review->user)->name ?: 'Member',
            'text' => $review->comment,
            'rating' => $review->stars,
            'image' => optional($review->user)->image,
            'status' => $review->is_published ? 'show' : 'hide',
            'is_locked' => true,
            'date' => optional($review->updated_at ?: $review->created_at)->toDateString(),
        ]);

        return back()->with('success', 'Review pushed to Testimonials.');
    }
}
