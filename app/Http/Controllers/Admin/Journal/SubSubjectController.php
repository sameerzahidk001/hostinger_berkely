<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalSubject;
use App\Models\JournalSubSubject;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;

class SubSubjectController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index()
    {
        $rows = JournalSubSubject::query()->with('subject.discipline')->orderBy('sort_order')->orderBy('name')->get();
        $subjects = JournalSubject::query()->with('discipline')->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.journal.sub-subjects.index', compact('rows', 'subjects'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'subject_id' => 'required|integer',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        JournalSubSubject::query()->create([
            'name' => $data['name'],
            'slug' => JournalSubSubject::makeSlug($data['name']),
            'subject_id' => (int) $data['subject_id'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Sub-subject added.');
    }

    public function update(Request $request, string $id)
    {
        $row = JournalSubSubject::query()->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'subject_id' => 'required|integer',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $row->name = $data['name'];
        $row->subject_id = (int) $data['subject_id'];
        $row->sort_order = (int) ($data['sort_order'] ?? 0);
        $row->is_active = $request->boolean('is_active');
        $row->save();

        return back()->with('success', 'Sub-subject updated.');
    }

    public function destroy(string $id)
    {
        JournalSubSubject::query()->findOrFail($id)->delete();

        return back()->with('success', 'Sub-subject removed.');
    }
}
