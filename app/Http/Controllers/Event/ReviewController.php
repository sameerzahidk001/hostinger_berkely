<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventReview;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventReview::ensureTable();
    }

    public function store(Request $request, string $slug)
    {
        $event = Event::query()->where('slug', $slug)->where('status', 'published')->firstOrFail();
        if (! EventReview::userCanReview((int) $event->id, (int) Auth::id())) {
            return back()->withErrors(['review' => 'Only approved paid/free attendees can leave a review.']);
        }

        $data = $request->validate([
            'stars' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
        ]);

        EventReview::query()->updateOrCreate(
            ['event_id' => $event->id, 'user_id' => Auth::id()],
            [
                'stars' => (int) $data['stars'],
                'comment' => trim((string) ($data['comment'] ?? '')) ?: null,
                'is_published' => false,
            ]
        );

        return back()->with('status', 'Thank you. Your review was submitted and will appear after approval.');
    }
}
