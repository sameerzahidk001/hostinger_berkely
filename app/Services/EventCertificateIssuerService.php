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
        bool $sendEmail = false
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

        $cert = EventCertificate::query()->create([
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
        ]);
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
        $cert->loadMissing('template');
        $template = $cert->template ?: CertificateTemplate::ensureDefault();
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
                'course_subtitle' => $cert->cert_type,
                'programme_duration' => '',
                'cpd_hours' => $cert->cpd_hours,
                'student_number' => '',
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
            Mail::to($user->email)->send(new EventMail($user, $subject, $body));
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
        if (is_file($absolute) && filesize($absolute) > 0) {
            return $relative;
        }
        try {
            $response = Http::timeout(12)->get('https://api.qrserver.com/v1/create-qr-code/', [
                'size' => '240x240',
                'data' => $payload,
            ]);
            if ($response->successful() && $response->body() !== '') {
                file_put_contents($absolute, $response->body());

                return $relative;
            }
        } catch (\Throwable $e) {
        }

        return null;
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
