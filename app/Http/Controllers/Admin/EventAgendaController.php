<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventAgendaSession;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class EventAgendaController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function store(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        $data = $this->validated($request, $event);
        $data['event_id'] = $event->id;
        EventAgendaSession::query()->create($data);

        return redirect()
            ->route('admin.events.agenda.edit', $event->id)
            ->with('success', 'Agenda session added.');
    }

    public function update(Request $request, string $eventId, string $id)
    {
        $event = Event::query()->findOrFail($eventId);
        $row = EventAgendaSession::query()->where('event_id', $eventId)->findOrFail($id);
        $data = $this->validated($request, $event);
        unset($data['sort_order']);
        $row->fill($data)->save();

        return redirect()
            ->route('admin.events.agenda.edit', $event->id)
            ->with('success', 'Agenda session updated.');
    }

    public function destroy(string $eventId, string $id)
    {
        EventAgendaSession::query()->where('event_id', $eventId)->where('id', $id)->delete();

        return redirect()
            ->route('admin.events.agenda.edit', $eventId)
            ->with('success', 'Agenda session removed.');
    }

    private function validated(Request $request, Event $event): array
    {
        $data = $request->validate([
            'day_date' => 'nullable|date',
            'starts_at' => 'nullable|string|max:16',
            'ends_at' => 'nullable|string|max:16',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'room' => 'nullable|string|max:120',
            'track' => 'nullable|string|max:120',
            'speaker_ids' => 'nullable|array',
            'speaker_ids.*' => 'integer',
            'speaker_types' => 'nullable|array',
            'speaker_types.*' => 'nullable|string|max:40',
        ]);
        $data['sort_order'] = 0;
        $ids = array_values(array_unique(array_map('intval', $data['speaker_ids'] ?? [])));
        $eventId = (int) (request()->route('eventId') ?? 0);
        $allowed = \App\Models\EventSpeaker::choicesForEvent($eventId)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $data['speaker_ids'] = array_values(array_intersect($ids, $allowed));
        $types = is_array($request->input('speaker_types')) ? $request->input('speaker_types') : [];
        $roles = [];
        foreach ($data['speaker_ids'] as $speakerId) {
            $roles[(string) $speakerId] = \App\Models\EventAgendaSession::normalizeSpeakerType(
                isset($types[$speakerId]) ? (string) $types[$speakerId] : (isset($types[(string) $speakerId]) ? (string) $types[(string) $speakerId] : 'speaker')
            );
        }
        unset($data['speaker_types']);
        \App\Models\EventAgendaSession::ensureSpeakerRolesColumn();
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_agenda_sessions', 'speaker_roles')) {
            $data['speaker_roles'] = $roles;
        }
        if (empty($data['day_date']) && $event->starts_at) {
            $tz = $event->timezone ?: config('app.timezone');
            $data['day_date'] = $event->starts_at->copy()->timezone($tz)->format('Y-m-d');
        }

        return $data;
    }
}
