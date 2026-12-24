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

        $stars = (int) $data['stars'];
        $comment = trim((string) $data['comment']);
        $existing = EventReview::query()
            ->where('event_id', $event->id)
            ->where('user_id', Auth::id())
            ->first();

        if ($existing && $existing->is_published && EventReview::hasPendingColumns()) {
            $existing->pending_stars = $stars;
            $existing->pending_comment = $comment;
            $existing->save();
        } else {
            $payload = [
                'stars' => $stars,
                'comment' => $comment,
                'is_published' => false,
            ];
            if (EventReview::hasPendingColumns()) {
                $payload['pending_stars'] = null;
                $payload['pending_comment'] = null;
            }
            EventReview::query()->updateOrCreate(
                ['event_id' => $event->id, 'user_id' => Auth::id()],
                $payload
            );
        }

        return redirect()
            ->to(route('events.show', $event->slug) . '#reviews')
            ->with('status', 'Thank you. Your review was submitted and will appear after approval.');
    }
}
