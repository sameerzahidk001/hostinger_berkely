<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventApplication;
use App\Models\EventTicketType;
use App\Services\EventRegistrationMailer;
use App\Services\EventSetupService;
use Illuminate\Support\Facades\Schema;
use Barryvdh\DomPDF\Facade\Pdf;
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
        $whenFilter = trim((string) $request->query('when', ''));
        $kindFilter = trim((string) $request->query('kind', ''));
        $statusFilter = trim((string) $request->query('status', ''));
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

        $eventCounts = [
            'applications as attend_count' => fn ($q) => $q->where('apply_as', 'attend'),
            'applications as speak_count' => fn ($q) => $q->where('apply_as', 'speak'),
            'applications as sponsor_count' => fn ($q) => $q->where('apply_as', 'sponsor'),
            'applications as exhibit_count' => fn ($q) => $q->where('apply_as', 'exhibit'),
            'applications as award_count' => fn ($q) => $q->where('apply_as', 'award'),
            'applications as paid_count' => fn ($q) => $q->where('payment_status', 'paid'),
            'applications as unpaid_count' => fn ($q) => $q->where('payment_status', 'unpaid'),
            'applications as free_count' => fn ($q) => $q->where('payment_status', 'free'),
        ];
        if (Schema::hasColumn('event_applications', 'ticket_code')) {
            $eventCounts['applications as ticket_issued_count'] = fn ($q) => $q->whereNotNull('ticket_code')->where('ticket_code', '!=', '');
        }
        $perEvent = Event::query()
            ->withCount($eventCounts)
            ->orderByDesc('starts_at')
            ->get()
            ->each(function (Event $event) {
                if (! isset($event->ticket_issued_count)) {
                    $event->ticket_issued_count = 0;
                }
            });
        if ($tab === 'events') {
            $perEvent = $perEvent->filter(function (Event $event) use ($search, $whenFilter, $kindFilter, $statusFilter) {
                if ($whenFilter === 'upcoming' && ! $event->isUpcoming()) {
                    return false;
                }
                if ($whenFilter === 'past' && $event->isUpcoming()) {
                    return false;
                }
                if ($kindFilter === 'physical' && ! $event->isPhysical()) {
                    return false;
                }
                if ($kindFilter === 'online' && $event->isPhysical()) {
                    return false;
                }
                if (in_array($statusFilter, ['published', 'draft', 'archived'], true) && (string) $event->status !== $statusFilter) {
                    return false;
                }
                if ($search === '') {
                    return true;
                }
                $haystack = strtolower(implode(' ', [
                    (string) $event->id,
                    (string) $event->title,
                    (string) $event->listingDateLabel(),
                    (string) $event->pastOrUpcomingLabel(),
                    (string) $event->eventTypeLabel(),
                    (string) $event->cityCountryLabel(),
                    (string) $event->adminStatusLabel(),
                    (string) $event->city,
                    (string) $event->country,
                    (string) $event->status,
                    (string) $event->attend_count,
                    (string) $event->speak_count,
                    (string) $event->sponsor_count,
                    (string) $event->exhibit_count,
                    (string) $event->award_count,
                    (string) $event->paid_count,
                    (string) $event->unpaid_count,
                    (string) $event->free_count,
                    (string) $event->ticket_issued_count,
                ]));

                return str_contains($haystack, strtolower($search));
            })->values();
        }

        $list = $this->filteredListQuery($eventId, $type, $payment, $search, $sort, $dir)
            ->paginate(40)
            ->withQueryString();
        $list->getCollection()->each(function ($row) {
            if ($row->canIssueTicket() && ! $row->eventTicketApplication()) {
                $row->ensureTicket();
            }
        });

        $ticketTypes = collect();
        if (EventTicketType::ensureTable()) {
            $ticketTypes = EventTicketType::query()->orderBy('name')->get();
        }

        return view('admin.events.registrations', compact(
            'tab', 'events', 'eventId', 'type', 'payment', 'search', 'whenFilter', 'kindFilter', 'statusFilter', 'sort', 'dir', 'byType', 'byPayment', 'perEvent', 'list', 'ticketTypes'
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

        $format = strtolower(trim((string) $request->query('format', 'excel')));
        $stamp = now()->format('Ymd-His');
        $exportRows = $rows->map(fn ($row) => $this->exportRow($row))->all();

        if ($format === 'pdf') {
            return Pdf::loadView('admin.events.registrations-export-pdf', [
                'rows' => $exportRows,
                'generatedAt' => now()->format('d M Y, H:i'),
            ])->setPaper('a4', 'landscape')->download('event-registrations-' . $stamp . '.pdf');
        }

        $html = view('admin.events.registrations-export-excel', [
            'rows' => $exportRows,
            'generatedAt' => now()->format('d M Y, H:i'),
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="event-registrations-' . $stamp . '.xls"',
        ]);
    }

    /** @return array<string, string> */
    private function exportRow(EventApplication $row): array
    {
        return [
            'id' => (string) $row->id,
            'registered' => $row->registeredAtLabel(),
            'event' => (string) (optional($row->event)->title ?: ''),
            'member' => (string) (optional($row->user)->name ?: ''),
            'email' => (string) (optional($row->user)->email ?: ''),
            'phone' => (string) (optional($row->user)->mobile_number ?: ''),
            'member_type' => $row->memberTypeLabel(),
            'ticket_type' => $row->ticketTypeLabel(),
            'registration_type' => EventApplication::typeLabel((string) $row->apply_as),
            'fee' => $row->feeLabel(),
            'package' => (string) (optional($row->package)->name ?: ''),
            'payment' => ucfirst((string) ($row->payment_status ?: 'pending')),
            'status' => $row->status === 'withdrawn' ? 'Withdrawn' : ucfirst((string) $row->status),
            'ticket' => (string) (optional($row->eventTicketApplication())->ticket_code ?: ''),
            'ticket_issued' => $row->ticketIssuedAtLabel(),
        ];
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
            ->when($type && in_array($type, EventApplication::TYPES, true), function ($q) use ($type) {
                if ($type === 'special') {
                    $q->where(function ($inner) {
                        $inner->where('event_applications.apply_as', 'special')
                            ->orWhere('event_applications.apply_as', 'like', 'special:%');
                    });

                    return;
                }
                $q->where('event_applications.apply_as', $type);
            })
            ->when($payment && in_array($payment, EventApplication::PAYMENT_STATUSES, true), fn ($q) => $q->where('event_applications.payment_status', $payment));

        if ($search !== '') {
            $memberTypeSlugs = $this->membershipSlugsForMemberTypeSearch($search);
            $ticketTypeSlugs = $this->membershipSlugsForTicketTypeSearch($search);
            $paymentMatch = $this->paymentStatusForSearch($search);
            $phoneDigits = preg_replace('/\D+/', '', $search) ?: '';
            $query->where(function ($q) use ($search, $memberTypeSlugs, $ticketTypeSlugs, $paymentMatch, $phoneDigits) {
                $q->where('event_applications.id', $search)
                    ->when(\Illuminate\Support\Facades\Schema::hasColumn('event_applications', 'ticket_code'), function ($inner) use ($search) {
                        $inner->orWhere('event_applications.ticket_code', 'like', '%' . $search . '%');
                    })
                    ->orWhere('event_applications.payment_status', 'like', '%' . $search . '%')
                    ->orWhereHas('event', fn ($event) => $event->where('title', 'like', '%' . $search . '%'))
                    ->orWhereHas('user', function ($user) use ($search, $phoneDigits) {
                        $user->where('name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%')
                            ->orWhere('mobile_number', 'like', '%' . $search . '%');
                        if ($phoneDigits !== '' && $phoneDigits !== $search) {
                            $user->orWhere('mobile_number', 'like', '%' . $phoneDigits . '%');
                        }
                    });
                if ($paymentMatch !== '') {
                    $q->orWhere('event_applications.payment_status', $paymentMatch);
                }
                $this->orWhereUserMembershipSlugs($q, array_values(array_unique(array_merge($memberTypeSlugs, $ticketTypeSlugs))));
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

    public function approve(Request $request, string $id)
    {
        $row = EventApplication::query()->with(['event', 'user'])->findOrFail($id);
        if (in_array((string) $row->status, ['withdrawn', 'rejected'], true)) {
            return back()->with('fail', 'This registration cannot be approved.');
        }

        $data = $request->validate([
            'ticket_type_id' => 'nullable|integer',
        ]);
        $ticketTypeId = (int) ($data['ticket_type_id'] ?? 0);
        if ($ticketTypeId > 0 && EventTicketType::ensureTable() && EventTicketType::query()->where('id', $ticketTypeId)->exists()) {
            EventApplication::ensurePaymentColumns();
            if (Schema::hasColumn('event_applications', 'ticket_type_id')) {
                $row->ticket_type_id = $ticketTypeId;
            }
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

    private function paymentStatusForSearch(string $search): string
    {
        $value = strtolower(trim($search));
        if (in_array($value, EventApplication::PAYMENT_STATUSES, true)) {
            return $value;
        }

        return '';
    }

    /** @param  list<string>  $slugs */
    private function orWhereUserMembershipSlugs($query, array $slugs): void
    {
        if ($slugs === []) {
            return;
        }

        $query->orWhereHas('user', function ($user) use ($slugs) {
            $user->where(function ($inner) use ($slugs) {
                foreach ($slugs as $slug) {
                    $inner->orWhere('event_profile', 'like', '%"membership_type":"' . $slug . '"%')
                        ->orWhere('event_profile', 'like', '%"membership_type": "' . $slug . '"%');
                }
                if (in_array('standard-member', $slugs, true)) {
                    $inner->orWhereNull('event_profile')
                        ->orWhere('event_profile', '')
                        ->orWhere('event_profile', 'like', '%"membership_type":""%')
                        ->orWhere('event_profile', 'not like', '%membership_type%');
                }
            });
        });
    }

    /** @return list<string> */
    private function membershipSlugsForMemberTypeSearch(string $search): array
    {
        if (! class_exists(\App\Models\EventMembershipType::class) || ! \App\Models\EventMembershipType::ensureTable()) {
            return [];
        }

        return \App\Models\EventMembershipType::query()
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('slug', 'like', '%' . $search . '%');
            })
            ->pluck('slug')
            ->filter()
            ->values()
            ->all();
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
