<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalManuscriptType;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;

class ManuscriptTypeController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index()
    {
        $rows = JournalManuscriptType::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.journal.manuscript-types.index', compact('rows'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        JournalManuscriptType::query()->create([
            'name' => $data['name'],
            'slug' => JournalManuscriptType::makeSlug($data['name']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Manuscript type added.');
    }

    public function update(Request $request, string $id)
    {
        $row = JournalManuscriptType::query()->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $row->name = $data['name'];
        $row->sort_order = (int) ($data['sort_order'] ?? 0);
        $row->is_active = $request->boolean('is_active');
        $row->save();

        return back()->with('success', 'Manuscript type updated.');
    }

    public function destroy(string $id)
    {
        JournalManuscriptType::query()->findOrFail($id)->delete();

        return back()->with('success', 'Manuscript type removed.');
    }
}
