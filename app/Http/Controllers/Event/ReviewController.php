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
        remember_path_auth_prefix('events');
    }

    public function store(Request $request, string $slug)
    {
        $event = Event::query()->where('slug', $slug)->where('status', 'published')->firstOrFail();
        if (! Auth::check() || ! EventReview::userCanReview((int) $event->id, (int) Auth::id())) {
            return back()->withErrors(['review' => 'Please sign in to leave a star rating and review.']);
        }

        $data = $request->validate([
            'stars' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:2000',
        ]);

        EventReview::query()->updateOrCreate(
            ['event_id' => $event->id, 'user_id' => Auth::id()],
            [
                'stars' => (int) $data['stars'],
                'comment' => trim((string) $data['comment']),
                'is_published' => false,
            ]
        );

        return redirect()
            ->to(route('events.show', $event->slug) . '#reviews')
            ->with('status', 'Thank you. Your review was submitted and will appear after approval.');
    }
}
