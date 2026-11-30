<?php

namespace App\Services;

use App\Mail\UserMail;
use App\Models\Event;
use App\Models\EventApplication;
use Illuminate\Support\Facades\Mail;

class EventRegistrationMailer
{
    public static function sendConfirmation(EventApplication $application): void
    {
        $user = $application->user;
        $event = $application->event;
        if (! $user || ! $event || ! filled($user->email)) {
            return;
        }

        $type = EventApplication::typeLabel($application->apply_as);
        $fee = $application->feeLabel();
        $subject = 'Registration confirmation — ' . $event->title;
        $body = '<p>Dear ' . e($user->name) . ',</p>'
            . '<p>Thank you for your <strong>' . e($type) . '</strong> registration for <strong>' . e($event->title) . '</strong>.</p>'
            . '<p><strong>Registration fee:</strong> ' . e($fee) . '</p>'
            . '<p><strong>Status:</strong> ' . e(ucfirst((string) $application->status)) . '</p>'
            . '<p><strong>Payment:</strong> ' . e(ucfirst((string) ($application->payment_status ?: 'pending'))) . '</p>'
            . '<p>We will be in touch with further details.</p>'
            . '<p>Berkeley Events</p>';

        try {
            Mail::to($user->email)->send(new UserMail($user, $subject, $body));
        } catch (\Throwable $e) {
            // never block registration on mail failure
        }
    }
}
