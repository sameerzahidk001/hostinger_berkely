<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalNewsItem;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class NewsController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
        JournalNewsItem::ensureTable();
        JournalNewsItem::ensureColumns();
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
            'published_at' => now(),
            'published_timezone' => config('app.timezone', 'Asia/Dubai'),
        ]);

        return view('admin.journal.news.form', compact('row'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $published = $request->boolean('is_published');
        $payload = [
            'title' => $data['title'],
            'slug' => JournalNewsItem::uniqueSlug($data['title']),
            'type' => $data['type'],
            'body' => $data['body'] ?? '',
            'is_published' => $published,
            'published_at' => $this->publishedAtFromRequest($data),
        ];
        if (Schema::hasColumn('journal_news_items', 'published_timezone')) {
            $payload['published_timezone'] = $data['published_timezone'];
        }
        if (Schema::hasColumn('journal_news_items', 'banner_image')) {
            $payload['banner_image'] = $this->storeBannerImage($request);
        }
        JournalNewsItem::query()->create($payload);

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
        $row->published_at = $this->publishedAtFromRequest($data);
        if (Schema::hasColumn('journal_news_items', 'published_timezone')) {
            $row->published_timezone = $data['published_timezone'];
        }
        if (Schema::hasColumn('journal_news_items', 'banner_image')) {
            $uploaded = $this->storeBannerImage($request);
            if ($uploaded !== null) {
                $row->banner_image = $uploaded;
            }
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
        $data = $request->validate([
            'title' => 'required|string|max:220',
            'type' => 'required|in:news,event',
            'body' => 'nullable|string',
            'published_date' => 'required|date',
            'published_time' => 'required|date_format:H:i',
            'published_timezone' => 'required|timezone',
            'banner_image' => 'nullable|image|max:4096',
        ]);
        $data['published_timezone'] = in_array($data['published_timezone'], timezone_identifiers_list(), true)
            ? $data['published_timezone']
            : (string) config('app.timezone', 'Asia/Dubai');
        $plainBody = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) ($data['body'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        if (mb_strlen($plainBody) > 10000) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'body' => 'Body cannot be longer than 10000 characters.',
            ]);
        }

        return $data;
    }

    private function publishedAtFromRequest(array $data): ?Carbon
    {
        $timezone = $data['published_timezone'] ?? config('app.timezone', 'Asia/Dubai');

        return Carbon::parse($data['published_date'] . ' ' . $data['published_time'], $timezone)
            ->timezone(config('app.timezone', 'Asia/Dubai'));
    }

    private function storeBannerImage(Request $request): ?string
    {
        if (! $request->hasFile('banner_image')) {
            return null;
        }

        $file = $request->file('banner_image');
        $directory = public_path('uploads/journal-news');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $name = 'journal-news-' . time() . '-' . Str::lower(Str::random(6)) . '.' . $file->getClientOriginalExtension();
        $file->move($directory, $name);

        return 'uploads/journal-news/' . $name;
    }
}
