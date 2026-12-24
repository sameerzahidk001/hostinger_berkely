<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventApplication;
use App\Services\EventRegistrationMailer;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EventRegistrationsController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'events' ? 'events' : 'registrations';
        $eventId = $request->query('event_id');
        $type = $request->query('type');
        $payment = $request->query('payment');
        $search = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', 'registered');
        $dir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $events = Event::query()->orderByDesc('starts_at')->get(['id', 'title', 'starts_at', 'status']);

        $statsQuery = EventApplication::query();
        if ($eventId) {
            $statsQuery->where('event_id', $eventId);
        }

        $byType = (clone $statsQuery)
            ->selectRaw('apply_as, count(*) as total')
            ->groupBy('apply_as')
            ->pluck('total', 'apply_as');

        $byPayment = (clone $statsQuery)
            ->selectRaw('payment_status, count(*) as total')
            ->groupBy('payment_status')
            ->pluck('total', 'payment_status');

        $perEvent = Event::query()
            ->withCount([
                'applications as attend_count' => fn ($q) => $q->where('apply_as', 'attend'),
                'applications as speak_count' => fn ($q) => $q->where('apply_as', 'speak'),
                'applications as sponsor_count' => fn ($q) => $q->where('apply_as', 'sponsor'),
                'applications as exhibit_count' => fn ($q) => $q->where('apply_as', 'exhibit'),
                'applications as award_count' => fn ($q) => $q->where('apply_as', 'award'),
                'applications as paid_count' => fn ($q) => $q->where('payment_status', 'paid'),
                'applications as unpaid_count' => fn ($q) => $q->where('payment_status', 'unpaid'),
                'applications as free_count' => fn ($q) => $q->where('payment_status', 'free'),
            ])
            ->orderByDesc('starts_at')
            ->get();

        $list = $this->filteredListQuery($eventId, $type, $payment, $search, $sort, $dir)
            ->paginate(40)
            ->withQueryString();
        $list->getCollection()->each(function ($row) {
            if ($row->canIssueTicket() && ! $row->eventTicketApplication()) {
                $row->ensureTicket();
            }
        });

        return view('admin.events.registrations', compact(
            'tab', 'events', 'eventId', 'type', 'payment', 'search', 'sort', 'dir', 'byType', 'byPayment', 'perEvent', 'list'
        ));
    }

    public function export(Request $request)
    {
        $rows = $this->filteredListQuery(
            $request->query('event_id'),
            $request->query('type'),
            $request->query('payment'),
            trim((string) $request->query('q', '')),
            (string) $request->query('sort', 'registered'),
            strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc'
        )->get();

        $filename = 'event-registrations-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Registration date time', 'Event', 'Member Name', 'Email', 'Phone', 'Member type', 'Ticket type', 'Registration type', 'Fee', 'Package', 'Payment', 'Status', 'Ticket']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->id,
                    $row->registeredAtLabel(),
                    optional($row->event)->title,
                    optional($row->user)->name,
                    optional($row->user)->email,
                    optional($row->user)->mobile_number,
                    $row->memberTypeLabel(),
                    $row->ticketTypeLabel(),
                    EventApplication::typeLabel((string) $row->apply_as),
                    $row->feeLabel(),
                    optional($row->package)->name,
                    ucfirst((string) ($row->payment_status ?: 'pending')),
                    ucfirst((string) $row->status),
                    optional($row->eventTicketApplication())->ticket_code ?: '',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function filteredListQuery($eventId, $type, $payment, string $search, string $sort, string $dir)
    {
        $allowedSort = ['id', 'event', 'member', 'phone', 'type', 'fee', 'payment', 'status', 'registered'];
        if (! in_array($sort, $allowedSort, true)) {
            $sort = 'registered';
        }

        $query = EventApplication::query()
            ->with(['event', 'user.roles', 'package'])
            ->select('event_applications.*')
            ->when($eventId, fn ($q) => $q->where('event_applications.event_id', $eventId))
            ->when($type && in_array($type, EventApplication::TYPES, true), fn ($q) => $q->where('event_applications.apply_as', $type))
            ->when($payment && in_array($payment, EventApplication::PAYMENT_STATUSES, true), fn ($q) => $q->where('event_applications.payment_status', $payment));

        if ($search !== '') {
            $ticketTypeSlugs = $this->membershipSlugsForTicketTypeSearch($search);
            $query->where(function ($q) use ($search, $ticketTypeSlugs) {
                $q->where('event_applications.id', $search)
                    ->when(\Illuminate\Support\Facades\Schema::hasColumn('event_applications', 'ticket_code'), function ($inner) use ($search) {
                        $inner->orWhere('event_applications.ticket_code', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('event', fn ($event) => $event->where('title', 'like', '%' . $search . '%'))
                    ->orWhereHas('user', function ($user) use ($search) {
                        $user->where('name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%')
                            ->orWhere('mobile_number', 'like', '%' . $search . '%');
                    });
                if ($ticketTypeSlugs !== []) {
                    $q->orWhereHas('user', function ($user) use ($ticketTypeSlugs) {
                        $user->where(function ($inner) use ($ticketTypeSlugs) {
                            foreach ($ticketTypeSlugs as $slug) {
                                $inner->orWhere('event_profile', 'like', '%"membership_type":"' . $slug . '"%')
                                    ->orWhere('event_profile', 'like', '%"membership_type": "' . $slug . '"%');
                            }
                            if (in_array('standard-member', $ticketTypeSlugs, true)) {
                                $inner->orWhereNull('event_profile')
                                    ->orWhere('event_profile', '')
                                    ->orWhere('event_profile', 'like', '%"membership_type":""%')
                                    ->orWhere('event_profile', 'not like', '%membership_type%');
                            }
                        });
                    });
                }
            });
        }

        if (in_array($sort, ['event', 'member', 'phone'], true)) {
            $query->leftJoin('events', 'events.id', '=', 'event_applications.event_id')
                ->leftJoin('users', 'users.id', '=', 'event_applications.user_id');
        }

        return match ($sort) {
            'event' => $query->orderBy('events.title', $dir),
            'member' => $query->orderBy('users.name', $dir),
            'phone' => $query->orderBy('users.mobile_number', $dir),
            'type' => $query->orderBy('event_applications.apply_as', $dir),
            'fee' => $query->orderBy('event_applications.amount', $dir),
            'payment' => $query->orderBy('event_applications.payment_status', $dir),
            'status' => $query->orderBy('event_applications.status', $dir),
            'id' => $query->orderBy('event_applications.id', $dir),
            default => $query->orderBy('event_applications.created_at', $dir),
        };
    }

    public function markPayment(Request $request, string $id)
    {
        $row = EventApplication::query()->with(['event', 'user'])->findOrFail($id);
        $data = $request->validate([
            'payment_status' => 'required|in:free,unpaid,paid,pending',
        ]);
        $row->payment_status = $data['payment_status'];
        $row->save();
        if ($row->payment_status === 'paid') {
            $row->approveAndIssueIfPaid();
            EventRegistrationMailer::sendConfirmation($row, true);
        } else {
            $row->assignParticipationRoleIfEligible();
            if ($row->canIssueTicket()) {
                $row->ensureTicket();
                EventRegistrationMailer::sendConfirmation($row, true);
            }
        }

        return back()->with('success', 'Payment status updated.');
    }

    public function approve(string $id)
    {
        $row = EventApplication::query()->with(['event', 'user'])->findOrFail($id);
        if (in_array((string) $row->status, ['withdrawn', 'rejected'], true)) {
            return back()->with('fail', 'This registration cannot be approved.');
        }

        $row->status = 'approved';
        $row->reviewed_by = Auth::guard('admin')->id() ?: Auth::id();
        $row->reviewed_at = now();
        $row->save();
        $row->assignParticipationRoleIfEligible();

        if ($row->event) {
            app(EventApplicationController::class)->onApproved($row->event, $row);
        }

        $row->loadMissing(['user', 'event']);
        if ($row->canIssueTicket()) {
            $row->ensureTicket();
            EventRegistrationMailer::sendConfirmation($row, true);
        }

        return back()->with('success', 'Registration approved.');
    }

    public function issueTicket(string $id)
    {
        $row = EventApplication::query()->with(['event', 'user'])->findOrFail($id);
        if (! $row->canIssueTicket()) {
            return back()->with('fail', 'Ticket can only be issued for approved registrations.');
        }
        $row->ensureTicket(true);
        $ticketApp = $row->eventTicketApplication() ?: $row;
        EventRegistrationMailer::sendTicketOnly($ticketApp);

        return back()->with('success', 'Ticket issued and emailed.');
    }

    public function resendTicket(string $id)
    {
        $row = EventApplication::query()->with(['event', 'user'])->findOrFail($id);
        $ticketApp = $row->eventTicketApplication() ?: $row;
        if (! $ticketApp->hasTicket()) {
            if (! $row->canIssueTicket()) {
                return back()->with('fail', 'No ticket is available to resend for this registration.');
            }
            $row->ensureTicket();
            $ticketApp = $row->eventTicketApplication() ?: $row;
        }
        if (! $ticketApp->hasTicket()) {
            return back()->with('fail', 'No ticket is available to resend for this registration.');
        }
        EventRegistrationMailer::sendTicketOnly($ticketApp);

        return back()->with('success', 'Ticket email resent.');
    }

    public function downloadTicket(string $id)
    {
        $row = EventApplication::query()->with(['event', 'user'])->findOrFail($id);
        $ticketApp = $row->eventTicketApplication() ?: $row;
        $ticketApp->loadMissing(['event', 'user']);
        if (! $ticketApp->hasTicket()) {
            return back()->with('fail', 'No ticket is available to download for this registration.');
        }

        return app(\App\Http\Controllers\Event\TicketController::class)->downloadPdf($ticketApp);
    }

    /** @return list<string> */
    private function membershipSlugsForTicketTypeSearch(string $search): array
    {
        if (! class_exists(\App\Models\EventTicketType::class) || ! \App\Models\EventTicketType::ensureTable()) {
            return [];
        }
        if (! \Illuminate\Support\Facades\Schema::hasColumn('event_membership_types', 'ticket_type_id')) {
            return [];
        }

        $ticketTypeIds = \App\Models\EventTicketType::query()
            ->where('name', 'like', '%' . $search . '%')
            ->pluck('id');
        if ($ticketTypeIds->isEmpty()) {
            return [];
        }

        return \App\Models\EventMembershipType::query()
            ->whereIn('ticket_type_id', $ticketTypeIds)
            ->pluck('slug')
            ->filter()
            ->values()
            ->all();
    }
}
