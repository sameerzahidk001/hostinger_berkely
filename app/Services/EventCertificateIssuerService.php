<?php

namespace App\Services;

use App\Mail\EventMail;
use App\Models\CertificateTemplate;
use App\Models\EventApplication;
use App\Models\EventCertificate;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class EventCertificateIssuerService
{
    public function issueFromApplication(
        EventApplication $application,
        CertificateTemplate $template,
        ?string $certType = null,
        bool $sendEmail = false,
        ?string $awardTitle = null,
        ?string $awardLine = null
    ): EventCertificate {
        EventCertificate::ensureTable();
        CertificateTemplate::ensureTable();
        $application->loadMissing(['user', 'event']);

        if (! $this->isEligible($application)) {
            throw new \RuntimeException('User is not eligible for an event certificate on this registration.');
        }

        $user = $application->user;
        $event = $application->event;
        $name = trim((string) ($user->name ?? 'Participant'));
        $eventTitle = trim((string) ($event->title ?? 'Event'));
        $type = trim((string) ($certType ?: ($template->cert_type ?: 'Attendance'))) ?: 'Attendance';
        $cpd = trim((string) ($event->cpdCreditsLabel() ?: ($template->default_cpd_hours ?? '')));

        $payload = [
            'event_id' => $event->id,
            'event_application_id' => $application->id,
            'user_id' => $user->id,
            'template_id' => $template->id,
            'certificate_code' => EventCertificate::nextCertificateCode(),
            'cert_type' => $type,
            'recipient_name' => $name,
            'event_title' => $eventTitle,
            'cpd_hours' => $cpd !== '' ? $cpd : null,
            'status' => 'issued',
            'issued_at' => now(),
            'completion_date' => optional($event->starts_at)->toDateString() ?: now()->toDateString(),
            'issued_by' => Auth::guard('admin')->id() ?: Auth::id(),
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_certificates', 'award_title')) {
            $payload['award_title'] = $this->optionalAwardText($awardTitle);
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_certificates', 'award_line')) {
            $payload['award_line'] = $this->optionalAwardText($awardLine);
        }
        $cert = EventCertificate::query()->create($payload);
        $cert->qr_payload = $cert->verifyUrl();
        $cert->save();

        $this->refreshPdf($cert->fresh(['template']));

        if ($sendEmail) {
            $this->emailCertificate($cert->fresh(['template', 'user']));
        }

        return $cert->fresh(['template', 'user', 'event']);
    }

    public function isEligible(EventApplication $application): bool
    {
        if ($application->status !== 'approved') {
            return false;
        }
        if ($application->apply_as === 'attend') {
            return $application->isPaidOrFree();
        }

        return in_array($application->apply_as, ['speak', 'award', 'sponsor', 'exhibit'], true);
    }

    public function refreshPdf(EventCertificate $cert): EventCertificate
    {
        $cert->loadMissing(['template', 'event', 'user']);
        $template = $cert->template ?: CertificateTemplate::ensureDefault();
        if ($template) {
            $template->module = 'events';
            $orientationKey = method_exists($template, 'paperOrientation') ? $template->paperOrientation() : 'portrait';
            $uploadedBg = method_exists($template, 'eventArtworkPath')
                ? $template->eventArtworkPath('background', $orientationKey)
                : $template->uploadedImagePath('background');
            if ($uploadedBg !== '' && ! str_contains(str_replace('\\', '/', $uploadedBg), 'certificates/assets/')) {
                $template->background_path = $uploadedBg;
            }
            $uploadedLogo = method_exists($template, 'eventArtworkPath')
                ? $template->eventArtworkPath('logo', $orientationKey)
                : $template->uploadedImagePath('logo');
            if ($uploadedLogo !== '' && ! str_contains(str_replace('\\', '/', $uploadedLogo), 'certificates/assets/')) {
                $template->logo_path = $uploadedLogo;
            }
            $uploadedSeal = $template->uploadedImagePath('seal');
            if ($uploadedSeal !== '') {
                $template->seal_path = $uploadedSeal;
            }
        }
        $event = $cert->event;
        $credits = $this->eventCreditValues($cert, $event, $template);
        $verifyUrl = $cert->verifyUrl();
        if ((string) $cert->qr_payload !== $verifyUrl) {
            $cert->qr_payload = $verifyUrl;
            $cert->save();
        }
        $qrPath = $this->ensureQrImage($cert);
        $orientation = $template && method_exists($template, 'paperOrientation')
            ? $template->paperOrientation()
            : 'portrait';
        $artwork = app(CertificateIssuerService::class)->certificateArtworkJpeg($template, $orientation);
        $defaultBg = in_array($template->resolvedBackgroundPath(), [CertificateTemplate::DEFAULT_BG, CertificateTemplate::DEFAULT_BG_LANDSCAPE], true);

        $html = view('certificates.pdf', [
            'template' => $template,
            'certificate' => (object) [
                'student_name' => $cert->recipient_name,
                'course_title' => $cert->event_title,
                'course_subtitle' => '',
                'award_title' => \Illuminate\Support\Facades\Schema::hasColumn('event_certificates', 'award_title') ? trim((string) ($cert->award_title ?? '')) : '',
                'award_line' => \Illuminate\Support\Facades\Schema::hasColumn('event_certificates', 'award_line') ? trim((string) ($cert->award_line ?? '')) : '',
                'programme_duration' => '',
                'total_hours' => $credits['total_hours'],
                'cpd_hours' => $credits['cpd_hours'],
                'cpe_credits' => $credits['cpe_credits'],
                'event_type_label' => $event ? $event->eventTypeLabel() : '',
                'event_date_label' => $this->eventDateLabel($event),
                'event_venue_label' => $this->eventVenueLabel($event),
                'student_number' => $cert->memberId(),
                'certificate_code' => $cert->certificate_code,
                'completion_date' => $cert->completion_date,
                'issued_at' => $cert->issued_at,
            ],
            'qrSrc' => $qrPath ? $this->pdfFileSrc($qrPath) : null,
            'bgSrc' => $artwork ?: $this->pdfFileSrc($template->absolutePublicFile($template->resolvedBackgroundPath())),
            'logoSrc' => $artwork || $defaultBg ? null : $this->pdfFileSrc($template->absolutePublicFile($template->logo_path)),
            'sealSrc' => $artwork || $defaultBg ? null : $this->pdfFileSrc($template->absolutePublicFile($template->seal_path)),
            'signerLeftSrc' => $artwork ? null : $this->pdfFileSrc($template->absolutePublicFile($template->signer_left_signature)),
            'signerRightSrc' => $artwork ? null : $this->pdfFileSrc($template->absolutePublicFile($template->signer_right_signature)),
        ])->render();

        $dir = public_path('certificates/events');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $relative = 'certificates/events/' . $cert->certificate_code . '.pdf';
        $absolute = public_path($relative);
        $pdf = Pdf::loadHTML($html)->setPaper('a4', $orientation === 'landscape' ? 'landscape' : 'portrait');
        try {
            $options = $pdf->getDomPDF()->getOptions();
            $options->set('isRemoteEnabled', false);
            $options->set('isHtml5ParserEnabled', true);
            $options->set('dpi', 96);
        } catch (\Throwable $e) {
            // PDF still writes with default options.
        }
        $pdf->save($absolute);
        $cert->pdf_path = $relative;
        $cert->save();

        return $cert;
    }

    public function emailCertificate(EventCertificate $cert): ?string
    {
        $cert->loadMissing('user', 'template');
        $user = $cert->user;
        if (! $user || ! filled($user->email)) {
            return 'No recipient email.';
        }
        $cert = $this->refreshPdf($cert);
        $pdfAbs = public_path((string) $cert->pdf_path);
        if (! File::exists($pdfAbs)) {
            return 'PDF missing.';
        }

        $subject = 'Your event certificate — ' . $cert->event_title;
        $body = '<p>Dear ' . e($cert->recipient_name) . ',</p>'
            . '<p>Your <strong>' . e($cert->cert_type ?: 'event') . '</strong> certificate for <strong>' . e($cert->event_title) . '</strong> is ready.</p>'
            . '<p><strong>Certificate code:</strong> ' . e($cert->certificate_code) . '</p>'
            . '<p><a href="' . e($cert->verifyUrl()) . '">Verify certificate</a></p>'
            . '<p>Berkeley Events</p>';

        try {
            $pdfBytes = (string) file_get_contents($pdfAbs);
            Mail::to($user->email)->send(new EventMail(
                $user,
                $subject,
                $body,
                $pdfBytes !== '' ? $pdfBytes : null,
                $cert->certificate_code . '.pdf'
            ));
            $cert->emailed_at = now();
            $cert->save();
        } catch (\Throwable $e) {
            return $e->getMessage();
        }

        return null;
    }

    private function ensureQrImage(EventCertificate $cert): ?string
    {
        $payload = trim((string) ($cert->qr_payload ?: $cert->verifyUrl()));
        $dir = public_path('certificates/qr');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $relative = 'certificates/qr/' . $cert->certificate_code . '.png';
        $absolute = public_path($relative);
        $stamp = $absolute . '.payload';
        if (is_file($absolute) && filesize($absolute) > 0 && is_file($stamp) && trim((string) file_get_contents($stamp)) === $payload) {
            return $relative;
        }
        try {
            $response = Http::timeout(12)->get('https://api.qrserver.com/v1/create-qr-code/', [
                'size' => '240x240',
                'data' => $payload,
            ]);
            if ($response->successful() && $response->body() !== '') {
                file_put_contents($absolute, $response->body());
                file_put_contents($stamp, $payload);

                return $relative;
            }
        } catch (\Throwable $e) {
        }

        return null;
    }

    /**
     * @return array{total_hours: string, cpd_hours: string, cpe_credits: string}
     */
    private function eventCreditValues(EventCertificate $cert, ?\App\Models\Event $event, CertificateTemplate $template): array
    {
        $hours = '';
        $cpd = '';
        $cpe = '';
        if ($event && $event->starts_at && $event->ends_at && $event->ends_at->gt($event->starts_at)) {
            $minutes = (int) $event->starts_at->diffInMinutes($event->ends_at);
            if ($minutes > 0 && function_exists('certificate_format_duration')) {
                $hours = certificate_format_duration($minutes);
            }
            if ($hours !== '' && function_exists('certificate_credits_from_hours')) {
                $calc = certificate_credits_from_hours($hours);
                if (is_array($calc)) {
                    $hours = (string) ($calc['total_hours'] ?? $hours);
                    $cpd = (string) ($calc['cpd_credits'] ?? '');
                    $cpe = (string) ($calc['cpe_credits'] ?? '');
                }
            }
        }

        return [
            'total_hours' => $hours,
            'cpd_hours' => $cpd,
            'cpe_credits' => $cpe,
        ];
    }

    private function optionalAwardText(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    private function eventDateLabel(?\App\Models\Event $event): string
    {
        if (! $event || ! $event->starts_at) {
            return '';
        }
        $tz = $event->timezone ?: config('app.timezone');
        $start = $event->starts_at->copy()->timezone($tz);
        if ($event->ends_at) {
            $end = $event->ends_at->copy()->timezone($tz);
            if (! $start->isSameDay($end)) {
                return $start->format('d F Y') . ' – ' . $end->format('d F Y');
            }
        }

        return $start->format('d F Y');
    }

    private function eventVenueLabel(?\App\Models\Event $event): string
    {
        if (! $event) {
            return '';
        }
        $parts = [];
        foreach ([$event->venue ?? '', $event->city ?? '', $event->country ?? ''] as $part) {
            $part = trim((string) $part);
            if ($part !== '' && ! in_array($part, $parts, true)) {
                $parts[] = $part;
            }
        }

        return implode(', ', $parts);
    }

    private function pdfFileSrc(?string $absoluteOrRelative): ?string
    {
        if (! $absoluteOrRelative) {
            return null;
        }
        $candidates = [$absoluteOrRelative];
        $rel = ltrim(str_replace('\\', '/', $absoluteOrRelative), '/');
        $candidates[] = public_path($rel);
        $abs = null;
        foreach ($candidates as $path) {
            if ($path && is_file($path)) {
                $abs = $path;
                break;
            }
        }
        if (! $abs) {
            return null;
        }
        $mime = 'image/png';
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg'], true)) {
            $mime = 'image/jpeg';
        }

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($abs));
    }
}
