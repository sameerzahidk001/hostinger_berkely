<?php

namespace App\Services;

use App\Mail\CertificateIssuedMail;
use App\Models\CertificateTemplate;
use App\Models\Email;
use App\Models\LmsCertificate;
use App\Models\StudentCompletion;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CertificateIssuerService
{
    public function issueFromCompletion(
        StudentCompletion $completion,
        ?User $issuer = null,
        bool $sendEmail = false,
        ?CertificateTemplate $template = null,
        bool $forceNew = false
    ): LmsCertificate {
        LmsCertificate::ensureTable();
        StudentCompletion::ensureTable();
        CertificateTemplate::ensureTable();

        if (! $forceNew) {
            $existing = LmsCertificate::query()
                ->where('completion_id', $completion->id)
                ->where('status', 'issued')
                ->orderByDesc('id')
                ->first();
            if ($existing) {
                if ($sendEmail) {
                    $this->emailCertificate($existing);
                }

                return $existing;
            }
        }

        $completion->loadMissing(['user', 'course', 'template']);
        $student = $completion->user;
        $course = $completion->course;

        if (! $template) {
            $template = $completion->template
                ?: ($completion->template_id
                    ? CertificateTemplate::query()->find($completion->template_id)
                    : null)
                ?: CertificateTemplate::ensureDefault();
        }

        $studentName = trim((string) ($student?->name ?? ''));
        if ($studentName === '') {
            $studentName = trim((string) (($student->first_name ?? '') . ' ' . ($student->last_name ?? '')));
        }
        if ($studentName === '') {
            $studentName = 'Student';
        }

        $courseTitle = trim((string) ($completion->course_title ?? ''));
        if ($courseTitle === '') {
            $courseTitle = trim((string) ($course?->title ?? $course?->name ?? 'Course'));
        }
        if ($courseTitle === '') {
            $courseTitle = 'Course';
        }
        $courseSubtitle = trim((string) ($completion->course_subtitle ?: ($course?->short_name ?? '')));
        $duration = trim((string) ($completion->programme_duration ?: ($template?->default_duration ?? '')));
        if ($duration === '' && $course) {
            $duration = trim((string) ($course->course_duration ?? '') . ' ' . (string) ($course->duration_unit ?? ''));
        }
        $credits = function_exists('certificate_normalize_credits')
            ? certificate_normalize_credits([
                'total_hours' => $completion->total_hours ?: ($template?->default_total_hours ?? ''),
                'cpd_hours' => $completion->cpd_hours ?: ($template?->default_cpd_hours ?? ''),
                'cpe_credits' => $completion->cpe_credits ?: ($template?->default_cpe_credits ?? ''),
            ])
            : [
                'total_hours' => $completion->total_hours ?? null,
                'cpd_hours' => $completion->cpd_hours ?: ($template?->default_cpd_hours ?? null),
                'cpe_credits' => $completion->cpe_credits ?? null,
            ];
        $cpd = trim((string) ($credits['cpd_hours'] ?? ''));
        $studentNumber = $this->resolveStudentNumber($student);
        if ($studentNumber !== '' && (string) ($completion->student_number ?? '') !== $studentNumber) {
            $completion->student_number = $studentNumber;
            $completion->save();
        }

        $code = $this->nextCertificateCode();
        $verifyUrl = url('/ecert-verify/' . rawurlencode($code));
        if ($studentNumber !== '') {
            $verifyUrl .= '?sid=' . rawurlencode($studentNumber);
        }

        $certPayload = [
            'completion_id' => $completion->id,
            'user_id' => (int) $completion->user_id,
            'course_id' => $completion->course_id ? (int) $completion->course_id : null,
            'template_id' => $template?->id,
            'certificate_code' => $code,
            'status' => 'issued',
            'issued_at' => now(),
            'student_name' => Str::limit($studentName, 255, ''),
            'student_number' => Str::limit($studentNumber, 100, ''),
            'course_title' => Str::limit($courseTitle, 500, ''),
            'course_subtitle' => Str::limit($courseSubtitle, 500, ''),
            'programme_duration' => Str::limit($duration, 255, ''),
            'cpd_hours' => Str::limit($cpd, 100, ''),
            'completion_date' => optional($completion->completed_at)->toDateString() ?: now()->toDateString(),
            'qr_payload' => $verifyUrl,
            'issued_by' => $issuer?->id,
            'issued_by_name' => $issuer
                ? trim((string) ($issuer->name ?? $issuer->email ?? 'Admin'))
                : (function_exists('audit_user_name') ? audit_user_name(null) : 'Admin'),
        ];
        if (Schema::hasColumn('lms_certificates', 'total_hours')) {
            $certPayload['total_hours'] = Str::limit((string) ($credits['total_hours'] ?? ''), 100, '') ?: null;
        }
        if (Schema::hasColumn('lms_certificates', 'cpe_credits')) {
            $certPayload['cpe_credits'] = Str::limit((string) ($credits['cpe_credits'] ?? ''), 100, '') ?: null;
        }

        $cert = LmsCertificate::query()->create($certPayload);

        if ($template && (! $completion->template_id || (int) $completion->template_id !== (int) $template->id)) {
            $completion->template_id = $template->id;
        }

        $pdfRel = $this->renderPdf($cert->fresh(['template']), $template);
        $cert->pdf_path = $pdfRel;
        $cert->save();

        if ($completion->status !== 'certificate_issued') {
            $completion->status = 'certificate_issued';
        }
        $completion->save();

        if ($sendEmail) {
            $this->emailCertificate($cert->fresh());
        }

        return $cert->fresh();
    }

    public function reissue(LmsCertificate $cert, ?User $issuer = null, bool $sendEmail = false): LmsCertificate
    {
        LmsCertificate::ensureTable();
        $cert->status = 'issued';
        $cert->revoke_reason = null;
        if (Schema::hasColumn('lms_certificates', 'reissued_at')) {
            $cert->reissued_at = now();
        }
        if ($issuer) {
            $cert->issued_by = $issuer->id;
            $cert->issued_by_name = trim((string) ($issuer->name ?? $issuer->email ?? 'Admin'));
        }
        $cert->qr_payload = $cert->verifyUrl();
        $cert->loadMissing('template');
        $template = $cert->template ?: CertificateTemplate::ensureDefault();
        $cert->pdf_path = $this->renderPdf($cert, $template);
        $cert->save();

        if ($sendEmail) {
            $this->emailCertificate($cert->fresh());
        }

        return $cert->fresh();
    }

    public function refreshPdf(LmsCertificate $cert): LmsCertificate
    {
        LmsCertificate::ensureTable();
        $cert->qr_payload = $cert->verifyUrl();
        $cert->loadMissing('template');
        $template = $cert->template ?: CertificateTemplate::ensureDefault();
        $cert->pdf_path = $this->renderPdf($cert, $template);
        $cert->save();

        return $cert->fresh();
    }

    /**
     * @return string|null Error message, or null on success.
     */
    public function emailCertificate(LmsCertificate $cert): ?string
    {
        LmsCertificate::ensureTable();
        $cert->loadMissing('user');
        $user = $cert->user;
        if (! $user || empty($user->email)) {
            return 'Student has no email address.';
        }
        if ($cert->isRevoked()) {
            return 'Revoked certificates cannot be emailed. Re-issue first.';
        }

        $cert->loadMissing('template');
        $cert = $this->refreshPdf($cert);
        $pdfAbs = public_path((string) $cert->pdf_path);
        if (! File::exists($pdfAbs)) {
            return 'Certificate PDF could not be generated.';
        }

        $template = $this->ensureEmailTemplate();
        if (! $template) {
            return 'Certificate email template is missing.';
        }

        $placeholders = [
            '{name}' => $cert->student_name ?: ($user->name ?? ''),
            '{email}' => $user->email ?? '',
            '{course_name}' => $cert->course_title ?: '—',
            '{certificate_code}' => $cert->certificate_code,
            '{student_id}' => $cert->student_number ?: '—',
            '{issued_at}' => optional($cert->issued_at)->format('d M Y') ?: '—',
            '{completion_date}' => optional($cert->completion_date)->format('d M Y') ?: '—',
            '{verify_url}' => $cert->verifyUrl(),
            '{portal_url}' => url(route('user.certificates.index', [], false)),
            '{login_url}' => url('/login'),
        ];

        try {
            $body = str_replace(array_keys($placeholders), array_values($placeholders), (string) $template->body);
            $subject = str_replace(array_keys($placeholders), array_values($placeholders), (string) $template->subject);
            $cc = ! empty($template->cc) ? array_filter(array_map('trim', explode(',', (string) $template->cc))) : [];
            $bcc = ! empty($template->bcc) ? array_filter(array_map('trim', explode(',', (string) $template->bcc))) : [];

            Mail::to($user->email)->cc($cc)->bcc($bcc)->send(new CertificateIssuedMail(
                $user,
                $subject,
                $body,
                $pdfAbs,
                $cert->certificate_code . '.pdf'
            ));

            $cert->emailed_at = now();
            $cert->save();
        } catch (\Throwable $e) {
            Log::warning('Certificate email failed: ' . $e->getMessage());

            return 'Email sending failed: ' . $e->getMessage();
        }

        return null;
    }

    public function ensureEmailTemplate(): ?Email
    {
        if (! Schema::hasTable('emails')) {
            return null;
        }

        $existing = Email::query()
            ->whereIn('name', ['certificate-issued', 'Certificate Issued'])
            ->orderByRaw("CASE name WHEN 'certificate-issued' THEN 0 ELSE 1 END")
            ->first();
        if ($existing) {
            return $existing;
        }

        return Email::query()->firstOrCreate(
            ['name' => 'certificate-issued'],
            [
                'subject' => 'Your certificate is ready | {course_name}',
                'cc' => null,
                'bcc' => null,
                'body' => 'Dear {name},<br><br>'
                    . 'Congratulations. Your digital certificate for <strong>{course_name}</strong> is ready.<br><br>'
                    . 'Certification ID: <strong>{certificate_code}</strong><br>'
                    . 'Issued: {issued_at}<br>'
                    . 'Completion date: {completion_date}<br><br>'
                    . 'Download the attached PDF, or verify online:<br>'
                    . '<a href="{verify_url}">{verify_url}</a><br><br>'
                    . 'You can also open your certificates in the student portal:<br>'
                    . '<a href="{portal_url}">{portal_url}</a><br><br>'
                    . 'Berkeley School of Business, Arts &amp; Sciences',
            ]
        );
    }

    public function nextCertificateCode(): string
    {
        LmsCertificate::ensureTable();

        return LmsCertificate::nextCertificateCode();
    }

    public function renderPdf(LmsCertificate $cert, ?CertificateTemplate $template = null): string
    {
        CertificateTemplate::ensureTable();
        $dir = public_path('certificates');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        if (! $template) {
            $cert->loadMissing('template');
            $template = $cert->template ?: CertificateTemplate::ensureDefault();
        }

        $qrPath = $this->ensureQrImage($cert);
        $orientation = $template && method_exists($template, 'paperOrientation')
            ? $template->paperOrientation()
            : 'portrait';
        $artwork = $this->certificateArtworkJpeg($template, $orientation);
        $html = view('certificates.pdf', [
            'certificate' => $cert,
            'template' => $template,
            'qrSrc' => $this->pdfFileSrc($qrPath),
            'bgSrc' => $artwork,
            'logoSrc' => null,
            'sealSrc' => null,
            'signerLeftSrc' => null,
            'signerRightSrc' => null,
            'schoolName' => $template ? $template->schoolName() : 'Berkeley School of Business, Arts & Sciences',
        ])->render();

        $pdf = Pdf::loadHTML($html)->setPaper('a4', $orientation === 'landscape' ? 'landscape' : 'portrait');
        try {
            $dompdf = $pdf->getDomPDF();
            $options = $dompdf->getOptions();
            $options->set('isRemoteEnabled', false);
            $options->set('isHtml5ParserEnabled', true);
            $options->set('dpi', 96);
            if (method_exists($options, 'setChroot')) {
                $options->setChroot(public_path());
            } else {
                $options->set('chroot', public_path());
            }
        } catch (\Throwable $e) {
            // PDF still writes with default options.
        }
        // Unique filename when multiple certs share similar codes over time.
        $fileName = Str::slug($cert->certificate_code) . '-' . $cert->id . '.pdf';
        $absolute = $dir . DIRECTORY_SEPARATOR . $fileName;
        File::put($absolute, $pdf->output());

        return 'certificates/' . $fileName;
    }

    public function ensurePdfFile(LmsCertificate $cert): ?string
    {
        $candidates = [];
        $stored = trim((string) $cert->pdf_path);
        if ($stored !== '') {
            $candidates[] = public_path($stored);
            $candidates[] = base_path($stored);
            if (preg_match('/^([A-Za-z]:\\\\|\/)/', $stored) === 1) {
                $candidates[] = $stored;
            }
        }
        $slug = Str::slug((string) $cert->certificate_code);
        $candidates[] = public_path('certificates/' . $slug . '-' . $cert->id . '.pdf');
        $candidates[] = public_path('certificates/' . $slug . '.pdf');
        $candidates[] = public_path('certificates/' . $cert->certificate_code . '.pdf');

        foreach ($candidates as $path) {
            if ($path && is_file($path) && filesize($path) > 64) {
                return $path;
            }
        }

        $fresh = $this->refreshPdf($cert);
        $path = public_path((string) $fresh->pdf_path);

        return (is_file($path) && filesize($path) > 64) ? $path : null;
    }

    public function ensureQrImage(LmsCertificate $cert): ?string
    {
        $payload = trim((string) ($cert->qr_payload ?: $cert->verifyUrl()));
        if ($payload === '') {
            return null;
        }

        $dir = public_path('certificates/qr');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $file = $dir . DIRECTORY_SEPARATOR . Str::slug($cert->certificate_code) . '.png';
        if (File::exists($file) && File::size($file) > 64) {
            return $file;
        }

        try {
            $response = Http::timeout(12)->get('https://api.qrserver.com/v1/create-qr-code/', [
                'size' => '220x220',
                'data' => $payload,
            ]);
            if ($response->successful() && strlen((string) $response->body()) > 64) {
                File::put($file, $response->body());

                return $file;
            }
        } catch (\Throwable $e) {
            // Fall through — PDF still works without QR image.
        }

        return File::exists($file) ? $file : null;
    }

    public function resolveStudentNumber(?User $user, ?string $override = null): string
    {
        if (! $user) {
            return User::nextBsbStudentId();
        }

        $fromCert = '';
        if (Schema::hasTable('lms_certificates')) {
            $fromCert = User::normalizeBsbStudentId((string) LmsCertificate::query()
                ->where('user_id', (int) $user->id)
                ->where('student_number', 'like', 'BSB%')
                ->orderBy('id')
                ->value('student_number'));
        }
        if ($fromCert !== '' && $user->studentIdValue() === '') {
            $user->student_id = $fromCert;
            $user->student_number = $fromCert;
            $user->save();
        }

        return $user->ensureFixedStudentId();
    }

    public function certificateArtworkJpeg(?CertificateTemplate $template, string $orientation = 'portrait'): ?string
    {
        if (! function_exists('imagecreatetruecolor') || ! function_exists('imagejpeg')) {
            return null;
        }
        CertificateTemplate::ensureDefaultBackgroundFile();

        $landscape = strtolower($orientation) === 'landscape';
        $schoolArtwork = true;
        $width = $landscape ? 1754 : 1240;
        $height = $landscape ? 1240 : 1754;
        $pageWidthMm = $landscape ? 297 : 210;
        $mm = $width / $pageWidthMm;
        $canvas = imagecreatetruecolor($width, $height);
        imagefilledrectangle($canvas, 0, 0, $width, $height, imagecolorallocate($canvas, 255, 255, 255));

        $eventArtwork = $template && strtolower(trim((string) ($template->module ?? ''))) === 'events';
        $customEventLogo = null;
        $eventCustomBackground = false;
        if ($eventArtwork) {
            $orientationKey = $landscape ? 'landscape' : 'portrait';
            $customBg = method_exists($template, 'eventArtworkPath')
                ? $template->eventArtworkPath('background', $orientationKey)
                : $template->uploadedImagePath('background');
            $bgRel = ($customBg !== '' && ! $this->isSchoolCertificateAsset($customBg) && $this->resolvePublicFile($customBg))
                ? $customBg
                : '';
            $eventCustomBackground = $bgRel !== '';
            $logoRel = method_exists($template, 'eventArtworkPath')
                ? $template->eventArtworkPath('logo', $orientationKey)
                : $template->uploadedImagePath('logo');
            if ($logoRel !== '' && $this->isSchoolCertificateAsset($logoRel)) {
                $logoRel = '';
            }
            $customEventLogo = $logoRel !== '' ? $this->resolvePublicFile($logoRel) : null;
        } else {
            $bgRel = $template ? $template->resolvedBackgroundPath() : CertificateTemplate::DEFAULT_BG;
        }
        $bgFile = $bgRel !== '' ? $this->resolvePublicFile($bgRel) : null;
        $bgIsPortrait = false;
        if ($bgFile && function_exists('getimagesize')) {
            $bgSize = @getimagesize($bgFile);
            $bgIsPortrait = is_array($bgSize) && ($bgSize[1] ?? 0) > ($bgSize[0] ?? 0);
        }
        if ($landscape && $bgIsPortrait) {
            $this->paintOntoCanvas($canvas, $bgFile, 0, 0, $width, $height, true);
        } else {
            $this->paintOntoCanvas($canvas, $bgFile, 0, 0, $width, $height, false);
        }

        $bgNorm = str_replace('\\', '/', (string) $bgRel);
        $defaultArtworkBg = $bgNorm === CertificateTemplate::DEFAULT_BG_LANDSCAPE || $bgNorm === CertificateTemplate::DEFAULT_BG;
        $logoCut = null;
        if (! $template || $defaultArtworkBg) {
            $logoCut = $this->cutCertificateLogo($canvas, $width, $height, $mm);
        }
        if ($eventArtwork && is_array($logoCut) && ! $customEventLogo) {
            imagedestroy($logoCut['image']);
            $logoCut = null;
        }
        if ($template) {
            $this->clearSignatureGuideLines($canvas, $landscape, $width, $height, $mm);
            $this->paintCertificateSeal($canvas, $template, $landscape, $width, $height, $mm);

            $sigW = (int) round(($landscape ? 70 : 58) * $mm);
            $sigH = (int) round(($landscape ? 16 : 16) * $mm);
            $eventPortrait = $eventArtwork && ! $landscape;
            $sigY = (int) round(($landscape ? 133.5 : ($eventPortrait ? 210 : ($schoolArtwork ? 193 : 201))) * $mm);
            $sideMm = $landscape ? 28 : 22;
            $this->paintOntoCanvas(
                $canvas,
                $this->resolvePublicFile((string) $template->signer_left_signature),
                (int) round($sideMm * $mm),
                $sigY,
                $sigW,
                $sigH,
                true,
                'bottom'
            );
            $this->paintOntoCanvas(
                $canvas,
                $this->resolvePublicFile((string) $template->signer_right_signature),
                (int) round($pageWidthMm * $mm - $sideMm * $mm - $sigW),
                $sigY,
                $sigW,
                $sigH,
                true,
                'bottom'
            );
        }

        if (! $template) {
            $this->clearSignatureGuideLines($canvas, $landscape, $width, $height, $mm);
            $this->paintCertificateSeal($canvas, null, $landscape, $width, $height, $mm);
        }

        $this->drawFittedPortraitFrame($canvas, $width, $height, $mm);
        if ($customEventLogo) {
            $logoW = (int) round(($landscape ? 78 : 70) * $mm);
            $logoH = (int) round(($landscape ? 20 : 22) * $mm);
            $this->paintOntoCanvas(
                $canvas,
                $customEventLogo,
                (int) round(($width - $logoW) / 2),
                (int) round(($landscape ? 13.2 : 17.6) * $mm),
                $logoW,
                $logoH,
                true,
                'top'
            );
        } elseif (is_array($logoCut)) {
            $this->pasteCertificateLogo($canvas, $logoCut, $width, $height, $mm, $schoolArtwork);
        } elseif ($template && ! $defaultArtworkBg) {
            $logoW = (int) round(($landscape ? 78 : 70) * $mm);
            $logoH = (int) round(($landscape ? 20 : 22) * $mm);
            $this->paintOntoCanvas(
                $canvas,
                $this->resolvePublicFile((string) $template->logo_path),
                (int) round(($width - $logoW) / 2),
                (int) round(($landscape ? 13.2 : ($schoolArtwork ? 12.0 : 20.0)) * $mm),
                $logoW,
                $logoH,
                true,
                'top'
            );
        }
        if ($eventArtwork) {
            $this->clearEventLogoSideLines($canvas, $width, $height, $mm);
        }

        ob_start();
        imagejpeg($canvas, null, 86);
        $jpeg = ob_get_clean();
        imagedestroy($canvas);
        if (! is_string($jpeg) || strlen($jpeg) < 64) {
            return null;
        }

        return 'data:image/jpeg;base64,' . base64_encode($jpeg);
    }

    /**
     * The portrait artwork frame can arrive with corner blocks that do not meet
     * the side rules. Repaint a joined frame so the certificate sits evenly on A4.
     */
    private function drawFittedPortraitFrame($canvas, int $width, int $height, float $mm): void
    {
        $paper = $this->sampleCanvasPaper($canvas, $width, $height);
        $paperColor = imagecolorallocate($canvas, $paper[0], $paper[1], $paper[2]);
        $gold = imagecolorallocate($canvas, 184, 148, 74);
        $goldSoft = imagecolorallocate($canvas, 201, 172, 112);
        $navy = imagecolorallocate($canvas, 27, 42, 74);

        $clearTop = (int) round(16.0 * $mm);
        $clearSide = (int) round(18.8 * $mm);
        $clearBottom = (int) round(21.5 * $mm);
        imagefilledrectangle($canvas, 0, 0, $width, $clearTop, $paperColor);
        imagefilledrectangle($canvas, 0, $height - $clearBottom, $width, $height, $paperColor);
        imagefilledrectangle($canvas, 0, 0, $clearSide, $height, $paperColor);
        imagefilledrectangle($canvas, $width - $clearSide, 0, $width, $height, $paperColor);

        $frame = $this->certificateFrameMetrics($mm);
        $outer = $frame['outer'];
        $rule = $frame['rule'];
        $goldW = $frame['goldW'];
        $corner = (int) round(9.2 * $mm);
        $right = $width - $outer - 1;
        $bottom = $height - $outer - 1;

        imagefilledrectangle($canvas, $outer, $outer, $right, $outer + $rule - 1, $navy);
        imagefilledrectangle($canvas, $outer, $bottom - $rule + 1, $right, $bottom, $navy);
        imagefilledrectangle($canvas, $outer, $outer, $outer + $rule - 1, $bottom, $navy);
        imagefilledrectangle($canvas, $right - $rule + 1, $outer, $right, $bottom, $navy);

        $inner1 = $frame['inner1'];
        $inner2 = $frame['inner2'];
        $this->strokeRect($canvas, $inner1, $inner1, $width - $inner1 - 1, $height - $inner1 - 1, $goldW, $gold);
        $this->strokeRect($canvas, $inner2, $inner2, $width - $inner2 - 1, $height - $inner2 - 1, max(1, $goldW - 1), $goldSoft);

        $this->drawCornerBracket($canvas, $outer, $outer, $corner, $rule + 2, $gold, false, false);
        $this->drawCornerBracket($canvas, $right, $outer, $corner, $rule + 2, $gold, true, false);
        $this->drawCornerBracket($canvas, $outer, $bottom, $corner, $rule + 2, $gold, false, true);
        $this->drawCornerBracket($canvas, $right, $bottom, $corner, $rule + 2, $gold, true, true);
    }

    /**
     * Frame positions taken from the sample certificates.
     *
     * @return array{outer:int,rule:int,goldW:int,inner1:int,inner2:int}
     */
    private function certificateFrameMetrics(float $mm): array
    {
        $outer = (int) round(6.5 * $mm);
        $rule = max(3, (int) round(0.7 * $mm));
        $goldW = max(2, (int) round(0.38 * $mm));
        $inner1 = (int) round(9.3 * $mm);
        $inner2 = (int) round(10.9 * $mm);

        return [
            'outer' => $outer,
            'rule' => $rule,
            'goldW' => $goldW,
            'inner1' => $inner1,
            'inner2' => $inner2,
        ];
    }

    /**
     * The saved background can still carry the earlier seal. Cover that seal and
     * paint the larger certificate seal in the same place.
     */
    /**
     * Lift the background logo before the frame is redrawn, so the top clear
     * cannot erase it and the frame lines cannot be mistaken for logo ink.
     *
     * @return array{image:\GdImage,x:int,inkOffset:int,height:int}|null
     */
    private function cutCertificateLogo($canvas, int $width, int $height, float $mm): ?array
    {
        $landscape = $width > $height;
        $x0 = (int) round($width * 0.22);
        $x1 = (int) round($width * 0.78);
        $y0 = (int) round(($landscape ? 12.2 : 18.0) * $mm);
        $y1 = (int) round($height * 0.22);
        $minX = $width;
        $minY = $height;
        $maxX = 0;
        $maxY = 0;
        $found = false;
        for ($y = $y0; $y < $y1; $y++) {
            for ($x = $x0; $x < $x1; $x++) {
                if (! $this->certificateLogoPixel($canvas, $x, $y)) {
                    continue;
                }
                $found = true;
                $minX = min($minX, $x);
                $minY = min($minY, $y);
                $maxX = max($maxX, $x);
                $maxY = max($maxY, $y);
            }
        }
        if (! $found || ($maxX - $minX) < 20 || ($maxY - $minY) < 8) {
            return null;
        }

        $inkTop = $minY;
        for ($y = $minY; $y <= $maxY; $y++) {
            $solid = 0;
            for ($x = $minX; $x <= $maxX; $x++) {
                if ($this->certificateLogoSolidPixel($canvas, $x, $y)) {
                    $solid++;
                }
            }
            if ($solid >= 40) {
                $inkTop = $y;
                break;
            }
        }
        $pad = 2;
        $minX = max(0, $minX - $pad);
        $maxX = min($width - 1, $maxX + $pad);
        $maxY = min($height - 1, $maxY + $pad);
        $boxW = $maxX - $minX + 1;
        $boxH = $maxY - $minY + 1;

        $copy = imagecreatetruecolor($boxW, $boxH);
        imagecopy($copy, $canvas, 0, 0, $minX, $minY, $boxW, $boxH);
        $paper = $this->sampleCanvasPaper($canvas, $width, $height);
        $paperColor = imagecolorallocate($canvas, $paper[0], $paper[1], $paper[2]);
        imagefilledrectangle($canvas, $minX, $minY, $maxX, $maxY, $paperColor);

        return [
            'image' => $copy,
            'x' => $minX,
            'inkOffset' => $inkTop - $minY,
            'height' => $boxH,
        ];
    }

    /**
     * @param array{image:\GdImage,x:int,inkOffset:int,height:int} $logoCut
     */
    private function pasteCertificateLogo($canvas, array $logoCut, int $width, int $height, float $mm, bool $schoolArtwork = true): void
    {
        $landscape = $width > $height;
        $portraitLogoMm = $schoolArtwork ? 12.0 : 20.0;
        $targetTop = (int) round(($landscape ? 13.2 : $portraitLogoMm) * $mm) - $logoCut['inkOffset'];
        if ($targetTop >= 0 && $targetTop + $logoCut['height'] < $height) {
            imagecopy($canvas, $logoCut['image'], $logoCut['x'], $targetTop, 0, 0, imagesx($logoCut['image']), $logoCut['height']);
        }
        imagedestroy($logoCut['image']);
    }

    private function certificateLogoPixel($canvas, int $x, int $y): bool
    {
        $rgb = imagecolorat($canvas, $x, $y);
        $r = ($rgb >> 16) & 255;
        $g = ($rgb >> 8) & 255;
        $b = $rgb & 255;
        $navy = $r < 70 && $g < 80 && $b < 125;
        $blue = $b > $r + 20 && $b > 70 && $r < 130;
        $red = $r > 130 && $r > $g + 30 && $r > $b + 25 && $g < 120;
        $gold = $r > 150 && $g > 105 && $b < 125 && $r > $b + 30 && $g > $b + 10;

        return $navy || $blue || $red || $gold;
    }

    private function certificateLogoSolidPixel($canvas, int $x, int $y): bool
    {
        $rgb = imagecolorat($canvas, $x, $y);
        $r = ($rgb >> 16) & 255;
        $g = ($rgb >> 8) & 255;
        $b = $rgb & 255;
        $navy = $r < 80 && $g < 90 && $b < 140;
        $blue = $b > $r + 25 && $b > 80 && $r < 120;
        $red = $r > 140 && $g < 90 && $b < 90;

        return $navy || $blue || $red;
    }

    private function paintCertificateSeal($canvas, ?CertificateTemplate $template, bool $landscape, int $width, int $height, float $mm): void
    {
        $sealFile = null;
        if ($template) {
            $sealFile = $this->resolvePublicFile(trim((string) $template->seal_path));
        }
        if (! $sealFile) {
            $sealFile = $this->resolvePublicFile('certificates/assets/berkeley-certificate-seal.png');
        }
        if (! $sealFile) {
            return;
        }

        $box = $this->detectSealBox($canvas, $width, $height);
        $eventSeal = $template && strtolower(trim((string) ($template->module ?? ''))) === 'events';
        $sealH = (int) round(($landscape ? 35 : 38) * $mm);
        $sealW = (int) round($sealH * 0.96);
        $sealTop = (int) round(($landscape ? 136.4 : ($eventSeal ? 207.3 : 190.3)) * $mm);
        $centerX = (int) round($width / 2);
        $paper = $this->sampleCanvasPaper($canvas, $width, $height);
        $paperColor = imagecolorallocate($canvas, $paper[0], $paper[1], $paper[2]);

        $coverPad = (int) round(2.4 * $mm);
        $coverLeft = ($box ? min($box[0], $centerX - (int) round($sealW / 2)) : $centerX - (int) round($sealW / 2)) - $coverPad;
        $coverTop = ($box ? min($box[1], $sealTop) : $sealTop) - $coverPad;
        $coverRight = ($box ? max($box[2], $centerX + (int) round($sealW / 2)) : $centerX + (int) round($sealW / 2)) + $coverPad;
        $coverBottom = ($box ? max($box[3], $sealTop + $sealH) : $sealTop + $sealH) + $coverPad;
        imagefilledrectangle(
            $canvas,
            max(0, $coverLeft),
            max(0, $coverTop),
            min($width - 1, $coverRight),
            min($height - 1, $coverBottom),
            $paperColor
        );

        $this->paintOntoCanvas(
            $canvas,
            $sealFile,
            $centerX - (int) round($sealW / 2),
            $sealTop,
            $sealW,
            $sealH,
            true,
            'top'
        );
    }

    /**
     * @return array{0:int,1:int,2:int,3:int}|null
     */
    private function detectSealBox($canvas, int $width, int $height): ?array
    {
        $x0 = (int) round($width * 0.36);
        $x1 = (int) round($width * 0.64);
        $y0 = (int) round($height * 0.55);
        $y1 = (int) round($height * 0.86);
        $minX = $width;
        $minY = $height;
        $maxX = 0;
        $maxY = 0;
        $found = false;
        for ($y = $y0; $y < $y1; $y += 2) {
            for ($x = $x0; $x < $x1; $x += 2) {
                $rgb = imagecolorat($canvas, $x, $y);
                $r = ($rgb >> 16) & 255;
                $g = ($rgb >> 8) & 255;
                $b = $rgb & 255;
                $navy = $r < 85 && $b > $r + 12 && $b < 160 && $g < 120;
                if (! $navy) {
                    continue;
                }
                $found = true;
                $minX = min($minX, $x);
                $minY = min($minY, $y);
                $maxX = max($maxX, $x);
                $maxY = max($maxY, $y);
            }
        }
        if (! $found || ($maxX - $minX) < 20 || ($maxY - $minY) < 20) {
            return null;
        }

        $padX = (int) round(($maxX - $minX) * 0.28);
        $padTop = (int) round(($maxY - $minY) * 0.18);
        $padBottom = (int) round(($maxY - $minY) * 0.08);

        return [
            max(0, $minX - $padX),
            max(0, $minY - $padTop),
            min($width - 1, $maxX + $padX),
            min($height - 1, $maxY + $padBottom),
        ];
    }

    private function clearEventLogoTopLines($canvas, int $width, int $height, float $mm): void
    {
        $paper = $this->sampleCanvasPaper($canvas, $width, $height);
        $paperColor = imagecolorallocate($canvas, $paper[0], $paper[1], $paper[2]);
        $landscape = $width > $height;
        $side = (int) round(18.8 * $mm);
        $logoTop = (int) round(($landscape ? 16.6 : 17.4) * $mm);
        $y1 = max(1, $logoTop - (int) round(0.4 * $mm));
        imagefilledrectangle($canvas, $side, 0, $width - $side - 1, $y1, $paperColor);
    }

    private function clearEventLogoSideLines($canvas, int $width, int $height, float $mm): void
    {
        $paper = $this->sampleCanvasPaper($canvas, $width, $height);
        $paperColor = imagecolorallocate($canvas, $paper[0], $paper[1], $paper[2]);
        $landscape = $width > $height;
        $y0 = (int) round(($landscape ? 16.4 : 17.2) * $mm);
        $y1 = (int) round(($landscape ? 38.0 : 41.0) * $mm);
        $x0 = (int) round(14 * $mm);
        $x1 = $width - $x0;
        $minRun = (int) round($width * 0.06);
        $maxRun = (int) round($width * 0.42);
        $isLine = static function (int $x, int $y) use ($canvas, $width, $height, $paper): bool {
            if ($x < 0 || $y < 0 || $x >= $width || $y >= $height) {
                return false;
            }
            $rgb = imagecolorat($canvas, $x, $y);
            $r = ($rgb >> 16) & 255;
            $g = ($rgb >> 8) & 255;
            $b = $rgb & 255;
            $darker = ($paper[2] - $b) >= 18 || (($paper[0] + $paper[1] + $paper[2]) - ($r + $g + $b)) >= 42;

            return $darker && $r > 168 && $g > 150 && $b > 120 && $r >= $b && $g >= $b - 2 && ($r - $b) >= 10;
        };
        for ($y = $y0; $y <= $y1; $y++) {
            $x = $x0;
            while ($x < $x1) {
                if (! $isLine($x, $y)) {
                    $x++;
                    continue;
                }
                $start = $x;
                while ($x < $x1 && $isLine($x, $y)) {
                    $x++;
                }
                $run = $x - $start;
                $mid = ($start + $x) / 2;
                if ($run < $minRun || $run > $maxRun) {
                    continue;
                }
                if ($mid > $width * 0.36 && $mid < $width * 0.64) {
                    continue;
                }
                $thin = true;
                for ($sx = $start; $sx < $x; $sx += 4) {
                    $thick = 0;
                    for ($dy = -3; $dy <= 3; $dy++) {
                        if ($isLine($sx, $y + $dy)) {
                            $thick++;
                        }
                    }
                    if ($thick > 4) {
                        $thin = false;
                        break;
                    }
                }
                if (! $thin) {
                    continue;
                }
                for ($sx = $start; $sx < $x; $sx++) {
                    for ($dy = -1; $dy <= 1; $dy++) {
                        $yy = $y + $dy;
                        if ($yy >= $y0 && $yy <= $y1 && $isLine($sx, $yy)) {
                            imagesetpixel($canvas, $sx, $yy, $paperColor);
                        }
                    }
                }
            }
        }
    }

    private function clearSignatureGuideLines($canvas, bool $landscape, int $width, int $height, float $mm): void
    {
        $paper = $this->sampleCanvasPaper($canvas, $width, $height);
        $paperColor = imagecolorallocate($canvas, $paper[0], $paper[1], $paper[2]);
        $y0 = (int) round(($landscape ? 118 : 198) * $mm);
        $y1 = (int) round(($landscape ? 156 : 232) * $mm);
        $x0 = (int) round(18 * $mm);
        $x1 = $width - $x0;
        $isGold = static function (int $x, int $y) use ($canvas, $width, $height): bool {
            if ($x < 0 || $y < 0 || $x >= $width || $y >= $height) {
                return false;
            }
            $rgb = imagecolorat($canvas, $x, $y);
            $r = ($rgb >> 16) & 255;
            $g = ($rgb >> 8) & 255;
            $b = $rgb & 255;

            return $r > 150 && $g > 115 && $r > $b + 18 && $g > $b + 8 && $r < 230;
        };
        for ($y = $y0; $y <= $y1; $y++) {
            for ($x = $x0; $x < $x1; $x++) {
                if (! $isGold($x, $y)) {
                    continue;
                }
                $thick = 0;
                for ($dy = -3; $dy <= 3; $dy++) {
                    if ($isGold($x, $y + $dy)) {
                        $thick++;
                    }
                }
                if ($thick > 4) {
                    continue;
                }
                imagesetpixel($canvas, $x, $y, $paperColor);
            }
        }
    }

    private function sampleCanvasPaper($canvas, int $width, int $height): array
    {
        $points = [
            [(int) round($width * 0.18), (int) round($height * 0.22)],
            [(int) round($width * 0.82), (int) round($height * 0.22)],
            [(int) round($width * 0.50), (int) round($height * 0.48)],
            [(int) round($width * 0.22), (int) round($height * 0.62)],
        ];
        $rs = $gs = $bs = $n = 0;
        foreach ($points as [$x, $y]) {
            $rgb = imagecolorat($canvas, max(0, min($width - 1, $x)), max(0, min($height - 1, $y)));
            $r = ($rgb >> 16) & 255;
            $g = ($rgb >> 8) & 255;
            $b = $rgb & 255;
            if ($r > 210 && $g > 210 && $b > 200) {
                $rs += $r;
                $gs += $g;
                $bs += $b;
                $n++;
            }
        }
        if ($n < 1) {
            return [255, 255, 255];
        }

        return [(int) round($rs / $n), (int) round($gs / $n), (int) round($bs / $n)];
    }

    private function strokeRect($canvas, int $x1, int $y1, int $x2, int $y2, int $thickness, int $color): void
    {
        for ($i = 0; $i < $thickness; $i++) {
            imagerectangle($canvas, $x1 + $i, $y1 + $i, $x2 - $i, $y2 - $i, $color);
        }
    }

    private function drawCornerBracket($canvas, int $x, int $y, int $length, int $thickness, int $color, bool $right, bool $bottom): void
    {
        $x1 = $right ? $x - $length : $x;
        $x2 = $right ? $x : $x + $length;
        $y1 = $bottom ? $y - $thickness : $y;
        $y2 = $bottom ? $y : $y + $thickness;
        imagefilledrectangle($canvas, $x1, $y1, $x2, $y2, $color);

        $vx1 = $right ? $x - $thickness : $x;
        $vx2 = $right ? $x : $x + $thickness;
        $vy1 = $bottom ? $y - $length : $y;
        $vy2 = $bottom ? $y : $y + $length;
        imagefilledrectangle($canvas, $vx1, $vy1, $vx2, $vy2, $color);
    }

    private function paintOntoCanvas($canvas, ?string $absolute, int $x, int $y, int $boxW, int $boxH, bool $keepRatio, string $vAlign = 'center'): void
    {
        if (! $absolute || ! is_file($absolute)) {
            return;
        }
        $src = $this->decodeImageFile($absolute);
        if (! $src) {
            return;
        }
        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw < 1 || $sh < 1) {
            imagedestroy($src);

            return;
        }
        $dw = $boxW;
        $dh = $boxH;
        if ($keepRatio) {
            $scale = min($boxW / $sw, $boxH / $sh);
            $dw = max(1, (int) round($sw * $scale));
            $dh = max(1, (int) round($sh * $scale));
            $x += (int) round(($boxW - $dw) / 2);
            if ($vAlign === 'bottom') {
                $y += max(0, $boxH - $dh);
            } elseif ($vAlign === 'top') {
                // keep $y
            } else {
                $y += (int) round(($boxH - $dh) / 2);
            }
        }
        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $src, $x, $y, 0, 0, $dw, $dh, $sw, $sh);
        imagedestroy($src);
    }

    public function pdfOverlaySrc(?string $relative, int $maxEdge = 800): ?string
    {
        $relative = trim((string) $relative);
        if ($relative === '') {
            return null;
        }
        $relative = ltrim(str_replace('\\', '/', $relative), '/');
        $abs = $this->resolvePublicFile($relative);
        if (! $abs) {
            return null;
        }

        $png = self::transparentPngBytes($abs, $maxEdge);
        if (is_string($png) && strlen($png) > 64 && strlen($png) < 450000) {
            return 'data:image/png;base64,' . base64_encode($png);
        }

        return $this->pdfFileSrc($abs);
    }

    /**
     * Convert a signature/seal/logo to a PNG with real alpha (white paper becomes transparent).
     */
    public static function transparentPngBytes(string $absolute, int $maxEdge = 800): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagepng')) {
            return null;
        }
        $raw = @file_get_contents($absolute);
        if ($raw === false || $raw === '') {
            return null;
        }
        $src = @imagecreatefromstring($raw);
        if (! $src) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w < 1 || $h < 1) {
            imagedestroy($src);

            return null;
        }

        $maxEdge = max(120, $maxEdge);
        $scale = min(1, $maxEdge / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $work = imagecreatetruecolor($nw, $nh);
        imagealphablending($work, false);
        imagesavealpha($work, true);
        $clear = imagecolorallocatealpha($work, 0, 0, 0, 127);
        imagefilledrectangle($work, 0, 0, $nw, $nh, $clear);
        imagealphablending($work, true);
        imagecopyresampled($work, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagealphablending($work, false);
        imagesavealpha($work, true);
        imagedestroy($src);

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefilledrectangle($dst, 0, 0, $nw, $nh, $clear);

        for ($y = 0; $y < $nh; $y++) {
            for ($x = 0; $x < $nw; $x++) {
                $rgba = imagecolorat($work, $x, $y);
                $r = ($rgba >> 16) & 0xFF;
                $g = ($rgba >> 8) & 0xFF;
                $b = $rgba & 0xFF;
                $a = ($rgba >> 24) & 0x7F;
                $avg = ($r + $g + $b) / 3;
                if ($avg >= 248 && $a < 24) {
                    $a = 127;
                } elseif ($avg >= 230 && $a < 24) {
                    $a = (int) min(127, (int) round((($avg - 230) / 25) * 127));
                }
                imagesetpixel($dst, $x, $y, imagecolorallocatealpha($dst, $r, $g, $b, $a));
            }
        }

        ob_start();
        imagepng($dst, null, 6);
        $png = ob_get_clean();
        imagedestroy($work);
        imagedestroy($dst);

        return is_string($png) && $png !== '' ? $png : null;
    }

    public static function writeTransparentPng(string $sourceAbs, string $destAbs): bool
    {
        $png = self::transparentPngBytes($sourceAbs);
        if (! $png) {
            return false;
        }
        $dir = dirname($destAbs);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return file_put_contents($destAbs, $png) !== false;
    }

    public function pdfPublicSrc(?string $relative): ?string
    {
        $relative = trim((string) $relative);
        if ($relative === '') {
            return null;
        }
        $relative = ltrim(str_replace('\\', '/', $relative), '/');
        $abs = $this->resolvePublicFile($relative);
        if ($abs) {
            return $this->pdfFileSrc($abs);
        }

        return null;
    }

    public function pdfFileSrc(?string $absolute): ?string
    {
        if (! $absolute || ! is_file($absolute)) {
            return null;
        }

        $jpeg = $this->pdfJpegData($absolute);
        if ($jpeg) {
            return 'data:image/jpeg;base64,' . base64_encode($jpeg);
        }

        $raw = @file_get_contents($absolute);
        if ($raw === false || $raw === '') {
            return null;
        }
        $mime = 'image/png';
        $ext = strtolower((string) pathinfo($absolute, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg'], true)) {
            $mime = 'image/jpeg';
        } elseif ($ext === 'gif') {
            $mime = 'image/gif';
        } elseif ($ext === 'webp') {
            $mime = 'image/webp';
        }

        return 'data:' . $mime . ';base64,' . base64_encode($raw);
    }

    /**
     * @return \GdImage|resource|false
     */
    private function decodeImageFile(string $absolute)
    {
        if (! is_file($absolute)) {
            return false;
        }
        $raw = @file_get_contents($absolute);
        if (is_string($raw) && $raw !== '') {
            $src = @imagecreatefromstring($raw);
            if ($src) {
                return $src;
            }
        }
        $ext = strtolower((string) pathinfo($absolute, PATHINFO_EXTENSION));
        $src = match ($ext) {
            'jpg', 'jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($absolute) : false,
            'png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($absolute) : false,
            'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($absolute) : false,
            'gif' => function_exists('imagecreatefromgif') ? @imagecreatefromgif($absolute) : false,
            default => false,
        };
        if ($src) {
            return $src;
        }
        if (class_exists(\Imagick::class)) {
            try {
                $imagick = new \Imagick($absolute);
                $imagick->setImageFormat('png');
                $blob = $imagick->getImageBlob();
                $imagick->clear();
                $src = is_string($blob) && $blob !== '' ? @imagecreatefromstring($blob) : false;
                if ($src) {
                    return $src;
                }
            } catch (\Throwable $e) {
            }
        }

        return false;
    }

    private function isSchoolCertificateAsset(string $relative): bool
    {
        $relative = strtolower(str_replace('\\', '/', trim($relative)));

        return $relative !== '' && str_contains($relative, 'certificates/assets/');
    }

    private function resolvePublicFile(string $relative): ?string
    {
        $relative = ltrim(str_replace('\\', '/', trim($relative)), '/');
        if (str_starts_with($relative, 'public/')) {
            $relative = substr($relative, 7);
        }
        if ($relative === '') {
            return null;
        }
        $candidates = [
            public_path($relative),
            base_path('public/' . $relative),
            base_path($relative),
        ];
        $doc = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', (string) $_SERVER['DOCUMENT_ROOT']), '/') : '';
        if ($doc !== '') {
            $candidates[] = $doc . '/' . $relative;
        }
        foreach ($candidates as $abs) {
            if ($abs && is_file($abs) && filesize($abs) > 32) {
                return $abs;
            }
        }

        return null;
    }

    private function pdfJpegData(string $absolute): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            return null;
        }
        $raw = @file_get_contents($absolute);
        if ($raw === false || $raw === '') {
            return null;
        }
        $src = @imagecreatefromstring($raw);
        if (! $src) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w < 1 || $h < 1) {
            imagedestroy($src);

            return null;
        }
        $maxW = 1240;
        $maxH = 1754;
        $scale = min(1, $maxW / $w, $maxH / $h);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefilledrectangle($dst, 0, 0, $nw, $nh, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagejpeg($dst, null, 82);
        $jpeg = ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        return is_string($jpeg) && $jpeg !== '' ? $jpeg : null;
    }
}
