<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventReview;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class EventReviewController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventReview::ensureTable();
    }

    public function index(Request $request)
    {
        $published = $request->query('published', '0');
        $hasPending = EventReview::hasPendingColumns();
        $rows = EventReview::query()
            ->with(['event', 'user'])
            ->when($published === '1', function ($q) use ($hasPending) {
                $q->where('is_published', true);
                if ($hasPending) {
                    $q->where(function ($inner) {
                        $inner->whereNull('pending_comment')->orWhere('pending_comment', '');
                    });
                }
            })
            ->when($published === '0', function ($q) use ($hasPending) {
                $q->where(function ($inner) use ($hasPending) {
                    $inner->where('is_published', false);
                    if ($hasPending) {
                        $inner->orWhere(function ($pending) {
                            $pending->whereNotNull('pending_comment')->where('pending_comment', '!=', '');
                        });
                    }
                });
            })
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.events.reviews', compact('rows', 'published'));
    }

    public function update(Request $request, string $id)
    {
        $row = EventReview::query()->findOrFail($id);
        $request->validate([
            'is_published' => 'required|in:0,1',
        ]);
        if ($request->boolean('is_published')) {
            $row->applyPendingEdit();
            $row->is_published = true;
            $row->save();

            return back()->with('success', 'Review approved for public view.');
        }

        if ($row->is_published && $row->hasPendingEdit()) {
            $row->clearPendingEdit();
            $row->save();

            return back()->with('success', 'Pending review edit discarded. The approved review is unchanged.');
        }

        $row->is_published = false;
        $row->save();

        return back()->with('success', 'Review hidden from public view.');
    }

    public function destroy(string $id)
    {
        EventReview::query()->where('id', $id)->delete();

        return back()->with('success', 'Review removed.');
    }
}
