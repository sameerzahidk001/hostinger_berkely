<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventPartner;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class EventPartnerController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventPartner::ensureTable();
    }

    public function store(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        $data = $this->validated($request);
        $data['event_id'] = $event->id;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['logo'] = $this->storeLogo($request, null);
        EventPartner::query()->create($data);

        return back()->with('success', 'Company credit added.');
    }

    public function update(Request $request, string $eventId, string $id)
    {
        $row = EventPartner::query()->where('event_id', $eventId)->findOrFail($id);
        $data = $this->validated($request);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['logo'] = $this->storeLogo($request, $row->logo);
        if ($request->boolean('remove_logo') && ! $request->hasFile('logo_file')) {
            $data['logo'] = null;
        }
        $row->fill($data)->save();

        return back()->with('success', 'Company credit updated.');
    }

    public function destroy(string $eventId, string $id)
    {
        EventPartner::query()->where('event_id', $eventId)->where('id', $id)->delete();

        return back()->with('success', 'Company credit removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'display_area' => 'required|in:overview,sponsor,exhibitor,event_by',
            'section_label' => 'nullable|string|max:120',
            'company_name' => 'nullable|string|max:180',
            'website_url' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:2000',
            'logo_file' => function_exists('lms_image_upload_rule') ? lms_image_upload_rule('nullable', false) : 'nullable|image|max:5120',
            'logo' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'remove_logo' => 'nullable|boolean',
        ]);
        unset($data['logo_file'], $data['remove_logo']);

        $area = $data['display_area'];
        $label = trim((string) ($data['section_label'] ?? ''));
        if ($label === '') {
            $label = match ($area) {
                'sponsor' => 'Sponsors',
                'exhibitor' => 'Exhibitors',
                'event_by' => 'Event by',
                default => 'Partners',
            };
        }
        $data['section_label'] = $label;
        $data['company_name'] = trim((string) ($data['company_name'] ?? ''));
        $data['bio'] = trim((string) ($data['bio'] ?? '')) ?: null;

        return $data;
    }

    private function storeLogo(Request $request, ?string $current): ?string
    {
        if ($request->hasFile('logo_file')) {
            $file = $request->file('logo_file');
            $name = 'event-partner-' . time() . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $dir = public_path('images/events/partners');
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            if (function_exists('public_upload_move')) {
                public_upload_move($file, $dir, $name);
            } else {
                $file->move($dir, $name);
            }

            return 'images/events/partners/' . $name;
        }

        $path = trim((string) $request->input('logo', ''));

        return $path !== '' ? $path : ($current ?: null);
    }
}
