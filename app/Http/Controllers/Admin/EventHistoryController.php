<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Services\EventSetupService;
use App\Services\UserActivityLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class EventHistoryController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function index(Request $request, UserActivityLogService $logs)
    {
        $seeAll = true;

        if (! $logs->tableExists()) {
            $activities = new LengthAwarePaginator([], 0, 20, 1, ['path' => $request->url()]);
            $filterUsers = collect();

            return view('admin.events.history', compact('activities', 'seeAll', 'filterUsers'));
        }

        $query = UserActivityLog::query()
            ->with(['user', 'admin'])
            ->orderByDesc('created_at');

        $logs->constrainToEvents($query);

        if ($request->filled('user_id')) {
            $uid = (int) $request->input('user_id');
            $query->where(function ($q) use ($uid) {
                $q->where('user_id', $uid)->orWhere('admin_id', $uid);
            });
        }

        if ($request->filled('date_from')) {
            $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
        }
        if ($request->filled('date_to')) {
            $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
        }

        $activities = $query->paginate(20)->withQueryString();
        $filterUsers = User::query()->orderBy('name')->limit(500)->get(['id', 'name', 'email']);

        return view('admin.events.history', compact('activities', 'seeAll', 'filterUsers'));
    }
}
