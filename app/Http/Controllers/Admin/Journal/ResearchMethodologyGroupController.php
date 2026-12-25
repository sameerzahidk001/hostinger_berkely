<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalResearchMethodology;
use App\Models\JournalResearchMethodologyGroup;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;

class ResearchMethodologyGroupController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index()
    {
        $rows = JournalResearchMethodologyGroup::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.journal.methodology-groups.index', compact('rows'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        JournalResearchMethodologyGroup::query()->create([
            'name' => $data['name'],
            'slug' => JournalResearchMethodologyGroup::makeSlug($data['name']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Research methodology group added.');
    }

    public function update(Request $request, string $id)
    {
        $row = JournalResearchMethodologyGroup::query()->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $row->name = $data['name'];
        $row->sort_order = (int) ($data['sort_order'] ?? 0);
        $row->is_active = $request->boolean('is_active');
        $row->save();

        return back()->with('success', 'Research methodology group updated.');
    }

    public function destroy(string $id)
    {
        $row = JournalResearchMethodologyGroup::query()->findOrFail($id);
        if (JournalResearchMethodology::query()->where('group_id', $row->id)->exists()) {
            return back()->with('success', 'Move or delete the methodologies in this group first.');
        }
        $row->delete();

        return back()->with('success', 'Research methodology group removed.');
    }
}
