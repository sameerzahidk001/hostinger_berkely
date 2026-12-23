<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventTopic;
use App\Services\EventSetupService;
use Illuminate\Http\Request;

class EventTopicController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function index()
    {
        $rows = EventTopic::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.events.topics', compact('rows'));
    }

    public function create()
    {
        return view('admin.events.topic-form', ['row' => new EventTopic(['is_active' => true, 'sort_order' => 0])]);
    }

    public function edit(string $id)
    {
        $row = EventTopic::query()->findOrFail($id);

        return view('admin.events.topic-form', compact('row'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'description' => 'nullable|string|max:5000',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        EventTopic::query()->create([
            'name' => $data['name'],
            'slug' => EventTopic::makeSlug($data['name']),
            'description' => $data['description'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.events.topics.index')->with('success', 'Topic added.');
    }

    public function update(Request $request, string $id)
    {
        $row = EventTopic::query()->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:180',
            'description' => 'nullable|string|max:5000',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $row->name = $data['name'];
        $row->description = $data['description'] ?? null;
        $row->sort_order = (int) ($data['sort_order'] ?? 0);
        $row->is_active = $request->boolean('is_active');
        if ($row->isDirty('name') || ! filled($row->slug)) {
            $row->slug = EventTopic::makeSlug($data['name'], (int) $row->id);
        }
        $row->save();

        return redirect()->route('admin.events.topics.index')->with('success', 'Topic updated.');
    }

    public function destroy(string $id)
    {
        $row = EventTopic::query()->findOrFail($id);
        $row->events()->detach();
        $row->delete();

        return redirect()->route('admin.events.topics.index')->with('success', 'Topic removed.');
    }
}
