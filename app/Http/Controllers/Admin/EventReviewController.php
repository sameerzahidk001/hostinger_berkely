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
        $rows = EventReview::query()
            ->with(['event', 'user'])
            ->when($published === '1', fn ($q) => $q->where('is_published', true))
            ->when($published === '0', fn ($q) => $q->where('is_published', false))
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
        $row->is_published = $request->boolean('is_published');
        $row->save();

        return back()->with('success', $row->is_published ? 'Review approved for public view.' : 'Review hidden from public view.');
    }

    public function destroy(string $id)
    {
        EventReview::query()->where('id', $id)->delete();

        return back()->with('success', 'Review removed.');
    }
}
