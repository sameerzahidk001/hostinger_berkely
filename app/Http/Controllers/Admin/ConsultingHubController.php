<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PathSectionSetupService;

class ConsultingHubController extends Controller
{
    public function index()
    {
        try {
            app(PathSectionSetupService::class)->ensureDefaults();
        } catch (\Throwable $e) {
            // Public consulting pages can already exist; the hub still opens.
        }

        return view('admin.consulting.hub');
    }
}
