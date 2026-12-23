<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\EventApplication;
use App\Services\EventRegistrationMailer;
use App\Services\EventSetupService;
use Illuminate\Support\Facades\Auth;

class TicketController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventApplication::ensurePaymentColumns();
    }

    public function show(string $id)
    {
        $application = EventApplication::query()
            ->with(['event', 'user'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        $application->approveAndIssueIfPaid();

        if ($application->status !== 'approved') {
            return redirect()->route('events.dashboard')
                ->with('status', 'Waiting for approval.');
        }

        if ($application->canIssueTicket()) {
            $application->ensureTicket();
        }

        if (! $application->hasTicket()) {
            return redirect()->route('events.dashboard')
                ->with('status', 'No ticket is available for this registration yet.');
        }

        $qrRel = $application->ensureQrImageFile();
        $qrUrl = $qrRel ? asset($qrRel) : $application->qrImageUrl();

        return view('events.portal.ticket', compact('application', 'qrUrl'));
    }

    public function verify(string $code)
    {
        $code = strtoupper(trim($code));
        $application = EventApplication::query()
            ->with(['event', 'user'])
            ->where('ticket_code', $code)
            ->first();

        $valid = $application
            && $application->status === 'approved'
            && $application->isPaidOrFree();

        return view('events.public.ticket-verify', [
            'valid' => (bool) $valid,
            'application' => $application,
            'code' => $code,
        ]);
    }

    public function resend(string $id)
    {
        $application = EventApplication::query()
            ->with(['event', 'user'])
            ->findOrFail($id);

        if ((int) $application->user_id !== (int) Auth::id() && ! Auth::guard('admin')->check()) {
            abort(403);
        }

        if ($application->canIssueTicket()) {
            $application->ensureTicket();
            EventRegistrationMailer::sendTicketOnly($application);
        }

        return back()->with('success', 'Ticket email sent if eligible.');
    }
}
