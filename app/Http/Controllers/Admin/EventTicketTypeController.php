<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventMembershipType;
use App\Models\EventTicketType;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class EventTicketTypeController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventTicketType::ensureTable();
    }

    public function index()
    {
        $rows = EventTicketType::query()->orderBy('name')->get();

        return view('admin.events.ticket-types', compact('rows'));
    }

    public function create()
    {
        return view('admin.events.ticket-type-form', [
            'row' => new EventTicketType(),
        ]);
    }

    public function edit(string $id)
    {
        $row = EventTicketType::query()->findOrFail($id);

        return view('admin.events.ticket-type-form', compact('row'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $row = EventTicketType::query()->create([
            'name' => $data['name'],
            'slug' => EventTicketType::makeSlug($data['name']),
            'badge_image' => $this->resolveBadge($request, null),
        ]);

        return redirect()->route('admin.events.ticket-types.index')->with('success', 'Ticket type added.');
    }

    public function update(Request $request, string $id)
    {
        $row = EventTicketType::query()->findOrFail($id);
        $data = $this->validated($request);
        $row->name = $data['name'];
        $row->badge_image = $this->resolveBadge($request, $row->badge_image);
        if ($row->isDirty('name') || ! filled($row->slug)) {
            $row->slug = EventTicketType::makeSlug($data['name'], (int) $row->id);
        }
        $row->save();

        return redirect()->route('admin.events.ticket-types.index')->with('success', 'Ticket type updated.');
    }

    public function destroy(string $id)
    {
        $row = EventTicketType::query()->findOrFail($id);
        if (Schema::hasTable('event_membership_types') && Schema::hasColumn('event_membership_types', 'ticket_type_id')) {
            EventMembershipType::query()->where('ticket_type_id', $row->id)->update(['ticket_type_id' => null]);
        }
        $row->delete();

        return redirect()->route('admin.events.ticket-types.index')->with('success', 'Ticket type removed.');
    }

    private function validated(Request $request): array
    {
        $badgeRule = function_exists('lms_image_upload_rule')
            ? lms_image_upload_rule()
            : 'nullable|file|mimes:jpg,jpeg,png,gif,webp,svg|max:200';

        return $request->validate([
            'name' => 'required|string|max:180',
            'badge_image' => $badgeRule,
        ]);
    }

    private function resolveBadge(Request $request, ?string $current): ?string
    {
        if ($request->boolean('remove_badge_image') && ! $request->hasFile('badge_image')) {
            return null;
        }

        if ($request->hasFile('badge_image')) {
            $file = $request->file('badge_image');
            $name = 'ticket-badge-' . time() . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $dir = public_path('images/events/tickets');
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            if (function_exists('public_upload_move')) {
                public_upload_move($file, $dir, $name);
            } else {
                $file->move($dir, $name);
            }

            return 'images/events/tickets/' . $name;
        }

        return $current ?: null;
    }
}
