<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventSpeaker;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class EventSpeakerController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function store(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        $data = $this->validated($request);
        EventSpeaker::ensureExtraColumns();
        $data['event_id'] = $event->id;
        $data['user_id'] = ! empty($data['user_id']) ? (int) $data['user_id'] : null;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_public'] = $request->boolean('is_public', true);
        $data['is_featured'] = $request->boolean('is_featured');
        EventSpeaker::query()->create($data);

        return back()->with('success', 'Speaker added.');
    }

    public function update(Request $request, string $eventId, string $id)
    {
        $row = EventSpeaker::query()->where('event_id', $eventId)->findOrFail($id);
        $data = $this->validated($request);
        EventSpeaker::ensureExtraColumns();
        $data['user_id'] = ! empty($data['user_id']) ? (int) $data['user_id'] : null;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $row->fill($data);
        $row->is_public = $request->boolean('is_public');
        $row->is_featured = $request->boolean('is_featured');
        $row->save();

        return back()->with('success', 'Speaker updated.');
    }

    public function destroy(string $eventId, string $id)
    {
        EventSpeaker::query()->where('event_id', $eventId)->where('id', $id)->delete();

        return back()->with('success', 'Speaker removed.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:180',
            'user_id' => 'nullable|integer|exists:users,id',
            'job_title' => 'nullable|string|max:180',
            'organisation' => 'nullable|string|max:180',
            'bio' => 'nullable|string',
            'credentials' => 'nullable|string|max:255',
            'photo' => 'nullable|string|max:255',
            'website_url' => 'nullable|string|max:255',
            'linkedin_url' => 'nullable|string|max:255',
            'instagram_url' => 'nullable|string|max:255',
            'featured_role' => 'nullable|string|max:80',
            'sort_order' => 'nullable|integer|min:0',
        ]);
    }
}
