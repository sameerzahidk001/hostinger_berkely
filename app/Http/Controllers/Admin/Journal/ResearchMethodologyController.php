<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalResearchMethodology;
use App\Models\JournalResearchMethodologyGroup;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ResearchMethodologyController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index()
    {
        $rows = JournalResearchMethodology::query()->with('group')->orderBy('sort_order')->orderBy('name')->get();
        $groups = JournalResearchMethodologyGroup::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.journal.methodologies.index', compact('rows', 'groups'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'group_id' => 'required|integer',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $payload = [
            'name' => $data['name'],
            'slug' => JournalResearchMethodology::makeSlug($data['name']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ];
        if (Schema::hasColumn('journal_research_methodologies', 'group_id')) {
            $payload['group_id'] = (int) $data['group_id'];
        }
        JournalResearchMethodology::query()->create($payload);

        return back()->with('success', 'Research methodology added.');
    }

    public function update(Request $request, string $id)
    {
        $row = JournalResearchMethodology::query()->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'group_id' => 'required|integer',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $row->name = $data['name'];
        if (Schema::hasColumn('journal_research_methodologies', 'group_id')) {
            $row->group_id = (int) $data['group_id'];
        }
        $row->sort_order = (int) ($data['sort_order'] ?? 0);
        $row->is_active = $request->boolean('is_active');
        $row->save();

        return back()->with('success', 'Research methodology updated.');
    }

    public function destroy(string $id)
    {
        JournalResearchMethodology::query()->findOrFail($id)->delete();

        return back()->with('success', 'Research methodology removed.');
    }
}
