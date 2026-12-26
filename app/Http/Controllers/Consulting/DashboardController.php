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
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'user_id') && Schema::hasColumn('payments', 'page_id')) {
            $lookup = \App\Models\Page::query()->get(['id', 'parent_id', 'url'])->keyBy('id');
            $payments = Payment::query()
                ->with('page')
                ->where('user_id', Auth::id())
                ->whereNotNull('page_id')
                ->orderByDesc('id')
                ->get()
                ->filter(function (Payment $payment) use ($lookup) {
                    $page = $payment->page ?: $lookup->get((int) $payment->page_id);

                    return $page && function_exists('cms_page_section')
                        && cms_page_section($page, $lookup) === 'consulting';
                })
                ->take(50)
                ->values();
        }

        return view('consulting.portal.payments', [
            'user' => Auth::user(),
            'payments' => $payments,
        ]);
    }
}
