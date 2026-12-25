<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\EventApplication;
use App\Models\EventTicketType;
use App\Services\EventRegistrationMailer;
use App\Services\EventSetupService;
use App\Services\EventTicketPdfService;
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

        $application->issueApprovedTicket();

        if ($application->status !== 'approved') {
            return redirect()->route('events.dashboard')
                ->with('status', 'Waiting for approval.');
        }

        $ticketApp = $application->eventTicketApplication() ?: $application;
        $ticketApp->loadMissing(['event', 'user']);

        if (! $ticketApp->hasTicket()) {
            return redirect()->route('events.dashboard')
                ->with('status', 'No ticket is available for this registration yet.');
        }

        $qrRel = $ticketApp->ensureQrImageFile();
        $qrUrl = $qrRel ? asset($qrRel) : $ticketApp->qrImageUrl();
        $application = $ticketApp;
        $ticketType = method_exists($ticketApp, 'resolvedTicketType') ? $ticketApp->resolvedTicketType() : EventTicketType::forUser($ticketApp->user);
        $ticketTypeName = $ticketApp->ticketTypeLabel();
        $ticketBadgeUrl = $ticketType ? $ticketType->badgeUrl() : null;

        return view('events.portal.ticket', compact('application', 'qrUrl', 'ticketTypeName', 'ticketBadgeUrl'));
    }

    public function download(string $id)
    {
        $application = EventApplication::query()
            ->with(['event', 'user'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        $application->issueApprovedTicket();

        if ($application->status !== 'approved') {
            return redirect()->route('events.dashboard')
                ->with('status', 'Waiting for approval.');
        }

        $ticketApp = $application->eventTicketApplication() ?: $application;
        $ticketApp->loadMissing(['event', 'user']);

        if (! $ticketApp->hasTicket()) {
            return redirect()->route('events.dashboard')
                ->with('status', 'No ticket is available for this registration yet.');
        }

        return $this->downloadPdf($ticketApp);
    }

    public function downloadPdf(EventApplication $ticketApp)
    {
        $ticketApp->loadMissing(['event', 'user']);
        $binary = EventTicketPdfService::binary($ticketApp);
        if (! is_string($binary) || $binary === '') {
            abort(500, 'Ticket PDF could not be created.');
        }

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . EventTicketPdfService::filename($ticketApp) . '"',
        ]);
    }

    public function verify(string $code)
    {
        $code = strtoupper(trim($code));
        $application = EventApplication::query()
            ->with(['event', 'user'])
            ->where('ticket_code', $code)
            ->first();

        $valid = $application
            && $application->status === 'approved';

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
            $ticketApp = $application->eventTicketApplication() ?: $application;
            EventRegistrationMailer::sendTicketOnly($ticketApp);
        }

        return back()->with('success', 'Ticket email sent if eligible.');
    }
}
