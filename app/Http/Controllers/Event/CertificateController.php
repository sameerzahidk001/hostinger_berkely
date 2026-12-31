<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\EventCertificate;
use App\Services\EventCertificateIssuerService;
use App\Services\EventSetupService;
use Illuminate\Support\Facades\Auth;

class CertificateController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventCertificate::ensureTable();
    }

    public function index()
    {
        $certificates = EventCertificate::query()
            ->with('event')
            ->where('user_id', Auth::id())
            ->orderByDesc('id')
            ->get();

        return view('events.portal.certificates', compact('certificates'));
    }

    public function download(string $id)
    {
        $cert = EventCertificate::query()
            ->where('user_id', Auth::id())
            ->findOrFail($id);
        try {
            $cert = app(EventCertificateIssuerService::class)->refreshPdf($cert);
        } catch (\Throwable $e) {
            // Fall back to any existing file.
        }
        $path = public_path((string) $cert->pdf_path);
        if (! is_file($path)) {
            return back()->with('fail', 'PDF not available.');
        }

        return response()->download($path, $cert->certificate_code . '.pdf');
    }
}
