<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventLivestream;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class EventLivestreamController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventLivestream::ensureTable();
    }

    public function store(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        $data = $this->validated($request);
        $data['event_id'] = $event->id;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_public'] = $request->boolean('is_public', true);
        EventLivestream::query()->create($data);

        return back()->with('success', 'Livestream link added.');
    }

    public function update(Request $request, string $eventId, string $id)
    {
        $row = EventLivestream::query()->where('event_id', $eventId)->findOrFail($id);
        $data = $this->validated($request);
        $row->fill($data);
        $row->sort_order = (int) ($data['sort_order'] ?? 0);
        $row->is_public = $request->boolean('is_public');
        $row->save();

        return back()->with('success', 'Livestream link updated.');
    }

    public function destroy(string $eventId, string $id)
    {
        EventLivestream::query()->where('event_id', $eventId)->where('id', $id)->delete();

        return back()->with('success', 'Livestream link removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'platform' => 'required|in:youtube,linkedin,facebook',
            'title' => 'nullable|string|max:180',
            'source_url' => 'required|string|max:500',
            'thumbnail_url' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
            'is_public' => 'nullable|boolean',
        ]);
        $data['title'] = trim((string) ($data['title'] ?? '')) ?: null;
        $data['thumbnail_url'] = trim((string) ($data['thumbnail_url'] ?? '')) ?: null;
        $data['source_url'] = trim((string) $data['source_url']);

        return $data;
    }
}
