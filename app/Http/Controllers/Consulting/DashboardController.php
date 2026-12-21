<?php

namespace App\Http\Controllers\Consulting;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\ConsultingRoleService;
use App\Services\PathSectionSetupService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __construct()
    {
        try {
            app(PathSectionSetupService::class)->ensureDefaults();
        } catch (\Throwable $e) {
            // CMS hub can be finished later; login session still works.
        }
        ConsultingRoleService::ensureRoles();
    }

    public function index()
    {
        return view('consulting.portal.dashboard', [
            'user' => Auth::user(),
        ]);
    }

    public function payments()
    {
        $payments = collect();
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'user_id')) {
            $payments = Payment::query()
                ->where('user_id', Auth::id())
                ->orderByDesc('id')
                ->limit(50)
                ->get();
        }

        return view('consulting.portal.payments', [
            'user' => Auth::user(),
            'payments' => $payments,
        ]);
    }
}
