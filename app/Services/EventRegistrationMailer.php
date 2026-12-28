<?php

namespace App\Services;

use App\Mail\EventMail;
use App\Models\Email;
use App\Models\EventApplication;
use Illuminate\Support\Facades\Mail;

class EventRegistrationMailer
{
    public static function ensureTemplates(): void
    {
        $defaults = [
            'event-registration-confirmation' => [
                'subject' => 'Registration confirmation — {event_title}',
                'body' => '<p>Dear {name},</p>'
                    . '<p>Thank you for your <strong>{apply_type}</strong> registration for <strong>{event_title}</strong>.</p>'
                    . self::eventDetailsHtml()
                    . '<p><strong>Registration fee:</strong> {fee}</p>'
                    . '<p><strong>Status:</strong> {status}</p>'
                    . '<p><strong>Payment:</strong> {payment_status}</p>'
                    . '<p><a href="{event_url}">View event</a> · <a href="{portal_url}">Events dashboard</a></p>'
                    . '<p>Berkeley Events</p>',
            ],
            'event-ticket-qr' => [
                'subject' => 'Your event ticket — {event_title}',
                'body' => '<p>Dear {name},</p>'
                    . '<p>Your ticket for <strong>{event_title}</strong> is ready.</p>'
                    . self::eventDetailsHtml()
                    . '<p><strong>Ticket type:</strong> {ticket_type}</p>'
                    . '<p><strong>Ticket code:</strong> {ticket_code}</p>'
                    . '<p><a href="{ticket_url}">Open your ticket pass</a></p>'
                    . '<p>{qr_img}</p>'
                    . '<p>Show this QR code at the venue entrance.</p>'
                    . '<p>Your ticket is attached to this email as a PDF.</p>'
                    . '<p>Berkeley Events</p>',
            ],
        ];

        foreach ($defaults as $name => $data) {
            if (! Email::query()->where('name', $name)->exists()) {
                Email::query()->create([
                    'name' => $name,
                    'subject' => $data['subject'],
                    'body' => $data['body'],
                    'cc' => null,
                    'bcc' => null,
                ]);
            }
        }

        self::ensureTicketTypePlaceholder();
        self::ensureTicketAttachedNote();
        self::ensureEventDetailPlaceholders();
    }

    private static function eventDetailsHtml(): string
    {
        return '<p><strong>Event type:</strong> {event_type}</p>'
            . '<p><strong>Date:</strong> {event_date}</p>'
            . '<p><strong>Time:</strong> {event_time}</p>'
            . '<p><strong>Venue:</strong> {event_venue}</p>';
    }

    private static function ensureEventDetailPlaceholders(): void
    {
        foreach (['event-registration-confirmation', 'event-ticket-qr'] as $name) {
            $template = Email::query()->where('name', $name)->first();
            if (! $template || str_contains((string) $template->body, '{event_date}')) {
                continue;
            }

            $body = (string) $template->body;
            $block = self::eventDetailsHtml();
            $updated = preg_replace(
                '/(<p\b[^>]*>.*?\{event_title\}.*?<\/p>)/is',
                '$1' . $block,
                $body,
                1,
                $count
            );
            $template->body = ($count && is_string($updated)) ? $updated : ($body . $block);
            $template->save();
        }
    }

    private static function ensureTicketAttachedNote(): void
    {
        $template = Email::query()->where('name', 'event-ticket-qr')->first();
        if (! $template || str_contains((string) $template->body, 'attached to this email')) {
            return;
        }

        $note = '<p>Your ticket is attached to this email as a PDF.</p>';
        $body = (string) $template->body;
        $updated = preg_replace('/(<p>\s*Berkeley Events\s*<\/p>)/i', $note . '$1', $body, 1, $count);
        $template->body = ($count && is_string($updated)) ? $updated : ($body . $note);
        $template->save();
    }

    private static function ensureTicketTypePlaceholder(): void
    {
        $template = Email::query()->where('name', 'event-ticket-qr')->first();
        if (! $template || str_contains((string) $template->body, '{ticket_type}')) {
            return;
        }

        $body = (string) $template->body;
        $line = '<p><strong>Ticket type:</strong> {ticket_type}</p>';
        if (str_contains($body, '{ticket_code}')) {
            $updated = preg_replace(
                '/(<p>\s*<strong>\s*Ticket code:\s*<\/strong>\s*\{ticket_code\}\s*<\/p>)/i',
                $line . '$1',
                $body,
                1,
                $count
            );
            $body = ($count && is_string($updated)) ? $updated : ($body . $line);
        } else {
            $body .= $line;
        }

        $template->body = $body;
        $template->save();
    }

    public static function sendConfirmation(EventApplication $application, bool $includeTicketIfEligible = true): void
    {
        self::ensureTemplates();
        $application->loadMissing(['user', 'event']);
        $user = $application->user;
        $event = $application->event;
        if (! $user || ! $event || ! filled($user->email)) {
            return;
        }

        if ($includeTicketIfEligible && $application->canIssueTicket()) {
            $application->ensureTicket();
        }

        $placeholders = self::placeholders($application);
        $template = Email::query()->where('name', 'event-registration-confirmation')->first();
        if ($template) {
            self::sendFromTemplate($template, $user->email, $placeholders);
        } else {
            self::sendFallbackConfirmation($application, $placeholders);
        }

        if ($application->hasTicket()) {
            $ticketTemplate = Email::query()->where('name', 'event-ticket-qr')->first();
            if ($ticketTemplate) {
                self::sendFromTemplate($ticketTemplate, $user->email, $placeholders, $application);
            }
        } elseif ($includeTicketIfEligible) {
            $ticketApp = $application->eventTicketApplication();
            if ($ticketApp && $ticketApp->hasTicket() && (int) $ticketApp->id !== (int) $application->id) {
                return;
            }
        }
    }

    public static function sendTicketOnly(EventApplication $application): void
    {
        self::ensureTemplates();
        $application->loadMissing(['user', 'event']);
        if (! $application->canIssueTicket() && ! $application->hasTicket() && ! $application->eventTicketApplication()) {
            return;
        }
        $application->ensureTicket();
        $ticketApp = $application->eventTicketApplication();
        if ($ticketApp) {
            $application = $ticketApp;
        }
        $user = $application->user;
        if (! $user || ! filled($user->email)) {
            return;
        }
        $template = Email::query()->where('name', 'event-ticket-qr')->first();
        if (! $template) {
            return;
        }
        self::sendFromTemplate($template, $user->email, self::placeholders($application), $application);
    }

    /** @return array<string, string> */
    private static function placeholders(EventApplication $application): array
    {
        $user = $application->user;
        $event = $application->event;
        $qrRel = $application->ensureQrImageFile();
        $qrImg = '';
        if ($qrRel) {
            $qrImg = '<img src="' . e(asset($qrRel)) . '" alt="Ticket QR" width="200" height="200" style="display:block;max-width:200px;">';
        } elseif ($application->qrImageUrl()) {
            $qrImg = '<img src="' . e($application->qrImageUrl()) . '" alt="Ticket QR" width="200" height="200" style="display:block;max-width:200px;">';
        }

        $ticketTypeName = method_exists($application, 'ticketTypeLabel')
            ? $application->ticketTypeLabel()
            : '—';

        $eventDate = $event && method_exists($event, 'listingDateLabel') ? $event->listingDateLabel() : 'Date TBC';
        $eventTime = $event && method_exists($event, 'listingTimeLabel') ? $event->listingTimeLabel() : 'Time TBC';
        $eventTimezone = $event ? (string) ($event->timezone ?: config('app.timezone')) : (string) config('app.timezone');
        $eventType = $event && method_exists($event, 'eventTypeLabel') ? $event->eventTypeLabel() : 'Conference';
        $eventVenue = 'Venue TBC';
        if ($event) {
            if (method_exists($event, 'isPhysical') && ! $event->isPhysical()) {
                $eventVenue = 'Online';
            } elseif (method_exists($event, 'venueDisplayLabel')) {
                $eventVenue = $event->venueDisplayLabel() ?: 'Venue TBC';
            } else {
                $eventVenue = trim((string) ($event->venue ?? '')) ?: 'Venue TBC';
            }
        }

        return [
            '{name}' => (string) ($user->name ?? ''),
            '{email}' => (string) ($user->email ?? ''),
            '{event_title}' => (string) ($event->title ?? 'Event'),
            '{event_type}' => $eventType,
            '{event_date}' => $eventDate,
            '{event_time}' => $eventTime,
            '{event_timezone}' => $eventTimezone,
            '{event_datetime}' => trim($eventDate . ' ' . $eventTime),
            '{event_venue}' => $eventVenue,
            '{apply_type}' => EventApplication::typeLabel((string) $application->apply_as),
            '{fee}' => $application->feeLabel(),
            '{status}' => ucfirst((string) $application->status),
            '{payment_status}' => ucfirst((string) ($application->payment_status ?: 'pending')),
            '{event_url}' => $event && $event->slug ? url('/events/' . $event->slug) : url('/events'),
            '{ticket_type}' => $ticketTypeName,
            '{ticket_code}' => (string) ($application->ticket_code ?: '—'),
            '{ticket_url}' => $application->ticketPortalUrl() ?: url('/events/dashboard'),
            '{qr_img}' => $qrImg,
            '{portal_url}' => url('/events/dashboard'),
            '{login_url}' => function_exists('path_login_url') ? path_login_url('events') : url('/events/login'),
        ];
    }

    private static function sendFromTemplate(Email $template, string $to, array $placeholders, ?EventApplication $ticketApp = null): void
    {
        try {
            $body = str_replace(array_keys($placeholders), array_values($placeholders), (string) $template->body);
            $subject = str_replace(array_keys($placeholders), array_values($placeholders), (string) $template->subject);
            $cc = ! empty($template->cc) ? array_filter(array_map('trim', explode(',', (string) $template->cc))) : [];
            $bcc = ! empty($template->bcc) ? array_filter(array_map('trim', explode(',', (string) $template->bcc))) : [];
            $user = \App\Models\User::query()->where('email', $to)->first() ?: (object) ['email' => $to, 'name' => $placeholders['{name}']];
            $attachmentData = null;
            $attachmentName = null;
            if ($ticketApp && $ticketApp->hasTicket()) {
                $attachmentData = EventTicketPdfService::binary($ticketApp);
                $attachmentName = EventTicketPdfService::filename($ticketApp);
            }
            Mail::to($to)->cc($cc)->bcc($bcc)->send(new EventMail($user, $subject, $body, $attachmentData, $attachmentName));
        } catch (\Throwable $e) {
            // never block registration on mail failure
        }
    }

    private static function sendFallbackConfirmation(EventApplication $application, array $placeholders): void
    {
        $subject = 'Registration confirmation — ' . $placeholders['{event_title}'];
        $body = '<p>Dear ' . e($placeholders['{name}']) . ',</p>'
            . '<p>Thank you for your <strong>' . e($placeholders['{apply_type}']) . '</strong> registration for <strong>' . e($placeholders['{event_title}']) . '</strong>.</p>'
            . '<p><strong>Event type:</strong> ' . e($placeholders['{event_type}']) . '</p>'
            . '<p><strong>Date:</strong> ' . e($placeholders['{event_date}']) . '</p>'
            . '<p><strong>Time:</strong> ' . e($placeholders['{event_time}']) . '</p>'
            . '<p><strong>Venue:</strong> ' . e($placeholders['{event_venue}']) . '</p>'
            . '<p><strong>Registration fee:</strong> ' . e($placeholders['{fee}']) . '</p>'
            . '<p><strong>Status:</strong> ' . e($placeholders['{status}']) . '</p>'
            . '<p><strong>Payment:</strong> ' . e($placeholders['{payment_status}']) . '</p>'
            . '<p>Berkeley Events</p>';
        try {
            $user = $application->user;
            Mail::to($user->email)->send(new EventMail($user, $subject, $body));
        } catch (\Throwable $e) {
        }
    }
}
