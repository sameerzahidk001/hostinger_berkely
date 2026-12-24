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
        $myApplications->each->issueApprovedTicket();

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
            'publicProfileUrl' => route('events.members.show', $user->id),
            'stats' => $stats,
        ]);
    }

    public function myEvents()
    {
        $user = Auth::user();
        $search = trim((string) request()->query('q', ''));
        $year = trim((string) request()->query('year', ''));
        $payment = strtolower(trim((string) request()->query('payment', '')));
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
        $registrations->each->issueApprovedTicket();

        $years = $registrations
            ->map(function ($app) {
                $start = optional($app->event)->starts_at;

                return $start ? $start->timezone(optional($app->event)->timezone ?: config('app.timezone'))->format('Y') : null;
            })
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $filtered = $registrations->filter(function ($app) use ($search, $year, $payment) {
            $event = $app->event;
            if ($search !== '') {
                $start = optional($event)->starts_at;
                $eventYear = $start ? $start->timezone(optional($event)->timezone ?: config('app.timezone'))->format('Y') : '';
                $haystack = strtolower(trim((string) optional($event)->title . ' ' . (string) optional($event)->subtitle . ' ' . $eventYear));
                if (! str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }
            if ($year !== '' && preg_match('/^\d{4}$/', $year)) {
                $start = optional($event)->starts_at;
                $eventYear = $start ? $start->timezone(optional($event)->timezone ?: config('app.timezone'))->format('Y') : '';
                if ($eventYear !== $year) {
                    return false;
                }
            }
            if (in_array($payment, ['paid', 'unpaid', 'free', 'pending'], true)) {
                $status = strtolower((string) ($app->payment_status ?: 'pending'));
                if ($payment === 'unpaid') {
                    if (! in_array($status, ['unpaid', 'pending'], true)) {
                        return false;
                    }
                } elseif ($status !== $payment) {
                    return false;
                }
            }

            return true;
        })->values();

        return view('events.portal.my-events', [
            'user' => $user,
            'registrations' => $filtered,
            'search' => $search,
            'year' => $year,
            'payment' => $payment,
            'years' => $years,
            'hasRegistrations' => $registrations->isNotEmpty(),
        ]);
    }
}
