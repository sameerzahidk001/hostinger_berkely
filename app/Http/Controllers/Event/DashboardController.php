<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventApplication;
use App\Models\EventSpeaker;
use App\Services\EventRoleService;
use App\Services\EventSetupService;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventRoleService::ensureRoles();
    }

    public function index()
    {
        $user = Auth::user();
        $roleNames = $user->roles()->pluck('name')->map(fn ($n) => normalize_role_key($n))->filter(fn ($n) => is_event_role_name($n))->values()->all();
        $roleLabels = collect($roleNames)->map(fn ($r) => EventRoleService::label($r))->all();

        $upcoming = Event::query()
            ->where('status', 'published')
            ->where(function ($q) {
                $now = now();
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '>=', $now)
                    ->orWhere(function ($q2) use ($now) {
                        $q2->whereNotNull('ends_at')->where('ends_at', '>=', $now);
                    });
            })
            ->orderBy('starts_at')
            ->limit(6)
            ->get();

        $mySpeakerSlots = EventSpeaker::query()
            ->with('event')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $myApplications = EventApplication::query()
            ->with('event')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('events.portal.dashboard', [
            'user' => $user,
            'roleNames' => $roleNames,
            'roleLabels' => $roleLabels,
            'upcoming' => $upcoming,
            'mySpeakerSlots' => $mySpeakerSlots,
            'myApplications' => $myApplications,
            'publicProfileUrl' => route('events.speakers.show', $user->id),
        ]);
    }
}
