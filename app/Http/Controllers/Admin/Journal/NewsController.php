<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalNewsItem;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
        JournalNewsItem::ensureTable();
    }

    public function index()
    {
        $rows = JournalNewsItem::query()->orderByDesc('published_at')->orderByDesc('id')->paginate(30);

        return view('admin.journal.news.index', compact('rows'));
    }

    public function create()
    {
        $row = new JournalNewsItem([
            'type' => 'news',
            'is_published' => false,
        ]);

        return view('admin.journal.news.form', compact('row'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $published = $request->boolean('is_published');
        JournalNewsItem::query()->create([
            'title' => $data['title'],
            'slug' => JournalNewsItem::uniqueSlug($data['title']),
            'type' => $data['type'],
            'body' => $data['body'] ?? '',
            'is_published' => $published,
            'published_at' => $published ? now() : null,
        ]);

        return redirect()->route('admin.journal.news.index')->with('success', 'Item added.');
    }

    public function edit(string $id)
    {
        $row = JournalNewsItem::query()->findOrFail($id);

        return view('admin.journal.news.form', compact('row'));
    }

    public function update(Request $request, string $id)
    {
        $row = JournalNewsItem::query()->findOrFail($id);
        $data = $this->validated($request);
        $published = $request->boolean('is_published');
        $row->title = $data['title'];
        $row->type = $data['type'];
        $row->body = $data['body'] ?? '';
        $row->slug = JournalNewsItem::uniqueSlug($data['title'], (int) $row->id);
        $row->is_published = $published;
        if ($published && ! $row->published_at) {
            $row->published_at = now();
        }
        if (! $published) {
            $row->published_at = null;
        }
        $row->save();

        return redirect()->route('admin.journal.news.index')->with('success', 'Item updated. Published items are listed on News & events.');
    }

    public function destroy(string $id)
    {
        JournalNewsItem::query()->where('id', $id)->delete();

        return redirect()->route('admin.journal.news.index')->with('success', 'Item deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:220',
            'type' => 'required|in:news,event',
            'body' => 'nullable|string',
        ]);
    }
}
