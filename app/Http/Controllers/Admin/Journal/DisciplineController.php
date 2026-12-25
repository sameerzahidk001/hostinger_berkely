<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalDiscipline;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;

class DisciplineController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index()
    {
        $rows = JournalDiscipline::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.journal.disciplines.index', compact('rows'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['slug'] = JournalDiscipline::makeSlug($data['name']);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        JournalDiscipline::create($data);

        return back()->with('success', 'Discipline added.');
    }

    public function update(Request $request, string $id)
    {
        $row = JournalDiscipline::query()->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $row->fill($data);
        $row->is_active = $request->boolean('is_active');
        $row->save();

        return back()->with('success', 'Discipline updated.');
    }

    public function destroy(string $id)
    {
        JournalDiscipline::query()->findOrFail($id)->delete();

        return back()->with('success', 'Discipline removed.');
    }
}
