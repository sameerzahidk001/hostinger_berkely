<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventApplication;
use App\Models\EventSpeaker;
use App\Models\Role;
use App\Services\EventRegistrationMailer;
use App\Services\EventRoleService;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class EventApplicationController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function update(Request $request, string $eventId, string $id)
    {
        $event = Event::query()->findOrFail($eventId);
        $row = EventApplication::query()->where('event_id', $event->id)->findOrFail($id);

        $data = $request->validate([
            'status' => 'required|in:pending,approved,rejected,withdrawn',
            'payment_status' => 'nullable|in:free,unpaid,paid,pending',
            'admin_note' => 'nullable|string|max:5000',
        ]);

        $row->status = $data['status'];
        if (! empty($data['payment_status'])) {
            $row->payment_status = $data['payment_status'];
        }
        $row->admin_note = $data['admin_note'] ?? $row->admin_note;
        $row->reviewed_by = Auth::guard('admin')->id() ?: Auth::id();
        $row->reviewed_at = now();
        $row->save();

        if ($row->status === 'approved') {
            $this->onApproved($event, $row);
        }

        $row->loadMissing(['user', 'event']);
        if ($row->canIssueTicket()) {
            $row->ensureTicket();
            EventRegistrationMailer::sendConfirmation($row, true);
        }

        return back()->with('success', 'Application updated (' . $row->status . ').');
    }

    private function onApproved(Event $event, EventApplication $row): void
    {
        EventRoleService::ensureRoles();
        $roleName = EventApplication::roleForType($row->apply_as);
        $user = $row->user;
        if ($user && $roleName && Schema::hasTable('roles')) {
            $role = Role::query()->where('name', $roleName)->first();
            if ($role && ! $user->roles()->where('roles.id', $role->id)->exists()) {
                $user->roles()->attach($role->id);
            }
        }

        if ($row->apply_as === 'speak' && $user) {
            EventSpeaker::ensureTable();
            $exists = EventSpeaker::query()
                ->where('event_id', $event->id)
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                        ->orWhere('name', $user->name);
                })
                ->exists();
            if (! $exists) {
                EventSpeaker::query()->create([
                    'event_id' => $event->id,
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'job_title' => $row->job_title ?: (string) $user->eventProfile('job_title', ''),
                    'organisation' => $row->organisation ?: (string) $user->eventProfile('organisation', ''),
                    'bio' => strip_tags((string) ($user->short_description ?? '')),
                    'photo' => $user->image,
                    'linkedin_url' => $user->linkedin,
                    'website_url' => (string) $user->eventProfile('website_url', ''),
                    'sort_order' => (int) EventSpeaker::query()->where('event_id', $event->id)->max('sort_order') + 1,
                    'is_public' => true,
                ]);
            }
        }
    }
}
