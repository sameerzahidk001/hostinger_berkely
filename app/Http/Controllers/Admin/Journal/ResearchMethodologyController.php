<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalManuscriptType;
use App\Models\JournalResearchMethodology;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;

class ResearchMethodologyController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index()
    {
        $rows = JournalResearchMethodology::query()->orderBy('sort_order')->orderBy('name')->get();
        $types = JournalManuscriptType::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.journal.methodologies.index', compact('rows', 'types'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'manuscript_type_ids' => 'nullable|array',
            'manuscript_type_ids.*' => 'integer',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        JournalResearchMethodology::query()->create([
            'name' => $data['name'],
            'slug' => JournalResearchMethodology::makeSlug($data['name']),
            'manuscript_type_ids' => array_values(array_map('intval', $data['manuscript_type_ids'] ?? [])),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Research methodology added.');
    }

    public function update(Request $request, string $id)
    {
        $row = JournalResearchMethodology::query()->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'manuscript_type_ids' => 'nullable|array',
            'manuscript_type_ids.*' => 'integer',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $row->name = $data['name'];
        $row->manuscript_type_ids = array_values(array_map('intval', $data['manuscript_type_ids'] ?? []));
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
