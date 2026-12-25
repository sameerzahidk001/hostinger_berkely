<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalSubscriptionType;
use App\Models\JournalUserSubscription;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;

class SubscriptionTypeController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index()
    {
        $rows = JournalSubscriptionType::query()->orderBy('sort_order')->orderBy('name')->get();
        $requests = JournalUserSubscription::query()->with(['user', 'type'])->orderByDesc('id')->limit(40)->get();

        return view('admin.journal.subscriptions.index', compact('rows', 'requests'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'features' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:8',
            'duration_days' => 'nullable|integer|min:1',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['slug'] = JournalSubscriptionType::makeSlug($data['name']);
        $data['currency'] = strtoupper((string) ($data['currency'] ?: 'GBP'));
        $data['duration_days'] = $data['duration_days'] ?? 365;
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        JournalSubscriptionType::create($data);

        return back()->with('success', 'Subscription type added.');
    }

    public function update(Request $request, string $id)
    {
        $row = JournalSubscriptionType::query()->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'features' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:8',
            'duration_days' => 'nullable|integer|min:1',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $row->fill($data);
        $row->currency = strtoupper((string) ($data['currency'] ?: $row->currency ?: 'GBP'));
        $row->is_active = $request->boolean('is_active');
        $row->save();

        return back()->with('success', 'Subscription type updated.');
    }

    public function destroy(string $id)
    {
        JournalSubscriptionType::query()->findOrFail($id)->delete();

        return back()->with('success', 'Subscription type removed.');
    }

    public function activate(string $id)
    {
        $row = JournalUserSubscription::query()->findOrFail($id);
        $days = (int) optional($row->type)->duration_days ?: 365;
        $row->status = 'active';
        $row->starts_at = now();
        $row->ends_at = now()->addDays($days);
        $row->save();

        return back()->with('success', 'Subscription activated.');
    }
}
