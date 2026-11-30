<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventApplication;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class EventRegistrationsController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function index(Request $request)
    {
        $eventId = $request->query('event_id');
        $type = $request->query('type');
        $payment = $request->query('payment');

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
            ->limit(50)
            ->get();

        $list = EventApplication::query()
            ->with(['event', 'user', 'package'])
            ->when($eventId, fn ($q) => $q->where('event_id', $eventId))
            ->when($type && in_array($type, EventApplication::TYPES, true), fn ($q) => $q->where('apply_as', $type))
            ->when($payment && in_array($payment, EventApplication::PAYMENT_STATUSES, true), fn ($q) => $q->where('payment_status', $payment))
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.events.registrations', compact(
            'events', 'eventId', 'type', 'payment', 'byType', 'byPayment', 'perEvent', 'list'
        ));
    }

    public function markPayment(Request $request, string $id)
    {
        $row = EventApplication::query()->findOrFail($id);
        $data = $request->validate([
            'payment_status' => 'required|in:free,unpaid,paid,pending',
        ]);
        $row->payment_status = $data['payment_status'];
        $row->save();

        return back()->with('success', 'Payment status updated.');
    }
}
