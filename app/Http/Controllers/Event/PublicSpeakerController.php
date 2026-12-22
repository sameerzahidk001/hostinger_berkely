<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventSpeaker;
use App\Models\User;
use App\Services\EventRoleService;
use App\Services\EventSetupService;

class PublicSpeakerController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventRoleService::ensureRoles();
    }

    public function show(string $id)
    {
        $user = User::query()
            ->with(['countryarray', 'roles'])
            ->where('id', $id)
            ->firstOrFail();

        User::ensureEventProfileColumn();
        User::ensureInstructorExtraColumns();

        $isOwner = auth()->check() && (int) auth()->id() === (int) $user->id;
        $isStaff = $this->viewerIsStaff();
        $hasEventRole = $user->roles->contains(function ($role) {
            return EventRoleService::isEventRoleName($role->name ?? null);
        });

        if (! $hasEventRole && ! $isStaff) {
            abort(404);
        }

        if ((int) ($user->approved ?? 0) !== 1 && ! $isOwner && ! $isStaff) {
            abort(404);
        }

        if (! $user->eventPublicProfileIsVisible() && ! $isOwner && ! $isStaff) {
            abort(404);
        }

        $speakingAt = EventSpeaker::query()
            ->with('event')
            ->where('user_id', $user->id)
            ->where('is_public', true)
            ->whereHas('event', fn ($q) => $q->where('status', 'published'))
            ->orderByDesc('id')
            ->get();

        $roleLabels = $user->roles()
            ->pluck('name')
            ->map(fn ($n) => normalize_role_key($n))
            ->filter(fn ($n) => is_event_role_name($n))
            ->map(fn ($n) => EventRoleService::label($n))
            ->values()
            ->all();

        return view('events.public.speaker-profile', [
            'speaker' => $user,
            'roleLabels' => $roleLabels,
            'speakingAt' => $speakingAt,
            'profilePending' => ! $user->eventPublicProfileIsVisible(),
            'upcomingEvents' => Event::query()
                ->where('status', 'published')
                ->where(function ($q) {
                    $now = now();
                    $q->whereNull('starts_at')->orWhere('starts_at', '>=', $now)
                        ->orWhere(function ($q2) use ($now) {
                            $q2->whereNotNull('ends_at')->where('ends_at', '>=', $now);
                        });
                })
                ->orderBy('starts_at')
                ->limit(4)
                ->get(),
        ]);
    }

    private function viewerIsStaff(): bool
    {
        if (auth('admin')->check()) {
            return true;
        }

        $viewer = auth()->user();
        if (! $viewer) {
            return false;
        }

        return $viewer->roles()->get()->contains(function ($role) {
            $name = (string) ($role->name ?? '');

            return (function_exists('is_content_writer_role') && is_content_writer_role($name))
                || (function_exists('is_content_writer_role_key') && is_content_writer_role_key($name));
        });
    }
}
