<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventCompany;
use App\Models\EventPartner;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class EventPartnerController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventPartner::ensureTable();
        EventCompany::ensureTable();
    }

    public function store(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        $data = $this->validated($request);
        $company = EventCompany::query()->findOrFail($data['company_id']);
        $payload = $this->assignmentPayload($data, $company);
        $payload['event_id'] = $event->id;
        EventPartner::query()->create($payload);

        return back()->with('success', 'Company added to this event.');
    }

    public function update(Request $request, string $eventId, string $id)
    {
        $row = EventPartner::query()->where('event_id', $eventId)->findOrFail($id);
        $data = $this->validated($request);
        $company = EventCompany::query()->findOrFail($data['company_id']);
        $row->fill($this->assignmentPayload($data, $company))->save();

        return back()->with('success', 'Company credit updated.');
    }

    public function destroy(string $eventId, string $id)
    {
        EventPartner::query()->where('event_id', $eventId)->where('id', $id)->delete();

        return back()->with('success', 'Company removed from this event.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'company_id' => 'required|integer|exists:event_companies,id',
            'display_area' => 'required|in:overview,sponsor,exhibitor,event_by',
            'section_label' => 'nullable|string|max:120',
            'sort_order' => 'nullable|integer|min:0',
        ]);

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
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['company_id'] = (int) $data['company_id'];

        return $data;
    }

    private function assignmentPayload(array $data, EventCompany $company): array
    {
        $payload = [
            'display_area' => $data['display_area'],
            'section_label' => $data['section_label'],
            'sort_order' => $data['sort_order'],
            'company_name' => $company->company_name,
            'website_url' => $company->website_url,
            'logo' => $company->logo,
            'bio' => $company->bio,
        ];
        if (Schema::hasColumn('event_partners', 'company_id')) {
            $payload['company_id'] = $company->id;
        }

        return $payload;
    }
}
