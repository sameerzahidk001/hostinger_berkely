<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\EventSetupService;
use App\Services\PathSectionSetupService;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        try {
            app(PathSectionSetupService::class)->ensureDefaults();
        } catch (\Throwable $e) {
            // ignore
        }
    }

    public function index(Request $request)
    {
        $status = trim((string) $request->query('status', ''));
        $query = Event::query()->orderByDesc('starts_at')->orderByDesc('id');
        if (in_array($status, ['draft', 'published', 'archived'], true)) {
            $query->where('status', $status);
        }
        $rows = $query->paginate(30)->withQueryString();

        return view('admin.events.index', compact('rows', 'status'));
    }

    public function create()
    {
        return view('admin.events.form', [
            'row' => new Event([
                'status' => 'draft',
                'event_type' => 'physical_conference',
                'location_type' => 'venue',
                'timezone' => config('app.timezone'),
                'show_speakers' => true,
                'show_agenda' => true,
                'allow_apply_attend' => true,
                'allow_apply_speak' => true,
                'allow_apply_sponsor' => true,
                'allow_apply_exhibit' => true,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        Event::ensureFeatureColumns();
        $data = $this->validated($request);
        $data['slug'] = Event::uniqueSlug($data['title']);
        $row = Event::query()->create($data);

        return redirect()
            ->route('admin.events.edit', $row->id)
            ->with('success', 'Event created. Add speakers and agenda below.');
    }

    public function edit(string $id)
    {
        $row = Event::query()->with([
            'speakers',
            'agendaSessions',
            'applications' => fn ($q) => $q->with('user')->orderByDesc('id'),
        ])->findOrFail($id);

        return view('admin.events.form', compact('row'));
    }

    public function update(Request $request, string $id)
    {
        Event::ensureFeatureColumns();
        $row = Event::query()->findOrFail($id);
        $data = $this->validated($request);
        $data['slug'] = Event::uniqueSlug($data['title'], (int) $row->id);
        $row->fill($data)->save();

        return back()->with('success', 'Event saved.');
    }

    public function destroy(string $id)
    {
        $row = Event::query()->findOrFail($id);
        $row->speakers()->delete();
        $row->agendaSessions()->delete();
        $row->applications()->delete();
        $row->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:220',
            'subtitle' => 'nullable|string|max:255',
            'summary' => 'nullable|string',
            'body' => 'nullable|string',
            'status' => 'required|in:draft,published,archived',
            'event_type' => 'required|in:physical_conference,online_conference',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date',
            'timezone' => 'nullable|string|max:64',
            'venue' => 'nullable|string|max:255',
            'banner_image' => 'nullable|string|max:255',
            'registration_open_at' => 'nullable|date',
            'registration_close_at' => 'nullable|date',
            'capacity' => 'nullable|integer|min:1',
        ]);

        $data['location_type'] = $data['event_type'] === 'online_conference' ? 'online' : 'venue';
        $data['show_speakers'] = $request->boolean('show_speakers');
        $data['show_agenda'] = $request->boolean('show_agenda');
        $data['show_gallery'] = $request->boolean('show_gallery');
        $data['allow_apply_attend'] = $request->boolean('allow_apply_attend');
        $data['allow_apply_speak'] = $request->boolean('allow_apply_speak');
        $data['allow_apply_sponsor'] = $request->boolean('allow_apply_sponsor');
        $data['allow_apply_exhibit'] = $request->boolean('allow_apply_exhibit');

        return $data;
    }
}
