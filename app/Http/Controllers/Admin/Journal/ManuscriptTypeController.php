<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalManuscriptType;
use App\Models\JournalResearchMethodology;
use App\Models\JournalResearchMethodologyGroup;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ManuscriptTypeController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index()
    {
        $rows = JournalManuscriptType::query()->orderBy('sort_order')->orderBy('name')->get();
        $groups = class_exists(JournalResearchMethodologyGroup::class) && JournalResearchMethodologyGroup::ensureTable()
            ? JournalResearchMethodologyGroup::query()->orderBy('sort_order')->orderBy('name')->get()
            : collect();
        $methodologies = class_exists(JournalResearchMethodology::class) && JournalResearchMethodology::ensureTable()
            ? JournalResearchMethodology::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
            : collect();

        return view('admin.journal.manuscript-types.index', compact('rows', 'groups', 'methodologies'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'methodology_ids' => 'nullable|array',
            'methodology_ids.*' => 'integer',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $payload = [
            'name' => $data['name'],
            'slug' => JournalManuscriptType::makeSlug($data['name']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ];
        if (Schema::hasColumn('journal_manuscript_types', 'methodology_ids')) {
            $payload['methodology_ids'] = array_values(array_map('intval', $data['methodology_ids'] ?? []));
        }
        JournalManuscriptType::query()->create($payload);

        return back()->with('success', 'Manuscript type added.');
    }

    public function update(Request $request, string $id)
    {
        $row = JournalManuscriptType::query()->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'methodology_ids' => 'nullable|array',
            'methodology_ids.*' => 'integer',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $row->name = $data['name'];
        $row->sort_order = (int) ($data['sort_order'] ?? 0);
        $row->is_active = $request->boolean('is_active');
        if (Schema::hasColumn('journal_manuscript_types', 'methodology_ids')) {
            $row->methodology_ids = array_values(array_map('intval', $data['methodology_ids'] ?? []));
        }
        $row->save();

        return back()->with('success', 'Manuscript type updated.');
    }

    public function destroy(string $id)
    {
        JournalManuscriptType::query()->findOrFail($id)->delete();

        return back()->with('success', 'Manuscript type removed.');
    }
}
