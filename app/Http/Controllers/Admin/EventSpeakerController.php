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

    public function index(Request $request)
    {
        EventSpeaker::ensureTable();
        EventSpeaker::ensureNullableEventId();

        $search = trim((string) $request->query('q', ''));
        $speakers = EventSpeaker::query()
            ->with('event')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%' . $search . '%')
                        ->orWhere('job_title', 'like', '%' . $search . '%')
                        ->orWhere('organisation', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.events.speakers', compact('speakers', 'search'));
    }

    public function createLibrary()
    {
        return view('admin.events.speaker-form', ['speaker' => new EventSpeaker()]);
    }

    public function editLibrary(string $id)
    {
        $speaker = EventSpeaker::query()->with('event')->findOrFail($id);

        return view('admin.events.speaker-form', compact('speaker'));
    }

    public function storeLibrary(Request $request)
    {
        EventSpeaker::ensureTable();
        EventSpeaker::ensureNullableEventId();
        $data = $this->validated($request);
        $data['photo'] = $this->storePhoto($request, $data['photo'] ?? null);
        $data['event_id'] = null;
        $data['user_id'] = ! empty($data['user_id']) ? (int) $data['user_id'] : null;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_public'] = $request->boolean('is_public', true);
        $data['is_featured'] = $request->boolean('is_featured');
        EventSpeaker::query()->create($data);

        return redirect()->route('admin.events.speaker-library.index')->with('success', 'Speaker added to the list.');
    }

    public function updateLibrary(Request $request, string $id)
    {
        $row = EventSpeaker::query()->findOrFail($id);
        $data = $this->validated($request);
        $data['photo'] = $this->storePhoto($request, $data['photo'] ?? $row->photo);
        EventSpeaker::ensureExtraColumns();
        $data['user_id'] = ! empty($data['user_id']) ? (int) $data['user_id'] : null;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $row->fill($data);
        $row->is_public = $request->boolean('is_public');
        $row->is_featured = $request->boolean('is_featured');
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
        $data['photo'] = $this->storePhoto($request, $data['photo'] ?? $row->photo);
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
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'user_id' => 'nullable|integer|exists:users,id',
            'job_title' => 'nullable|string|max:180',
            'organisation' => 'nullable|string|max:180',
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
