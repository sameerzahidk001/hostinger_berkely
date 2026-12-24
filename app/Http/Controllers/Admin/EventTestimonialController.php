<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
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

    public function create()
    {
        return view('admin.events.testimonial-form', $this->formData(new EventTestimonial([
            'status' => 'show',
            'is_locked' => true,
            'rating' => 5,
            'date' => now()->toDateString(),
        ]), 'create'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedForm($request);
        $data['image'] = $this->storeImage($request, null);
        $data['is_locked'] = true;
        $data['user_id'] = null;
        EventTestimonial::query()->create($data);

        return redirect()->route('admin.events.testimonials.index')
            ->with('success', 'Testimonial added.');
    }

    public function edit(string $id)
    {
        $row = EventTestimonial::query()->findOrFail($id);

        return view('admin.events.testimonial-form', $this->formData($row, 'edit'));
    }

    public function update(Request $request, string $id)
    {
        $row = EventTestimonial::query()->findOrFail($id);

        if ($request->filled('name') || $request->filled('text') || $request->filled('event_id')) {
            $data = $this->validatedForm($request);
            $data['image'] = $this->storeImage($request, $row->image);
            $data['is_locked'] = true;
            $row->fill($data)->save();

            return redirect()->route('admin.events.testimonials.index')
                ->with('success', 'Testimonial updated.');
        }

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
            'text' => $review->is_published ? $review->comment : $review->submittedComment(),
            'rating' => $review->is_published ? $review->stars : $review->submittedStars(),
            'image' => optional($review->user)->image,
            'status' => $review->is_published ? 'show' : 'hide',
            'is_locked' => true,
            'date' => optional($review->updated_at ?: $review->created_at)->toDateString(),
        ]);

        return back()->with('success', 'Review pushed to Testimonials.');
    }

    private function formData(EventTestimonial $row, string $mode): array
    {
        return [
            'row' => $row,
            'mode' => $mode,
            'events' => Event::query()->orderByDesc('starts_at')->get(['id', 'title']),
            'countries' => Country::query()->orderBy('name')->get(['id', 'name']),
        ];
    }

    private function validatedForm(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'event_id' => 'required|integer|exists:events,id',
            'city' => 'required|string|max:120',
            'country' => 'required|string|max:120',
            'date' => 'required|date',
            'rating' => 'required|integer|min:1|max:5',
            'text' => 'required|string|max:2000',
            'status' => 'required|in:show,hide',
            'priority' => 'nullable|integer|min:0|max:9999',
            'image_file' => 'nullable|file|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);
        unset($data['image_file']);

        return $data;
    }

    private function storeImage(Request $request, ?string $current): ?string
    {
        if ($request->boolean('remove_image') && ! $request->hasFile('image_file')) {
            return null;
        }
        if (! $request->hasFile('image_file')) {
            return $current ?: null;
        }

        $file = $request->file('image_file');
        $name = 'event-testimonial-' . time() . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
        $dir = public_path('images/events/testimonials');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (function_exists('public_upload_move')) {
            public_upload_move($file, $dir, $name);
        } else {
            $file->move($dir, $name);
        }

        return 'images/events/testimonials/' . $name;
    }
}
