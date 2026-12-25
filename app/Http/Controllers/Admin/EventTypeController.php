<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventType;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class EventTypeController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function index()
    {
        $rows = EventType::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.events.types', compact('rows'));
    }

    public function create()
    {
        return view('admin.events.type-form', [
            'row' => new EventType(['is_active' => true, 'sort_order' => 0, 'location_mode' => 'venue']),
        ]);
    }

    public function edit(string $id)
    {
        $row = EventType::query()->findOrFail($id);

        return view('admin.events.type-form', compact('row'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        EventType::query()->create([
            'name' => $data['name'],
            'slug' => EventType::makeSlug($data['name']),
            'location_mode' => $data['location_mode'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.events.types.index')->with('success', 'Event type added.');
    }

    public function update(Request $request, string $id)
    {
        $row = EventType::query()->findOrFail($id);
        $data = $this->validated($request);
        $row->name = $data['name'];
        $row->location_mode = $data['location_mode'];
        $row->sort_order = (int) ($data['sort_order'] ?? 0);
        $row->is_active = $request->boolean('is_active');
        if (! filled($row->slug)) {
            $row->slug = EventType::makeSlug($data['name'], (int) $row->id);
        }
        $row->save();

        return redirect()->route('admin.events.types.index')->with('success', 'Event type updated.');
    }

    public function destroy(string $id)
    {
        $row = EventType::query()->findOrFail($id);
        if (in_array($row->slug, ['physical_conference', 'online_conference'], true)) {
            return redirect()->route('admin.events.types.index')->with('error', 'The original Physical and Online types stay available. You can hide them instead.');
        }

        $inUse = Event::query()->where('event_type', $row->slug)->exists();
        if ($inUse) {
            return redirect()->route('admin.events.types.index')->with('error', 'This type is used by an event. Hide it or move those events to another type first.');
        }

        $row->delete();

        return redirect()->route('admin.events.types.index')->with('success', 'Event type removed.');
    }

    /**
     * @return array{name: string, location_mode: string, sort_order: int|null}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:180',
            'location_mode' => 'required|in:venue,online',
            'sort_order' => 'nullable|integer|min:0',
        ]);
    }
}
