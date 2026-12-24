<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventMembershipType;
use App\Models\EventTicketType;
use App\Models\User;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class EventMembershipTypeController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventTicketType::ensureTable();
        EventMembershipType::ensureTable();
        if (EventMembershipType::query()->count() === 0) {
            EventMembershipType::seedDefaults();
        }
    }

    public function index(Request $request)
    {
        $rowsQuery = EventMembershipType::query()->orderBy('sort_order')->orderBy('name');
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_membership_types', 'ticket_type_id')) {
            $rowsQuery->with('ticketType');
        }
        $rows = $rowsQuery->get();
        $search = trim((string) $request->query('q', ''));
        $members = User::query()
            ->whereHas('roles', function ($q) {
                $q->whereIn('name', function_exists('event_role_names') ? event_role_names() : ['event_member']);
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhere('mobile_number', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('admin.events.membership-types', compact('rows', 'members', 'search'));
    }

    public function create()
    {
        return view('admin.events.membership-type-form', [
            'row' => new EventMembershipType(['is_active' => true, 'sort_order' => 0, 'is_paid' => false, 'is_default' => false]),
            'ticketTypes' => $this->ticketTypes(),
        ]);
    }

    public function edit(string $id)
    {
        $row = EventMembershipType::query()->findOrFail($id);

        return view('admin.events.membership-type-form', [
            'row' => $row,
            'ticketTypes' => $this->ticketTypes(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $row = EventMembershipType::query()->create([
            'name' => $data['name'],
            'slug' => EventMembershipType::makeSlug($data['name']),
            'is_paid' => $request->boolean('is_paid'),
            'is_default' => $request->boolean('is_default'),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_membership_types', 'features')) {
            $row->features = $data['features'] ?? null;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_membership_types', 'badge_image')) {
            $row->badge_image = $this->resolveMembershipImage($request, 'badge_image', 'remove_badge_image', 'membership-badge-', null);
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_membership_types', 'card_background')) {
            $row->card_background = $this->resolveMembershipImage($request, 'card_background', 'remove_card_background', 'membership-card-bg-', null);
        }
        $this->saveTicketType($row, $data);
        $this->savePrice($row, $data);
        $row->save();
        $this->syncDefault($row);

        return redirect()->route('admin.events.membership-types.index')->with('success', 'Membership type added.');
    }

    public function update(Request $request, string $id)
    {
        $row = EventMembershipType::query()->findOrFail($id);
        $data = $this->validated($request);
        $row->name = $data['name'];
        $row->is_paid = $request->boolean('is_paid');
        $row->is_default = $request->boolean('is_default');
        $row->is_active = $request->boolean('is_active');
        $row->sort_order = (int) ($data['sort_order'] ?? 0);
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_membership_types', 'features')) {
            $row->features = $data['features'] ?? null;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_membership_types', 'badge_image')) {
            $row->badge_image = $this->resolveMembershipImage($request, 'badge_image', 'remove_badge_image', 'membership-badge-', $row->badge_image);
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_membership_types', 'card_background')) {
            $row->card_background = $this->resolveMembershipImage($request, 'card_background', 'remove_card_background', 'membership-card-bg-', $row->card_background);
        }
        $this->saveTicketType($row, $data);
        $this->savePrice($row, $data);
        if ($row->isDirty('name') || ! filled($row->slug)) {
            $row->slug = EventMembershipType::makeSlug($data['name'], (int) $row->id);
        }
        $row->save();
        $this->syncDefault($row);

        return redirect()->route('admin.events.membership-types.index')->with('success', 'Membership type updated.');
    }

    public function destroy(string $id)
    {
        $row = EventMembershipType::query()->findOrFail($id);
        if ($row->is_default || $row->slug === 'standard-member') {
            return back()->with('fail', 'The default Standard Member type cannot be deleted.');
        }
        $row->delete();

        return redirect()->route('admin.events.membership-types.index')->with('success', 'Membership type removed.');
    }

    public function assign(Request $request, string $userId)
    {
        $user = User::query()->findOrFail($userId);
        $data = $request->validate([
            'membership_type' => 'required|string|max:200',
        ]);
        $type = EventMembershipType::query()->where('slug', $data['membership_type'])->where('is_active', true)->firstOrFail();
        if (class_exists(\App\Services\EventMembershipService::class)) {
            \App\Services\EventMembershipService::activate($user, $type);
        } else {
            $user->setEventMembershipType($type->slug);
            $user->save();
        }

        return back()->with('success', 'Membership type updated for ' . $user->name . '.');
    }

    private function validated(Request $request): array
    {
        $badgeRule = function_exists('lms_image_upload_rule')
            ? lms_image_upload_rule()
            : 'nullable|file|mimes:jpg,jpeg,png,gif,webp,svg|max:200';

        return $request->validate([
            'name' => 'required|string|max:180',
            'features' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
            'price' => 'nullable|numeric|min:0',
            'currency' => \App\Models\Event::currencyRule(),
            'badge_image' => $badgeRule,
            'card_background' => $badgeRule,
            'ticket_type_id' => 'nullable|integer',
        ]);
    }

    private function ticketTypes()
    {
        if (! class_exists(EventTicketType::class) || ! EventTicketType::ensureTable()) {
            return collect();
        }

        return EventTicketType::query()->orderBy('name')->get();
    }

    private function saveTicketType(EventMembershipType $row, array $data): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('event_membership_types', 'ticket_type_id')) {
            return;
        }
        $id = (int) ($data['ticket_type_id'] ?? 0);
        $row->ticket_type_id = $id > 0 && EventTicketType::query()->where('id', $id)->exists() ? $id : null;
    }

    private function savePrice(EventMembershipType $row, array $data): void
    {
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_membership_types', 'price')) {
            $row->price = $data['price'] ?? 0;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_membership_types', 'currency')) {
            $currency = strtoupper(trim((string) ($data['currency'] ?? 'AED')));
            $row->currency = in_array($currency, \App\Models\Event::CURRENCIES, true) ? $currency : 'AED';
        }
    }

    private function resolveMembershipImage(Request $request, string $fileKey, string $removeKey, string $prefix, ?string $current): ?string
    {
        if ($request->boolean($removeKey) && ! $request->hasFile($fileKey)) {
            return null;
        }

        if ($request->hasFile($fileKey)) {
            $file = $request->file($fileKey);
            $name = $prefix . time() . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
            $dir = public_path('images/events/membership');
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            if (function_exists('public_upload_move')) {
                public_upload_move($file, $dir, $name);
            } else {
                $file->move($dir, $name);
            }

            return 'images/events/membership/' . $name;
        }

        return $current ?: null;
    }

    private function syncDefault(EventMembershipType $row): void
    {
        if (! $row->is_default) {
            if (! EventMembershipType::query()->where('is_default', true)->exists()) {
                $fallback = EventMembershipType::query()->where('slug', 'standard-member')->first() ?: $row;
                $fallback->is_default = true;
                $fallback->save();
            }

            return;
        }

        EventMembershipType::query()->where('id', '!=', $row->id)->update(['is_default' => false]);
    }
}
