<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\JournalSubscriptionType;
use App\Models\JournalUserSubscription;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubscriptionTypeController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index()
    {
        $rows = JournalSubscriptionType::query()->orderBy('sort_order')->orderBy('name')->get();
        $subscriptions = JournalUserSubscription::query()->with(['user', 'type'])->orderByDesc('id')->limit(40)->get();

        return view('admin.journal.subscriptions.index', compact('rows', 'subscriptions'));
    }

    public function create()
    {
        $row = new JournalSubscriptionType([
            'price' => 250,
            'currency' => 'GBP',
            'duration_days' => 365,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        return view('admin.journal.subscriptions.form', compact('row'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = JournalSubscriptionType::makeSlug($data['name']);
        $data['is_active'] = $request->boolean('is_active', true);
        JournalSubscriptionType::create($data);

        return redirect()->route('admin.journal.subscriptions.index')->with('success', 'Subscription type added.');
    }

    public function edit(string $id)
    {
        $row = JournalSubscriptionType::query()->findOrFail($id);

        return view('admin.journal.subscriptions.form', compact('row'));
    }

    public function update(Request $request, string $id)
    {
        $row = JournalSubscriptionType::query()->findOrFail($id);
        $data = $this->validated($request);
        $row->fill($data);
        $row->is_active = $request->boolean('is_active');
        $row->save();

        return redirect()->route('admin.journal.subscriptions.index')->with('success', 'Subscription type updated.');
    }

    public function destroy(string $id)
    {
        JournalSubscriptionType::query()->findOrFail($id)->delete();

        return redirect()->route('admin.journal.subscriptions.index')->with('success', 'Subscription type removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'features' => 'nullable|string',
            'price' => 'nullable|numeric|min:0',
            'currency' => ['required', 'string', Rule::in(Event::CURRENCIES)],
            'duration_days' => 'nullable|integer|min:1',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['currency'] = strtoupper((string) $data['currency']);
        $data['duration_days'] = $data['duration_days'] ?? 365;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['price'] = $data['price'] ?? 0;

        return $data;
    }
}
