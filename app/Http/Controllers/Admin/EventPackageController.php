<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventPackage;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventPackageController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function index()
    {
        $templates = EventPackage::query()
            ->where('is_template', true)
            ->orderBy('kind')
            ->orderBy('sort_order')
            ->get();

        return view('admin.events.packages-library', compact('templates'));
    }

    public function storeTemplate(Request $request)
    {
        $data = $this->validated($request);
        $data['event_id'] = null;
        $data['is_template'] = true;
        EventPackage::query()->create($data);

        return back()->with('success', 'Package template saved.');
    }

    public function store(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        $data = $this->validated($request);
        $data['event_id'] = $event->id;
        $data['is_template'] = false;
        EventPackage::query()->create($data);

        return back()->with('success', 'Package added to event.');
    }

    public function update(Request $request, string $eventId, string $id)
    {
        $row = EventPackage::query()->where('event_id', $eventId)->findOrFail($id);
        $data = $this->validated($request);
        $row->fill($data);
        $row->is_active = $request->boolean('is_active', true);
        $row->save();

        return back()->with('success', 'Package updated.');
    }

    public function destroy(string $eventId, string $id)
    {
        EventPackage::query()->where('event_id', $eventId)->where('id', $id)->delete();

        return back()->with('success', 'Package removed.');
    }

    public function copyToEvent(Request $request, string $id)
    {
        $template = EventPackage::query()->findOrFail($id);
        $data = $request->validate([
            'event_id' => 'required|integer|exists:events,id',
        ]);
        $template->copyToEvent((int) $data['event_id']);

        return back()->with('success', 'Package copied to event.');
    }

    public function copyFromLibrary(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        $data = $request->validate([
            'template_id' => 'required|integer|exists:event_packages,id',
        ]);
        $template = EventPackage::query()->findOrFail($data['template_id']);
        $template->copyToEvent((int) $event->id);

        return back()->with('success', 'Template package assigned to this event.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'kind' => 'required|in:sponsor,exhibitor',
            'name' => 'required|string|max:180',
            'description' => 'nullable|string',
            'features' => 'nullable|string',
            'currency' => 'required|in:USD,AED,SAR',
            'amount' => 'nullable|numeric|min:0',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['slug'] = Str::slug($data['name']) ?: null;
        $data['amount'] = (float) ($data['amount'] ?? 0);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
