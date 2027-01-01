<?php

namespace App\Http\Controllers;

use App\Mail\UserMail;
use App\Models\CertificateVerifyLog;
use App\Models\LmsCertificate;
use App\Models\Page;
use App\Services\CertificateVerifyCopyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class VerifyCertificateController extends Controller
{
    public function show(Request $request, ?string $code = null)
    {
        LmsCertificate::ensureTable();
        CertificateVerifyLog::ensureTable();

        $inputCode = trim((string) ($code ?: $request->input('code', '')));
        $inputCode = rawurldecode($inputCode);
        $sid = trim((string) ($request->query('sid') ?: $request->input('student_number', '')));
        $sid = rawurldecode($sid);
        $scan = $request->session()->get($this->sessionKey($request, 'ecert_scan'), []);
        if ($inputCode === '') {
            $inputCode = trim((string) ($scan['code'] ?? ''));
        }
        if ($sid === '') {
            $sid = trim((string) ($scan['student_number'] ?? ''));
        }
        if ($inputCode !== '' && $sid === '') {
            $matched = $this->findByCode($request, $inputCode);
            $sid = trim((string) ($matched->student_number ?? ''));
        }
        $request->session()->put($this->sessionKey($request, 'ecert_scan'), [
            'code' => $inputCode,
            'student_number' => $sid,
        ]);

        if (! $this->isEventsVerify($request) && $inputCode !== '' && $this->findEventCertificate($inputCode)) {
            $target = url('/events/ecert-verify/' . rawurlencode($inputCode));
            if ($sid !== '') {
                $target .= '?sid=' . rawurlencode($sid);
            }

            return redirect()->to($target);
        }

        $verifierReady = $this->verifierFromSession($request) !== null;
        $hasScanInUrl = trim((string) ($code ?: $request->query('sid', ''))) !== '';
        if (! $verifierReady && $hasScanInUrl) {
            return redirect()->to($this->verifyHome($request));
        }

        return $this->verifyView($request, $verifierReady ? $inputCode : '', null, null, [
            'student_number' => old('student_number', $verifierReady ? $sid : ''),
            'verifier_name' => old('verifier_name', ''),
            'verifier_email' => old('verifier_email', ''),
            'verifier_phone' => old('verifier_phone', ''),
            'verifier_organization' => old('verifier_organization', ''),
            'verifier_position' => old('verifier_position', ''),
            'verifier_reason' => old('verifier_reason', ''),
        ]);
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'verifier_email' => 'required|email|max:255',
        ], [
            'verifier_email.required' => 'Email address is required to send the OTP.',
            'verifier_email.email' => 'Enter a valid email address.',
        ]);

        $email = strtolower(trim((string) $request->input('verifier_email')));
        $lastSent = (int) $request->session()->get($this->sessionKey($request, 'ecert_otp_sent_at'), 0);
        if ($lastSent > 0 && (time() - $lastSent) < 60) {
            return redirect()->to($this->verifyHome($request))
                ->withInput($request->except('otp'))
                ->with('fail', 'Please wait a minute before requesting another OTP.');
        }

        $sends = (int) $request->session()->get($this->sessionKey($request, 'ecert_otp_sends'), 0);
        if ($sends >= 8) {
            return redirect()->to($this->verifyHome($request))
                ->withInput($request->except('otp'))
                ->with('fail', 'Too many OTP requests. Wait and try again later.');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $request->session()->put($this->sessionKey($request, 'ecert_otp'), [
            'email' => $email,
            'hash' => Hash::make($email.'|'.$code),
            'expires_at' => now()->addMinutes(10)->timestamp,
            'attempts' => 0,
        ]);
        $request->session()->forget($this->sessionKey($request, 'ecert_otp_ok'));
        $request->session()->put($this->sessionKey($request, 'ecert_otp_sent_at'), time());
        $request->session()->put($this->sessionKey($request, 'ecert_otp_sends'), $sends + 1);

        $name = trim((string) $request->input('verifier_name', ''));
        $greeting = $name !== '' ? e($name) : 'there';
        $body = '<p>Hello '.$greeting.',</p>'
            .'<p>Your certificate verification code is:</p>'
            .'<p style="font-size:28px;letter-spacing:4px;font-weight:bold;">'.$code.'</p>'
            .'<p>This code expires in 10 minutes. If you did not request it, you can ignore this email.</p>';

        try {
            $guest = (object) ['email' => $email, 'name' => $name !== '' ? $name : 'Verifier'];
            Mail::to($email)->send(new UserMail($guest, 'Your certificate verification code', $body));
        } catch (\Throwable $e) {
            $request->session()->forget($this->sessionKey($request, 'ecert_otp'));

            return redirect()->to($this->verifyHome($request))
                ->withInput($request->except('otp'))
                ->with('fail', 'The OTP email could not be sent. Check the email address and try again.');
        }

        return redirect()->to($this->verifyHome($request))
            ->withInput($request->except('otp'))
            ->with('success', 'OTP sent to '.$email.'. Enter the code, then submit your details.');
    }

    public function saveVerifier(Request $request)
    {
        $data = $request->validate([
            'verifier_name' => 'required|string|max:255',
            'verifier_email' => 'required|email|max:255',
            'verifier_phone' => 'required|string|max:80',
            'verifier_organization' => 'required|string|max:255',
            'verifier_position' => 'required|string|max:255',
            'verifier_reason' => 'required|string|max:500',
        ], [
            'verifier_name.required' => 'Your Name is required.',
            'verifier_email.required' => 'Email Address is required.',
            'verifier_phone.required' => 'Contact Number is required.',
            'verifier_organization.required' => 'Organization / Company Name is required.',
            'verifier_position.required' => 'Position is required.',
            'verifier_reason.required' => 'Reason for Certificate Verification is required.',
        ]);

        $email = strtolower(trim((string) $data['verifier_email']));
        $data['verifier_email'] = $email;
        if (! $this->otpMatchesEmail($request, $email)) {
            $otpError = $this->consumeOtp($request, $email, trim((string) $request->input('otp', '')));
            if ($otpError !== null) {
                return redirect()->to($this->verifyHome($request))
                    ->withInput($request->except('otp'))
                    ->withErrors(['otp' => $otpError]);
            }
        }

        $request->session()->put($this->sessionKey($request, 'ecert_otp_ok'), $email);
        $request->session()->forget($this->sessionKey($request, 'ecert_otp'));
        $request->session()->put($this->sessionKey($request, 'ecert_verifier'), $data);

        $idLabel = $this->isEventsVerify($request) ? 'Member ID' : 'Student ID';

        return redirect()->to($this->verifyHome($request))
            ->with('success', 'Details submitted. Enter the Certification Number and '.$idLabel.' to check the certificate.');
    }

    public function check(Request $request)
    {
        LmsCertificate::ensureTable();
        CertificateVerifyLog::ensureTable();

        $verifier = $this->verifierFromSession($request);
        if (! $verifier) {
            return redirect()->to($this->verifyHome($request))
                ->with('fail', 'Fill in your details, verify your email with the OTP, then submit before checking a certificate.');
        }

        $idLabel = $this->isEventsVerify($request) ? 'Member ID' : 'Student ID';
        $data = $request->validate([
            'student_number' => 'required|string|max:100',
            'code' => 'required|string|max:80',
        ], [
            'student_number.required' => 'Enter the '.$idLabel.'.',
            'code.required' => 'Enter the Certification ID.',
        ]);

        $inputCode = trim((string) $data['code']);
        $studentNumber = trim((string) $data['student_number']);
        $certificate = $this->matchCertificate($request, $inputCode, $studentNumber);

        if (! $certificate) {
            $result = 'not_found';
        } elseif ($certificate->isRevoked()) {
            $result = 'revoked';
        } else {
            $result = 'valid';
        }

        try {
            $ip = function_exists('visitor_client_ip')
                ? (visitor_client_ip($request) ?: (string) $request->ip())
                : (string) $request->ip();
            $place = function_exists('resolve_ip_location') ? resolve_ip_location($ip) : [];
            $row = [
                'certificate_code' => Str::limit($inputCode, 64, ''),
                'result' => $result,
                'ip' => substr((string) $ip, 0, 64),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
            ];
            if (Schema::hasColumn('certificate_verify_logs', 'ip_city')) {
                $row['ip_city'] = substr((string) ($place['city'] ?? ''), 0, 120) ?: null;
            }
            if (Schema::hasColumn('certificate_verify_logs', 'ip_country')) {
                $row['ip_country'] = substr((string) ($place['country'] ?? ''), 0, 120) ?: null;
            }
            $extra = array_merge($verifier, [
                'student_number' => $studentNumber,
            ]);
            foreach ($extra as $col => $value) {
                if (Schema::hasColumn('certificate_verify_logs', $col)) {
                    $row[$col] = $value;
                }
            }
            CertificateVerifyLog::query()->create($row);
        } catch (\Throwable $e) {
            // Logging must never break verify UX.
        }

        return $this->verifyView($request, $inputCode, $certificate, $result, array_merge($verifier, [
            'student_number' => $studentNumber,
        ]));
    }

    protected function verifyView(Request $request, string $code, $certificate, ?string $result, array $old)
    {
        $eventsVerify = $this->isEventsVerify($request);
        $copy = $eventsVerify
            ? $this->eventsVerifyCopy()
            : app(CertificateVerifyCopyService::class)->get();
        $verifierReady = $this->verifierFromSession($request) !== null;
        if ($verifierReady) {
            $sessionVerifier = $this->verifierFromSession($request);
            foreach ($sessionVerifier as $key => $value) {
                if (($old[$key] ?? '') === '') {
                    $old[$key] = $value;
                }
            }
            $scan = $request->session()->get($this->sessionKey($request, 'ecert_scan'), []);
            if ($code === '') {
                $code = trim((string) ($scan['code'] ?? ''));
            }
            if (trim((string) ($old['student_number'] ?? '')) === '') {
                $old['student_number'] = trim((string) ($scan['student_number'] ?? ''));
            }
        } else {
            $old['student_number'] = '';
            $code = '';
        }

        $cmsPage = null;
        try {
            $cmsPage = $eventsVerify ? null : Page::findVerifyCertificatePage();
            if ($cmsPage) {
                $cmsPage->load('sections');
                $cmsPage->setRelation(
                    'sections',
                    $cmsPage->sections->sortBy('order')->values()->map(function ($section) {
                        $decoded = is_string($section->data) ? json_decode($section->data, true) : $section->data;
                        $section->data = strip_waf_captcha_html(is_array($decoded) ? $decoded : []);
                        if (empty($section->section_type)) {
                            $section->section_type = $section->data['section_type'] ?? null;
                        }

                        return $section;
                    })
                );
            }
        } catch (\Throwable $e) {
            $cmsPage = null;
        }

        if (trim(strip_tags((string) ($copy['html'] ?? ''))) === '' && $cmsPage) {
            $parts = [];
            foreach ($cmsPage->sections ?? [] as $section) {
                $data = is_array($section->data ?? null) ? $section->data : [];
                $html = trim((string) ($data['description'] ?? $data['content'] ?? ''));
                if ($html !== '') {
                    $parts[] = $html;
                }
            }
            if ($parts !== []) {
                $copy['html'] = implode('', $parts);
            }
        }

        $otpEmail = strtolower(trim((string) ($old['verifier_email'] ?? '')));
        $otpVerified = $otpEmail !== '' && $this->otpMatchesEmail($request, $otpEmail);

        return view('certificates.verify', [
            'code' => $verifierReady ? $code : '',
            'certificate' => $verifierReady ? $certificate : null,
            'result' => $verifierReady ? $result : null,
            'old' => $old,
            'cmsPage' => $cmsPage,
            'copy' => $copy,
            'verifierReady' => $verifierReady,
            'otpVerified' => $otpVerified,
            'otpPending' => is_array($request->session()->get($this->sessionKey($request, 'ecert_otp'))),
            'eventsVerify' => $eventsVerify,
            'verifyBase' => $eventsVerify ? '/events/ecert-verify' : '/ecert-verify',
        ]);
    }

    protected function otpMatchesEmail(Request $request, string $email): bool
    {
        $ok = strtolower(trim((string) $request->session()->get($this->sessionKey($request, 'ecert_otp_ok'), '')));

        return $ok !== '' && hash_equals($ok, strtolower(trim($email)));
    }

    protected function consumeOtp(Request $request, string $email, string $otp): ?string
    {
        if ($otp === '') {
            return 'Enter the OTP sent to your email address.';
        }

        $payload = $request->session()->get($this->sessionKey($request, 'ecert_otp'));
        if (! is_array($payload) || trim((string) ($payload['hash'] ?? '')) === '') {
            return 'Send OTP to your email address first.';
        }

        $storedEmail = strtolower(trim((string) ($payload['email'] ?? '')));
        if ($storedEmail === '' || ! hash_equals($storedEmail, strtolower(trim($email)))) {
            return 'Send OTP to this email address first.';
        }

        if ((int) ($payload['expires_at'] ?? 0) < time()) {
            $request->session()->forget($this->sessionKey($request, 'ecert_otp'));

            return 'That OTP has expired. Send a new one.';
        }

        $attempts = (int) ($payload['attempts'] ?? 0);
        if ($attempts >= 8) {
            $request->session()->forget($this->sessionKey($request, 'ecert_otp'));

            return 'Too many incorrect OTP attempts. Send a new code.';
        }

        if (! Hash::check(strtolower(trim($email)).'|'.$otp, (string) $payload['hash'])) {
            $payload['attempts'] = $attempts + 1;
            $request->session()->put($this->sessionKey($request, 'ecert_otp'), $payload);

            return 'That OTP is not correct. Check the code and try again.';
        }

        return null;
    }

    protected function verifierFromSession(Request $request): ?array
    {
        $row = $request->session()->get($this->sessionKey($request, 'ecert_verifier'));
        if (! is_array($row)) {
            return null;
        }
        foreach (['verifier_name', 'verifier_email', 'verifier_phone', 'verifier_organization', 'verifier_position', 'verifier_reason'] as $key) {
            if (trim((string) ($row[$key] ?? '')) === '') {
                return null;
            }
        }

        $email = strtolower(trim((string) ($row['verifier_email'] ?? '')));
        if (! $this->otpMatchesEmail($request, $email)) {
            return null;
        }

        return $row;
    }

    protected function isEventsVerify(Request $request): bool
    {
        $path = strtolower(trim($request->path(), '/'));

        return $path === 'events/ecert-verify' || str_starts_with($path, 'events/ecert-verify/');
    }

    protected function verifyHome(Request $request): string
    {
        return url($this->isEventsVerify($request) ? '/events/ecert-verify' : '/ecert-verify');
    }

    protected function sessionKey(Request $request, string $name): string
    {
        return $this->isEventsVerify($request) ? 'events_' . $name : $name;
    }

    protected function eventsVerifyCopy(): array
    {
        return [
            'title' => 'Verify Certificate',
            'html' => '<p>To verify an event e-certificate, scan the QR code at the bottom of the document using your smartphone camera. Alternatively, visit the Berkeley Events e-Certificate Verification Portal and enter the member’s Certificate Reference Number and Member ID. You will be asked to provide your details and the reason for verification. Once your information and email address have been verified, you can proceed to verify the e-certificate.</p>'
                . '<p><b>Steps for Certificate Verification:</b></p>'
                . '<ol class="list-decimal list-inside">'
                . '<li>Fill in your information</li>'
                . '<li>Verify your email address with the OTP sent to your email address</li>'
                . '<li>Submit your details</li>'
                . '<li>Enter the Certification Number and Member ID</li>'
                . '<li>Check the Certificate details.</li>'
                . '</ol>',
        ];
    }

    protected function findByCode(Request $request, string $code): ?LmsCertificate
    {
        if ($this->isEventsVerify($request)) {
            return $this->findEventCertificate($code);
        }

        return $this->findSchoolCertificate($code);
    }

    protected function findSchoolCertificate(string $code): ?LmsCertificate
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        $codeNorm = $this->normId($code);
        $candidates = LmsCertificate::query()
            ->where('certificate_code', $code)
            ->orWhereRaw('LOWER(certificate_code) = ?', [strtolower($code)])
            ->get();

        return $candidates->first(function (LmsCertificate $cert) use ($codeNorm) {
            return $this->normId((string) $cert->certificate_code) === $codeNorm;
        });
    }

    protected function findEventCertificate(string $code): ?LmsCertificate
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        $codeNorm = $this->normId($code);

        if (class_exists(\App\Models\EventCertificate::class)) {
            \App\Models\EventCertificate::ensureTable();
            $eventCert = \App\Models\EventCertificate::query()
                ->where('certificate_code', $code)
                ->orWhereRaw('LOWER(certificate_code) = ?', [strtolower($code)])
                ->get()
                ->first(function ($cert) use ($codeNorm) {
                    return $this->normId((string) $cert->certificate_code) === $codeNorm;
                });
            if ($eventCert) {
                // Store a synthetic LMS-shaped object on request for verify views that expect LmsCertificate fields.
                $eventCert->loadMissing(['event', 'user', 'template']);
                $credits = ['total_hours' => '', 'cpd_credits' => '', 'cpe_credits' => ''];
                $event = $eventCert->event;
                if ($event && $event->starts_at && $event->ends_at && $event->ends_at->gt($event->starts_at) && function_exists('certificate_format_duration')) {
                    $minutes = (int) $event->starts_at->diffInMinutes($event->ends_at);
                    if ($minutes > 0) {
                        $calc = function_exists('certificate_credits_from_hours')
                            ? certificate_credits_from_hours(certificate_format_duration($minutes))
                            : null;
                        if (is_array($calc)) {
                            $credits = [
                                'total_hours' => (string) ($calc['total_hours'] ?? ''),
                                'cpd_credits' => (string) ($calc['cpd_credits'] ?? ''),
                                'cpe_credits' => (string) ($calc['cpe_credits'] ?? ''),
                            ];
                        }
                    }
                }
                $venueParts = [];
                if ($event) {
                    foreach ([$event->venue ?? '', $event->city ?? '', $event->country ?? ''] as $part) {
                        $part = trim((string) $part);
                        if ($part !== '' && ! in_array($part, $venueParts, true)) {
                            $venueParts[] = $part;
                        }
                    }
                }
                $eventDate = '';
                if ($event && $event->starts_at) {
                    $tz = $event->timezone ?: config('app.timezone');
                    $start = $event->starts_at->copy()->timezone($tz);
                    $eventDate = $start->format('d F Y');
                    if ($event->ends_at) {
                        $end = $event->ends_at->copy()->timezone($tz);
                        if (! $start->isSameDay($end)) {
                            $eventDate = $start->format('d F Y') . ' – ' . $end->format('d F Y');
                        }
                    }
                }
                $proxy = new LmsCertificate([
                    'certificate_code' => $eventCert->certificate_code,
                    'student_name' => $eventCert->recipient_name,
                    'course_title' => $eventCert->event_title,
                    'course_subtitle' => '',
                    'cpd_hours' => $credits['cpd_credits'],
                    'status' => $eventCert->status,
                    'qr_payload' => $eventCert->qr_payload,
                    'pdf_path' => $eventCert->pdf_path,
                    'issued_at' => $eventCert->issued_at,
                    'completion_date' => $eventCert->completion_date,
                    'student_number' => $eventCert->memberId(),
                ]);
                $proxy->id = $eventCert->id;
                $proxy->exists = true;
                $proxy->event_certificate = true;
                $proxy->award_title = trim((string) ($eventCert->award_title ?? ''));
                $proxy->award_line = trim((string) ($eventCert->award_line ?? ''));
                $proxy->total_hours = $credits['total_hours'];
                $proxy->cpe_credits = $credits['cpe_credits'];
                $proxy->event_type_label = $event ? $event->eventTypeLabel() : '';
                $proxy->event_date_label = $eventDate;
                $proxy->event_venue_label = implode(', ', $venueParts);

                return $proxy;
            }
        }

        return null;
    }

    protected function matchCertificate(Request $request, string $code, string $studentNumber): ?LmsCertificate
    {
        $codeNorm = $this->normId($code);
        $studentNorm = $this->normId($studentNumber);
        if ($codeNorm === '' || $studentNorm === '') {
            return null;
        }

        if ($this->isEventsVerify($request)) {
            $eventCert = $this->findEventCertificate($code);
            if ($eventCert && ! empty($eventCert->event_certificate)
                && $this->normId((string) $eventCert->certificate_code) === $codeNorm
                && $this->normId((string) $eventCert->student_number) === $studentNorm) {
                return $eventCert;
            }

            return null;
        }

        $candidates = LmsCertificate::query()
            ->where('certificate_code', $code)
            ->orWhereRaw('LOWER(certificate_code) = ?', [strtolower($code)])
            ->get();

        return $candidates->first(function (LmsCertificate $cert) use ($codeNorm, $studentNorm) {
            return $this->normId((string) $cert->certificate_code) === $codeNorm
                && $this->normId((string) $cert->student_number) === $studentNorm;
        });
    }

    protected function normId(string $value): string
    {
        return strtoupper((string) preg_replace('/[\s\-]+/', '', trim($value)));
    }
}
