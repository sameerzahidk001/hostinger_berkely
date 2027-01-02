<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Event;
use App\Models\EventSpeaker;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class EventSpeakerController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function index(Request $request)
    {
        EventSpeaker::ensureTable();
        EventSpeaker::ensureNullableEventId();

        $search = trim((string) $request->query('q', ''));
        $missingPhoto = $request->query('photo') === 'missing';
        $query = EventSpeaker::query()
            ->with($missingPhoto ? ['event', 'user'] : ['event'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%' . $search . '%')
                        ->orWhere('job_title', 'like', '%' . $search . '%')
                        ->orWhere('organisation', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('name')
            ->orderBy('id');

        if ($missingPhoto) {
            $rows = $query->get()->filter(fn (EventSpeaker $speaker) => ! $speaker->photoUrl())->values();
            $page = max(1, (int) $request->query('page', 1));
            $speakers = new LengthAwarePaginator(
                $rows->forPage($page, 25)->values(),
                $rows->count(),
                25,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $speakers = $query->paginate(25)->withQueryString();
        }

        $assigned = $this->assignedEventsBySpeaker($speakers->getCollection()->pluck('id')->all());
        $speakers->getCollection()->each(function (EventSpeaker $speaker) use ($assigned) {
            $speaker->assigned_events = $assigned[(int) $speaker->id] ?? collect();
        });

        return view('admin.events.speakers', compact('speakers', 'search', 'missingPhoto'));
    }

    /**
     * @param  list<int>  $speakerIds
     * @return array<int, \Illuminate\Support\Collection<int, Event>>
     */
    private function assignedEventsBySpeaker(array $speakerIds): array
    {
        $speakerIds = array_values(array_unique(array_map('intval', $speakerIds)));
        $map = [];
        foreach ($speakerIds as $speakerId) {
            $map[$speakerId] = [];
        }
        if ($speakerIds === []) {
            return [];
        }

        \App\Models\EventAgendaSession::ensureTable();
        foreach (\App\Models\EventAgendaSession::query()->get(['event_id', 'speaker_ids']) as $session) {
            foreach ($session->speakerIdList() as $speakerId) {
                if (isset($map[$speakerId])) {
                    $map[$speakerId][] = (int) $session->event_id;
                }
            }
        }
        foreach (EventSpeaker::query()->whereIn('id', $speakerIds)->whereNotNull('event_id')->get(['id', 'event_id']) as $speaker) {
            $map[(int) $speaker->id][] = (int) $speaker->event_id;
        }

        $eventIds = collect($map)->flatten()->unique()->filter()->values()->all();
        $events = $eventIds === []
            ? collect()
            : Event::query()->whereIn('id', $eventIds)->orderByDesc('starts_at')->get(['id', 'title', 'slug', 'status', 'starts_at'])->keyBy('id');

        $result = [];
        foreach ($map as $speakerId => $ids) {
            $result[$speakerId] = collect(array_unique($ids))
                ->map(fn ($eventId) => $events->get($eventId))
                ->filter()
                ->values();
        }

        return $result;
    }

    public function createLibrary()
    {
        return view('admin.events.speaker-form', [
            'speaker' => new EventSpeaker(),
            'countries' => $this->countryOptions(),
        ]);
    }

    public function editLibrary(string $id)
    {
        $speaker = EventSpeaker::query()->with('event')->findOrFail($id);
        if (trim((string) ($speaker->country ?? '')) === '') {
            $speaker->country = 'United Arab Emirates';
        }

        return view('admin.events.speaker-form', [
            'speaker' => $speaker,
            'countries' => $this->countryOptions(),
        ]);
    }

    private function countryOptions()
    {
        try {
            return Country::query()->orderBy('name')->get(['id', 'name']);
        } catch (\Throwable $e) {
            return collect();
        }
    }

    public function storeLibrary(Request $request)
    {
        EventSpeaker::ensureTable();
        EventSpeaker::ensureNullableEventId();
        $data = $this->validated($request);
        $data['photo'] = $this->storePhoto($request, $data['photo'] ?? null);
        $data['event_id'] = null;
        unset($data['user_id'], $data['featured_role']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_public'] = $request->boolean('is_public', true);
        EventSpeaker::query()->create($data);

        return redirect()->route('admin.events.speaker-library.index')->with('success', 'Speaker added to the list.');
    }

    public function updateLibrary(Request $request, string $id)
    {
        $row = EventSpeaker::query()->findOrFail($id);
        EventSpeaker::ensureExtraColumns();
        $data = $this->validated($request);
        $data['photo'] = $this->storePhoto($request, $data['photo'] ?? $row->photo);
        EventSpeaker::ensureExtraColumns();
        unset($data['user_id'], $data['featured_role']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $row->fill($data);
        $row->is_public = $request->boolean('is_public');
        $row->save();

        return redirect()->route('admin.events.speaker-library.index')->with('success', 'Speaker updated.');
    }

    public function destroyLibrary(string $id)
    {
        EventSpeaker::query()->where('id', $id)->delete();

        return redirect()->route('admin.events.speaker-library.index')->with('success', 'Speaker removed.');
    }

    public function store(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        $data = $this->validated($request);
        $data['photo'] = $this->storePhoto($request, $data['photo'] ?? null);
        EventSpeaker::ensureExtraColumns();
        $data['event_id'] = $event->id;
        unset($data['user_id'], $data['featured_role']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_public'] = $request->boolean('is_public', true);
        EventSpeaker::query()->create($data);

        return back()->with('success', 'Speaker added.');
    }

    public function update(Request $request, string $eventId, string $id)
    {
        $row = EventSpeaker::query()->where('event_id', $eventId)->findOrFail($id);
        $data = $this->validated($request);
        $data['photo'] = $this->storePhoto($request, $data['photo'] ?? $row->photo);
        EventSpeaker::ensureExtraColumns();
        unset($data['user_id'], $data['featured_role']);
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

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'user_id' => 'nullable|integer|exists:users,id',
            'job_title' => 'nullable|string|max:180',
            'organisation' => 'nullable|string|max:180',
            'country' => 'nullable|string|max:120',
            'bio' => 'nullable|string',
            'credentials' => 'nullable|string|max:255',
            'photo' => 'nullable|string|max:255',
            'photo_file' => function_exists('lms_image_upload_rule') ? lms_image_upload_rule('nullable', false) : 'nullable|image|max:5120',
            'website_url' => 'nullable|string|max:255',
            'linkedin_url' => 'nullable|string|max:255',
            'instagram_url' => 'nullable|string|max:255',
            'featured_role' => 'nullable|string|max:80',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        unset($data['photo_file']);
        if (! \Illuminate\Support\Facades\Schema::hasColumn('event_speakers', 'country')) {
            unset($data['country']);
        } else {
            $data['country'] = trim((string) ($data['country'] ?? '')) ?: 'United Arab Emirates';
        }

        return $data;
    }

    private function storePhoto(Request $request, ?string $current): ?string
    {
        if ($request->hasFile('photo_file')) {
            $file = $request->file('photo_file');
            $name = 'event-speaker-' . time() . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $dir = public_path('images/events/speakers');
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            if (function_exists('public_upload_move')) {
                public_upload_move($file, $dir, $name);
            } else {
                $file->move($dir, $name);
            }

            return 'images/events/speakers/' . $name;
        }

        $path = trim((string) $request->input('photo', ''));

        return $path !== '' ? $path : ($current ?: null);
    }
}
