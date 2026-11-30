<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventGalleryItem;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class EventGalleryController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function store(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        $data = $request->validate([
            'media_type' => 'required|in:image,video',
            'title' => 'nullable|string|max:180',
            'caption' => 'nullable|string|max:2000',
            'source_url' => 'required|string|max:500',
            'workdrive_file_id' => 'nullable|string|max:120',
            'thumbnail_url' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['event_id'] = $event->id;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_public'] = $request->boolean('is_public', true);
        EventGalleryItem::query()->create($data);

        return back()->with('success', 'Gallery item added.');
    }

    public function update(Request $request, string $eventId, string $id)
    {
        $row = EventGalleryItem::query()->where('event_id', $eventId)->findOrFail($id);
        $data = $request->validate([
            'media_type' => 'required|in:image,video',
            'title' => 'nullable|string|max:180',
            'caption' => 'nullable|string|max:2000',
            'source_url' => 'required|string|max:500',
            'workdrive_file_id' => 'nullable|string|max:120',
            'thumbnail_url' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $row->fill($data);
        $row->sort_order = (int) ($data['sort_order'] ?? 0);
        $row->is_public = $request->boolean('is_public');
        $row->save();

        return back()->with('success', 'Gallery item updated.');
    }

    public function destroy(string $eventId, string $id)
    {
        EventGalleryItem::query()->where('event_id', $eventId)->where('id', $id)->delete();

        return back()->with('success', 'Gallery item removed.');
    }
}
