<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventApplication;
use App\Models\Role;
use App\Services\EventRoleService;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class ApplicationController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function create(string $slug, string $type)
    {
        $event = $this->publishedEvent($slug);
        $type = $this->validType($type, $event);

        if (! Auth::check()) {
            remember_path_auth_prefix('events');

            return redirect()->guest(path_login_url('events'))
                ->with('status', 'Sign in or register to apply for this event.');
        }

        if (! is_event_user(Auth::user())) {
            return redirect()->to(path_register_url('events'))
                ->with('status', 'Create an Events account to apply.');
        }

        $existing = EventApplication::query()
            ->where('event_id', $event->id)
            ->where('user_id', Auth::id())
            ->where('apply_as', $type)
            ->first();

        return view('events.public.apply', [
            'event' => $event,
            'type' => $type,
            'typeLabel' => EventApplication::typeLabel($type),
            'existing' => $existing,
            'applicationsOpen' => $event->applicationsOpen(),
        ]);
    }

    public function store(Request $request, string $slug, string $type)
    {
        $event = $this->publishedEvent($slug);
        $type = $this->validType($type, $event);

        if (! Auth::check() || ! is_event_user(Auth::user())) {
            return redirect()->guest(path_login_url('events'));
        }

        if (! $event->applicationsOpen() || ! $event->allowsApply($type)) {
            return back()->withErrors(['apply' => 'Applications are not open for this option.']);
        }

        $data = $request->validate([
            'message' => 'nullable|string|max:5000',
            'organisation' => 'nullable|string|max:180',
            'job_title' => 'nullable|string|max:180',
        ]);

        $existing = EventApplication::query()
            ->where('event_id', $event->id)
            ->where('user_id', Auth::id())
            ->where('apply_as', $type)
            ->first();

        if ($existing && in_array($existing->status, ['pending', 'approved'], true)) {
            return redirect()
                ->route('events.apply', [$event->slug, $type])
                ->with('status', 'You already have a ' . $existing->status . ' application for this option.');
        }

        if ($existing) {
            $existing->fill([
                'status' => 'pending',
                'message' => $data['message'] ?? null,
                'organisation' => $data['organisation'] ?? null,
                'job_title' => $data['job_title'] ?? null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'admin_note' => null,
            ])->save();
        } else {
            EventApplication::query()->create([
                'event_id' => $event->id,
                'user_id' => Auth::id(),
                'apply_as' => $type,
                'status' => 'pending',
                'message' => $data['message'] ?? null,
                'organisation' => $data['organisation'] ?? null,
                'job_title' => $data['job_title'] ?? null,
            ]);
        }

        // Ensure the matching Events role exists on the user account.
        $this->ensureApplicantRole(Auth::user(), $type);

        return redirect()
            ->route('events.dashboard')
            ->with('success', 'Application submitted to ' . EventApplication::typeLabel($type) . ' at “' . $event->title . '”.');
    }

    public function withdraw(string $id)
    {
        $row = EventApplication::query()
            ->where('user_id', Auth::id())
            ->where('status', 'pending')
            ->findOrFail($id);
        $row->status = 'withdrawn';
        $row->save();

        return back()->with('success', 'Application withdrawn.');
    }

    private function publishedEvent(string $slug): Event
    {
        return Event::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();
    }

    private function validType(string $type, Event $event): string
    {
        $type = strtolower(trim($type));
        if (! in_array($type, EventApplication::TYPES, true) || ! $event->allowsApply($type)) {
            abort(404);
        }

        return $type;
    }

    private function ensureApplicantRole($user, string $type): void
    {
        EventRoleService::ensureRoles();
        $roleName = EventApplication::roleForType($type);
        if (! $roleName || ! Schema::hasTable('roles')) {
            return;
        }
        $role = Role::query()->where('name', $roleName)->first();
        if (! $role) {
            return;
        }
        if (! $user->roles()->where('roles.id', $role->id)->exists()) {
            $user->roles()->attach($role->id);
        }
    }
}
