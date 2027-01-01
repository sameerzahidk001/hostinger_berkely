<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CertificateTemplate;
use App\Models\Event;
use App\Models\EventApplication;
use App\Models\EventCertificate;
use App\Services\EventCertificateIssuerService;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class EventCertificateController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        CertificateTemplate::ensureTable();
        EventCertificate::ensureTable();
    }

    public function templates()
    {
        $templates = CertificateTemplate::query()->forEvents()->orderBy('name')->get();

        return view('admin.events.certificates.templates', compact('templates'));
    }

    public function createTemplate()
    {
        CertificateTemplate::ensureDefaultBackgroundFile();
        $defaults = CertificateTemplate::berkeleyDefaults();
        $defaults['module'] = 'events';
        $defaults['cert_type'] = 'Attendance';
        $defaults['name'] = 'Events — Certificate of Attendance';
        $defaults['is_default'] = false;
        $defaults['body_text'] = 'having attended and successfully completed the event programme, has been awarded this certificate for';

        return view('admin.events.certificates.template-form', [
            'template' => new CertificateTemplate($defaults),
            'mode' => 'create',
        ]);
    }

    public function storeTemplate(Request $request)
    {
        $data = $this->validatedTemplate($request);
        $data['module'] = 'events';
        $template = CertificateTemplate::query()->create($data);
        $this->storeImages($request, $template);

        return redirect()->route('admin.events.certificates.templates')
            ->with('success', 'Event certificate template created.');
    }

    public function editTemplate(string $id)
    {
        $template = CertificateTemplate::query()->forEvents()->findOrFail($id);

        return view('admin.events.certificates.template-form', [
            'template' => $template,
            'mode' => 'edit',
        ]);
    }

    public function updateTemplate(Request $request, string $id)
    {
        $template = CertificateTemplate::query()->forEvents()->findOrFail($id);
        $data = $this->validatedTemplate($request);
        $data['module'] = 'events';
        $template->fill($data)->save();
        $this->removeImages($request, $template);
        $this->storeImages($request, $template);

        return redirect()->route('admin.events.certificates.templates')
            ->with('success', 'Template updated.');
    }

    public function destroyTemplate(string $id)
    {
        $template = CertificateTemplate::query()->forEvents()->findOrFail($id);
        if (EventCertificate::query()->where('template_id', $template->id)->exists()) {
            return back()->with('fail', 'This template is used by issued certificates. Disable it instead of deleting it.');
        }
        $template->delete();

        return back()->with('success', 'Template deleted.');
    }

    public function previewTemplateImage(string $id, string $slot)
    {
        $template = CertificateTemplate::query()->forEvents()->findOrFail($id);
        if ($slot === 'background') {
            $rel = $template->uploadedImagePath('background');
            $abs = $template->absolutePublicFile($rel);
            if ($abs) {
                return response()->file($abs);
            }
        }

        return app(CertificateTemplateController::class)->previewImage((int) $id, $slot);
    }

    public function index(Request $request)
    {
        $eventId = (int) $request->query('event_id', 0);
        $rows = EventCertificate::query()
            ->with(['event', 'user', 'template'])
            ->when($eventId > 0, fn ($q) => $q->where('event_id', $eventId))
            ->orderByDesc('id')
            ->paginate(40)
            ->withQueryString();
        $events = Event::query()->orderByDesc('starts_at')->get(['id', 'title']);

        return view('admin.events.certificates.index', compact('rows', 'events', 'eventId'));
    }

    public function create(Request $request)
    {
        $eventId = (int) $request->query('event_id', 0);
        $templates = CertificateTemplate::query()->forEvents()->where('is_active', true)->orderBy('name')->get();
        $events = Event::query()->orderByDesc('starts_at')->get(['id', 'title']);
        $applications = EventApplication::query()
            ->with(['event', 'user'])
            ->where('status', 'approved')
            ->when($eventId > 0, fn ($q) => $q->where('event_id', $eventId))
            ->orderByDesc('id')
            ->limit(500)
            ->get()
            ->filter(fn (EventApplication $a) => app(EventCertificateIssuerService::class)->isEligible($a))
            ->values();

        return view('admin.events.certificates.issue', compact('templates', 'applications', 'events', 'eventId'));
    }

    public function verifyLogs(Request $request)
    {
        \App\Models\CertificateVerifyLog::ensureTable();
        $q = \App\Models\CertificateVerifyLog::query()->where('certificate_code', 'like', EventCertificate::CODE_PREFIX . '%');
        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $q->where('certificate_code', 'like', '%' . $s . '%');
        }
        if ($request->filled('result')) {
            $q->where('result', $request->input('result'));
        }
        $rows = $q->orderByDesc('id')->paginate(40)->withQueryString();

        return view('admin.events.certificates.verify-logs', [
            'rows' => $rows,
            'filters' => [
                'search' => (string) $request->input('search', ''),
                'result' => (string) $request->input('result', ''),
            ],
        ]);
    }

    public function store(Request $request, EventCertificateIssuerService $issuer)
    {
        $data = $request->validate([
            'event_application_id' => 'required|integer|exists:event_applications,id',
            'template_id' => 'required|integer|exists:certificate_templates,id',
            'cert_type' => 'nullable|string|max:80',
            'award_title' => 'nullable|string|max:255',
            'award_line' => 'nullable|string|max:255',
            'send_email' => 'nullable|boolean',
        ]);
        $application = EventApplication::query()->with(['event', 'user'])->findOrFail($data['event_application_id']);
        $template = CertificateTemplate::query()->forEvents()->findOrFail($data['template_id']);
        $cert = $issuer->issueFromApplication(
            $application,
            $template,
            $data['cert_type'] ?? $template->cert_type,
            $request->boolean('send_email'),
            $data['award_title'] ?? null,
            $data['award_line'] ?? null
        );

        return redirect()->route('admin.events.certificates.index')
            ->with('success', 'Certificate issued: ' . $cert->certificate_code);
    }

    public function download(string $id)
    {
        $cert = $this->refreshedCertificate($id);
        $path = public_path((string) $cert->pdf_path);
        if (! is_file($path)) {
            return back()->with('fail', 'PDF not available.');
        }

        return response()->download($path, $cert->certificate_code . '.pdf');
    }

    public function preview(string $id)
    {
        $cert = $this->refreshedCertificate($id);
        $path = public_path((string) $cert->pdf_path);
        if (! is_file($path)) {
            return back()->with('fail', 'PDF not available.');
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $cert->certificate_code . '.pdf"',
        ]);
    }

    public function edit(string $id)
    {
        $cert = EventCertificate::query()->with(['event', 'user', 'template'])->findOrFail($id);
        $templates = CertificateTemplate::query()->forEvents()->orderBy('name')->get();

        return view('admin.events.certificates.edit', compact('cert', 'templates'));
    }

    public function update(Request $request, string $id)
    {
        $cert = EventCertificate::query()->findOrFail($id);
        $data = $request->validate([
            'event_title' => 'required|string|max:255',
            'award_title' => 'nullable|string|max:255',
            'award_line' => 'nullable|string|max:255',
            'cert_type' => 'nullable|string|max:80',
            'template_id' => 'required|integer|exists:certificate_templates,id',
            'completion_date' => 'nullable|date',
        ]);
        CertificateTemplate::query()->forEvents()->findOrFail($data['template_id']);
        $cert->event_title = trim((string) $data['event_title']);
        $cert->cert_type = trim((string) ($data['cert_type'] ?? '')) ?: $cert->cert_type;
        $cert->template_id = (int) $data['template_id'];
        if (! empty($data['completion_date'])) {
            $cert->completion_date = $data['completion_date'];
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_certificates', 'award_title')) {
            $cert->award_title = trim((string) ($data['award_title'] ?? '')) ?: null;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('event_certificates', 'award_line')) {
            $cert->award_line = trim((string) ($data['award_line'] ?? '')) ?: null;
        }
        $cert->save();
        app(EventCertificateIssuerService::class)->refreshPdf($cert->fresh(['template', 'event', 'user']));

        return redirect()->route('admin.events.certificates.index')
            ->with('success', 'Certificate updated: ' . $cert->certificate_code);
    }

    public function email(string $id)
    {
        $cert = EventCertificate::query()->with(['user', 'template'])->findOrFail($id);
        $error = app(EventCertificateIssuerService::class)->emailCertificate($cert);
        if ($error) {
            return back()->with('fail', $error);
        }

        return back()->with('success', 'Certificate emailed to the recipient.');
    }

    private function refreshedCertificate(string $id): EventCertificate
    {
        $cert = EventCertificate::query()->findOrFail($id);
        try {
            $cert = app(EventCertificateIssuerService::class)->refreshPdf($cert);
        } catch (\Throwable $e) {
            // Fall back to any existing file.
        }

        return $cert;
    }

    private function validatedTemplate(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'cert_type' => 'nullable|string|max:80',
            'heading_line' => 'nullable|string|max:255',
            'certify_line' => 'nullable|string|max:255',
            'body_text' => 'nullable|string|max:2000',
            'school_name' => 'nullable|string|max:255',
            'orientation' => 'required|in:landscape,portrait',
            'primary_color' => 'nullable|string|max:20',
            'accent_color' => 'nullable|string|max:20',
            'signer_left_name' => 'nullable|string|max:255',
            'signer_left_title' => 'nullable|string|max:255',
            'signer_right_name' => 'nullable|string|max:255',
            'signer_right_title' => 'nullable|string|max:255',
            'footer_org_line' => 'nullable|string|max:500',
            'footer_email' => 'nullable|string|max:255',
            'footer_website' => 'nullable|string|max:255',
            'verify_heading' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'background_image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
            'logo_image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:500',
            'seal_image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:500',
        ]);
        if (! \Illuminate\Support\Facades\Schema::hasColumn('certificate_templates', 'certify_line')) {
            unset($data['certify_line']);
        }
        unset($data['background_image'], $data['logo_image'], $data['seal_image']);
        $data['is_active'] = $request->boolean('is_active');
        $data['is_default'] = false;
        $data['eyebrow'] = 'CERTIFICATE';
        $data['title'] = 'OF COMPLETION';
        $data['cert_type'] = trim((string) ($data['cert_type'] ?? '')) ?: 'Attendance';

        return $data;
    }

    private function removeImages(Request $request, CertificateTemplate $template): void
    {
        $map = [
            'remove_background_image' => 'background_path',
            'remove_logo_image' => 'logo_path',
            'remove_seal_image' => 'seal_path',
        ];
        $changed = false;
        foreach ($map as $input => $column) {
            if (! $request->boolean($input)) {
                continue;
            }
            $path = trim((string) $template->{$column});
            if ($path !== '' && ! str_contains($path, 'certificates/assets/')) {
                $abs = public_path(ltrim(str_replace('\\', '/', $path), '/'));
                if (is_file($abs)) {
                    File::delete($abs);
                }
            }
            $template->{$column} = $column === 'background_path' ? CertificateTemplate::DEFAULT_BG : null;
            $changed = true;
        }
        if ($changed) {
            $template->save();
        }
    }

    private function storeImages(Request $request, CertificateTemplate $template): void
    {
        $map = [
            'background_image' => 'background_path',
            'logo_image' => 'logo_path',
            'seal_image' => 'seal_path',
        ];
        $dirRel = 'certificates/templates/' . $template->id;
        $dirAbs = public_path($dirRel);
        if (! File::isDirectory($dirAbs)) {
            File::makeDirectory($dirAbs, 0755, true);
        }

        $changed = false;
        foreach ($map as $input => $column) {
            $file = $request->file($input);
            if (! $file) {
                continue;
            }
            $ext = strtolower((string) $file->getClientOriginalExtension() ?: 'png');
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'png';
            }
            $tmpName = $column . '-' . Str::random(6) . '-src.' . $ext;
            $file->move($dirAbs, $tmpName);
            $tmpAbs = $dirAbs . DIRECTORY_SEPARATOR . $tmpName;
            if ($column === 'background_path') {
                $name = $column . '-' . Str::random(6) . '.jpg';
                $destAbs = $dirAbs . DIRECTORY_SEPARATOR . $name;
                if (! $this->writeCertificateJpeg($tmpAbs, $destAbs)) {
                    $name = $column . '-' . Str::random(6) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
                    $destAbs = $dirAbs . DIRECTORY_SEPARATOR . $name;
                    File::move($tmpAbs, $destAbs);
                } elseif (is_file($tmpAbs)) {
                    File::delete($tmpAbs);
                }
            } else {
                $name = $column . '-' . Str::random(6) . '.png';
                $destAbs = $dirAbs . DIRECTORY_SEPARATOR . $name;
                $wrote = \App\Services\CertificateIssuerService::writeTransparentPng($tmpAbs, $destAbs);
                if ($wrote && is_file($tmpAbs) && realpath($tmpAbs) !== realpath($destAbs)) {
                    File::delete($tmpAbs);
                }
                if (! $wrote) {
                    $name = $tmpName;
                }
            }
            $template->{$column} = $dirRel . '/' . $name;
            $changed = true;
        }
        if ($changed) {
            $template->save();
        }
    }

    private function writeCertificateJpeg(string $source, string $dest): bool
    {
        if (! function_exists('imagejpeg')) {
            return false;
        }
        $raw = @file_get_contents($source);
        $src = is_string($raw) && $raw !== '' ? @imagecreatefromstring($raw) : false;
        if (! $src && function_exists('imagecreatefromwebp') && str_ends_with(strtolower($source), '.webp')) {
            $src = @imagecreatefromwebp($source);
        }
        if (! $src) {
            return false;
        }
        $width = imagesx($src);
        $height = imagesy($src);
        $flat = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($flat, 255, 255, 255);
        imagefilledrectangle($flat, 0, 0, $width, $height, $white);
        imagecopy($flat, $src, 0, 0, 0, 0, $width, $height);
        $ok = imagejpeg($flat, $dest, 90);
        imagedestroy($src);
        imagedestroy($flat);

        return $ok && is_file($dest) && filesize($dest) > 32;
    }
}
