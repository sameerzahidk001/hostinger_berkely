<?php

namespace App\Services;

use App\Models\EventApplication;
use App\Models\EventTicketType;
use Barryvdh\DomPDF\Facade\Pdf;

class EventTicketPdfService
{
    public static function filename(EventApplication $ticketApp): string
    {
        return 'ticket-' . preg_replace('/[^A-Za-z0-9\-]/', '', (string) $ticketApp->ticket_code) . '.pdf';
    }

    public static function binary(EventApplication $ticketApp): ?string
    {
        try {
            $ticketApp->loadMissing(['event', 'user']);
            $qrRel = $ticketApp->ensureQrImageFile();
            $qrSrc = null;
            if ($qrRel && is_file(public_path($qrRel))) {
                $qrSrc = 'data:image/png;base64,' . base64_encode((string) file_get_contents(public_path($qrRel)));
            } elseif ($ticketApp->qrImageUrl()) {
                $qrSrc = $ticketApp->qrImageUrl();
            }

            $ticketType = method_exists($ticketApp, 'resolvedTicketType')
                ? $ticketApp->resolvedTicketType()
                : EventTicketType::forUser($ticketApp->user);
            $ticketTypeName = $ticketApp->ticketTypeLabel();
            $badgeSrc = self::ticketBadgeDataUri($ticketType);

            return Pdf::loadView('events.portal.ticket-pdf', [
                'application' => $ticketApp,
                'qrSrc' => $qrSrc,
                'ticketTypeName' => $ticketTypeName,
                'badgeSrc' => $badgeSrc,
            ])->setPaper([0, 0, 288, 432], 'portrait')->output();
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    private static function ticketBadgeDataUri(?EventTicketType $ticketType): ?string
    {
        $absolute = $ticketType ? $ticketType->badgeAbsolutePath() : null;
        if (! $absolute || ! is_file($absolute)) {
            return $ticketType ? $ticketType->badgeUrl() : null;
        }

        $mime = function_exists('mime_content_type') ? (mime_content_type($absolute) ?: 'image/png') : 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($absolute));
    }
}
