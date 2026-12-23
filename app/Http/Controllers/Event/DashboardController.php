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
        $roleLabels = EventRoleService::visibleLabelsForUser($user);
        $roleNames = $roleLabels;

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
            ->with(['event', 'package'])
            ->where('user_id', $user->id)
            ->get()
            ->sortByDesc(function ($app) {
                $eventTime = optional(optional($app->event)->starts_at)->timestamp ?? 0;
                $registered = optional($app->created_at)->timestamp ?? 0;

                return sprintf('%010d-%010d', $eventTime, $registered);
            })
            ->values();
        $myApplications->each->approveAndIssueIfPaid();

        $stats = [
            'attend' => 0,
            'speak' => 0,
            'sponsor' => 0,
            'exhibit' => 0,
            'award' => 0,
        ];
        EventApplication::query()
            ->where('user_id', $user->id)
            ->whereNotIn('status', ['withdrawn', 'rejected'])
            ->where(function ($query) {
                $query->whereNotIn('apply_as', ['sponsor', 'exhibit'])
                    ->orWhereIn('payment_status', ['paid', 'free']);
            })
            ->selectRaw('apply_as, COUNT(*) as total')
            ->groupBy('apply_as')
            ->get()
            ->each(function ($row) use (&$stats) {
                $key = (string) $row->apply_as;
                if (array_key_exists($key, $stats)) {
                    $stats[$key] = (int) $row->total;
                }
            });
        $speakerEvents = EventSpeaker::query()
            ->where('user_id', $user->id)
            ->whereNotNull('event_id')
            ->distinct()
            ->count('event_id');
        if ($speakerEvents > $stats['speak']) {
            $stats['speak'] = $speakerEvents;
        }

        return view('events.portal.dashboard', [
            'user' => $user,
            'roleNames' => $roleNames,
            'roleLabels' => $roleLabels,
            'upcoming' => $upcoming,
            'mySpeakerSlots' => $mySpeakerSlots,
            'myApplications' => $myApplications,
            'publicProfileUrl' => route('events.speakers.show', $user->id),
            'stats' => $stats,
        ]);
    }

    public function myEvents()
    {
        $user = Auth::user();
        $registrations = EventApplication::query()
            ->with(['event', 'package'])
            ->where('user_id', $user->id)
            ->get()
            ->sortByDesc(function ($app) {
                $eventTime = optional(optional($app->event)->starts_at)->timestamp ?? 0;
                $registered = optional($app->created_at)->timestamp ?? 0;

                return sprintf('%010d-%010d', $eventTime, $registered);
            })
            ->values();
        $registrations->each->approveAndIssueIfPaid();

        return view('events.portal.my-events', [
            'user' => $user,
            'registrations' => $registrations,
        ]);
    }
}
