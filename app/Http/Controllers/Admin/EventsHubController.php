<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SitePathBranding;
use App\Services\PathSectionSetupService;

class EventsHubController extends Controller
{
    /**
     * Events control-panel landing: create events, topics, registrations, speakers/users.
     */
    public function index(PathSectionSetupService $setup)
    {
        try {
            $setup->ensureDefaults();
        } catch (\Throwable $e) {
            // ignore — page still renders
        }

        $branding = null;
        if (SitePathBranding::ensureTable()) {
            $branding = SitePathBranding::query()
                ->where('path_prefix', 'events')
                ->first();
        }

        return view('admin.events.hub', compact('branding'));
    }
}
