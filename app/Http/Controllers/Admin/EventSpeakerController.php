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
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'user_id' => 'nullable|integer|exists:users,id',
            'job_title' => 'nullable|string|max:180',
            'organisation' => 'nullable|string|max:180',
            'bio' => 'nullable|string',
            'photo' => 'nullable|string|max:255',
            'website_url' => 'nullable|string|max:255',
            'linkedin_url' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        EventSpeaker::ensureUserIdColumn();
        $data['event_id'] = $event->id;
        $data['user_id'] = ! empty($data['user_id']) ? (int) $data['user_id'] : null;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_public'] = $request->boolean('is_public', true);

        EventSpeaker::query()->create($data);

        return back()->with('success', 'Speaker added.');
    }

    public function update(Request $request, string $eventId, string $id)
    {
        $row = EventSpeaker::query()->where('event_id', $eventId)->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'user_id' => 'nullable|integer|exists:users,id',
            'job_title' => 'nullable|string|max:180',
            'organisation' => 'nullable|string|max:180',
            'bio' => 'nullable|string',
            'photo' => 'nullable|string|max:255',
            'website_url' => 'nullable|string|max:255',
            'linkedin_url' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        EventSpeaker::ensureUserIdColumn();
        $data['user_id'] = ! empty($data['user_id']) ? (int) $data['user_id'] : null;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $row->fill($data);
        $row->is_public = $request->boolean('is_public');
        $row->save();

        return back()->with('success', 'Speaker updated.');
    }

    public function destroy(string $eventId, string $id)
    {
        EventSpeaker::query()->where('event_id', $eventId)->where('id', $id)->delete();

        return back()->with('success', 'Speaker removed.');
    }
}
