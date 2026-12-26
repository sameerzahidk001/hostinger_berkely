<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\JournalPublishingPackage;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PublishingPackageController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index()
    {
        $rows = JournalPublishingPackage::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.journal.publishing-packages.index', compact('rows'));
    }

    public function create()
    {
        $row = new JournalPublishingPackage([
            'pace' => 'slow',
            'publishing_days' => 14,
            'target_review_min' => 7,
            'target_review_max' => 14,
            'target_review_unit' => 'days',
            'processing_fee' => 0,
            'publishing_fee' => 0,
            'currency' => 'GBP',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        return view('admin.journal.publishing-packages.form', compact('row'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = JournalPublishingPackage::makeSlug($data['name']);
        $data['is_active'] = $request->boolean('is_active', true);
        JournalPublishingPackage::create($data);

        return redirect()->route('admin.journal.publishing-packages.index')->with('success', 'Publishing package added.');
    }

    public function edit(string $id)
    {
        $row = JournalPublishingPackage::query()->findOrFail($id);

        return view('admin.journal.publishing-packages.form', compact('row'));
    }

    public function update(Request $request, string $id)
    {
        $row = JournalPublishingPackage::query()->findOrFail($id);
        $data = $this->validated($request);
        $row->fill($data);
        $row->is_active = $request->boolean('is_active');
        $row->save();

        return redirect()->route('admin.journal.publishing-packages.index')->with('success', 'Publishing package updated.');
    }

    public function destroy(string $id)
    {
        JournalPublishingPackage::query()->findOrFail($id)->delete();

        return redirect()->route('admin.journal.publishing-packages.index')->with('success', 'Publishing package removed.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'pace' => 'required|in:slow,fast',
            'target_review_min' => 'required|integer|min:1',
            'target_review_max' => 'required|integer|min:1|gte:target_review_min',
            'target_review_unit' => 'required|in:days,weeks,months,years',
            'processing_fee' => 'nullable|numeric|min:0',
            'publishing_fee' => 'nullable|numeric|min:0',
            'currency' => ['required', 'string', Rule::in(Event::CURRENCIES)],
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['currency'] = strtoupper((string) $data['currency']);
        $data['processing_fee'] = $data['processing_fee'] ?? 0;
        $data['publishing_fee'] = $data['publishing_fee'] ?? 0;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['publishing_days'] = (int) $data['target_review_max'];
        $data['target_review_unit'] = strtolower((string) $data['target_review_unit']);
        if (! \Illuminate\Support\Facades\Schema::hasColumn('journal_publishing_packages', 'target_review_unit')) {
            unset($data['target_review_unit']);
        }

        return $data;
    }
}
