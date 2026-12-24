<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\EventApplication;
use App\Models\EventTicketType;
use App\Services\EventRegistrationMailer;
use App\Services\EventSetupService;
use Barryvdh\DomPDF\Facade\Pdf;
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
        $ticketBadgeUrl = $ticketType ? $ticketType->badgeUrl() : optional($ticketApp->user)->eventMembershipBadgeUrl();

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
        $qrRel = $ticketApp->ensureQrImageFile();
        $qrSrc = null;
        if ($qrRel && is_file(public_path($qrRel))) {
            $qrSrc = 'data:image/png;base64,' . base64_encode((string) file_get_contents(public_path($qrRel)));
        } elseif ($ticketApp->qrImageUrl()) {
            $qrSrc = $ticketApp->qrImageUrl();
        }

        $filename = 'ticket-' . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $ticketApp->ticket_code) . '.pdf';
        $ticketType = method_exists($ticketApp, 'resolvedTicketType') ? $ticketApp->resolvedTicketType() : EventTicketType::forUser($ticketApp->user);
        $ticketTypeName = $ticketApp->ticketTypeLabel();
        $badgeSrc = $this->ticketBadgeDataUri($ticketType, $ticketApp->user);

        return Pdf::loadView('events.portal.ticket-pdf', [
            'application' => $ticketApp,
            'qrSrc' => $qrSrc,
            'ticketTypeName' => $ticketTypeName,
            'badgeSrc' => $badgeSrc,
        ])->setPaper([0, 0, 288, 432], 'portrait')->download($filename);
    }

    private function ticketBadgeDataUri(?EventTicketType $ticketType, $user): ?string
    {
        $absolute = $ticketType ? $ticketType->badgeAbsolutePath() : null;
        if (! $absolute && $user && method_exists($user, 'eventMembershipBadgeUrl')) {
            $membership = \App\Models\EventMembershipType::typeForUser($user);
            $path = trim((string) optional($membership)->badge_image);
            if ($path !== '') {
                if (function_exists('restore_public_upload_if_missing')) {
                    restore_public_upload_if_missing($path);
                }
                $candidate = public_path(ltrim(str_replace('\\', '/', $path), '/'));
                if (is_file($candidate)) {
                    $absolute = $candidate;
                }
            }
        }
        if (! $absolute || ! is_file($absolute)) {
            return $ticketType ? $ticketType->badgeUrl() : optional($user)->eventMembershipBadgeUrl();
        }

        $mime = function_exists('mime_content_type') ? (mime_content_type($absolute) ?: 'image/png') : 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($absolute));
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
