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
            ->orderBy('id')
            ->get();

        return view('admin.events.packages-library', compact('templates'));
    }

    public function storeTemplate(Request $request)
    {
        $data = $this->validated($request);
        $data['event_id'] = null;
        $data['is_template'] = true;
        EventPackage::query()->create($data);

        return back()->with('success', 'Package saved.');
    }

    public function editTemplate(string $id)
    {
        $template = EventPackage::query()->where('is_template', true)->findOrFail($id);

        return view('admin.events.package-form', compact('template'));
    }

    public function updateTemplate(Request $request, string $id)
    {
        $template = EventPackage::query()->where('is_template', true)->findOrFail($id);
        $data = $this->validated($request);
        if (! $request->filled('sort_order')) {
            $data['sort_order'] = (int) $template->sort_order;
        }
        $template->fill($data);
        $template->is_active = $request->boolean('is_active');
        $template->save();

        return redirect()
            ->route('admin.events.packages.index')
            ->with('success', 'Package updated.');
    }

    public function toggleTemplate(string $id)
    {
        $template = EventPackage::query()->where('is_template', true)->findOrFail($id);
        $template->is_active = ! $template->is_active;
        $template->save();

        return back()->with('success', $template->is_active ? 'Package enabled.' : 'Package disabled.');
    }

    public function store(Request $request, string $eventId)
    {
        return redirect()
            ->route('admin.events.edit', $eventId)
            ->with('success', 'Choose packages from the library on this event.');
    }

    public function update(Request $request, string $eventId, string $id)
    {
        return redirect()
            ->route('admin.events.edit', $eventId)
            ->with('success', 'Edit packages in the package library.');
    }

    public function destroy(string $eventId, string $id)
    {
        $row = EventPackage::query()->where('event_id', $eventId)->findOrFail($id);
        $row->is_active = false;
        $row->save();

        return back()->with('success', 'Package removed from this event.');
    }

    public function copyToEvent(Request $request, string $id)
    {
        $template = EventPackage::query()->where('is_template', true)->findOrFail($id);
        $data = $request->validate([
            'event_id' => 'required|integer|exists:events,id',
        ]);
        $template->copyToEvent((int) $data['event_id']);

        return back()->with('success', 'Package assigned to event.');
    }

    public function copyFromLibrary(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        $data = $request->validate([
            'template_id' => 'required|integer|exists:event_packages,id',
        ]);
        $template = EventPackage::query()->where('is_template', true)->findOrFail($data['template_id']);
        $template->copyToEvent((int) $event->id);

        return back()->with('success', 'Package assigned to this event.');
    }

    public function syncForEvent(Request $request, string $eventId)
    {
        $event = Event::query()->with('packages')->findOrFail($eventId);
        $templateIds = array_values(array_unique(array_map('intval', $request->input('template_ids', []))));
        $legacyIds = array_values(array_unique(array_map('intval', $request->input('legacy_package_ids', []))));

        $templates = EventPackage::query()
            ->where('is_template', true)
            ->whereIn('id', $templateIds ?: [0])
            ->get()
            ->keyBy('id');

        foreach ($templates as $template) {
            $template->copyToEvent((int) $event->id);
        }

        $event->load('packages');
        $keptCopy = [];
        foreach ($event->packages as $package) {
            if ($package->copied_from_id) {
                $templateId = (int) $package->copied_from_id;
                $keep = in_array($templateId, $templateIds, true) && empty($keptCopy[$templateId]);
                if ($keep) {
                    $keptCopy[$templateId] = true;
                }
                if ((bool) $package->is_active !== $keep) {
                    $package->is_active = $keep;
                    $package->save();
                }
                continue;
            }
            $keep = in_array((int) $package->id, $legacyIds, true);
            if ((bool) $package->is_active !== $keep) {
                $package->is_active = $keep;
                $package->save();
            }
        }

        return back()->with('success', 'Event packages saved.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'kind' => 'required|in:sponsor,exhibitor',
            'name' => 'required|string|max:180',
            'description' => 'nullable|string',
            'features' => 'nullable|string',
            'currency' => Event::currencyRule(true),
            'amount' => 'nullable|numeric|min:0',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['slug'] = Str::slug($data['name']) ?: null;
        $data['amount'] = (float) ($data['amount'] ?? 0);
        if (! array_key_exists('sort_order', $data) || $data['sort_order'] === null || $data['sort_order'] === '') {
            $data['sort_order'] = ((int) EventPackage::query()
                ->where('is_template', true)
                ->where('kind', $data['kind'])
                ->max('sort_order')) + 1;
        } else {
            $data['sort_order'] = (int) $data['sort_order'];
        }
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
