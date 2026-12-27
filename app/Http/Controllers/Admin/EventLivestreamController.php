<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventLivestream;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class EventLivestreamController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventLivestream::ensureTable();
    }

    public function store(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        $data = $this->validated($request);
        $uploadedThumb = $this->storeThumbnailUpload($request);
        if ($uploadedThumb) {
            $data['thumbnail_url'] = $uploadedThumb;
        }
        $data['event_id'] = $event->id;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_public'] = $request->boolean('is_public', true);
        EventLivestream::query()->create($data);

        return back()->with('success', 'Livestream added.');
    }

    public function update(Request $request, string $eventId, string $id)
    {
        $row = EventLivestream::query()->where('event_id', $eventId)->findOrFail($id);
        $data = $this->validated($request);
        $uploadedThumb = $this->storeThumbnailUpload($request);
        if ($uploadedThumb) {
            $data['thumbnail_url'] = $uploadedThumb;
        } elseif (! $request->filled('thumbnail_url') && $this->isStoredThumbnail((string) $row->thumbnail_url)) {
            $data['thumbnail_url'] = $row->thumbnail_url;
        }
        $row->fill($data);
        $row->sort_order = (int) ($data['sort_order'] ?? 0);
        $row->is_public = $request->boolean('is_public');
        $row->save();

        return back()->with('success', 'Livestream updated.');
    }

    public function destroy(string $eventId, string $id)
    {
        EventLivestream::query()->where('event_id', $eventId)->where('id', $id)->delete();

        return back()->with('success', 'Livestream removed.');
    }

    private function validated(Request $request): array
    {
        EventLivestream::ensureColumns();
        $data = $request->validate([
            'platform' => 'required|in:youtube,linkedin,facebook',
            'title' => 'nullable|string|max:180',
            'source_url' => 'nullable|string|max:500',
            'embed_code' => 'nullable|string|max:5000',
            'thumbnail_url' => 'nullable|string|max:500',
            'thumbnail_file' => 'nullable|file|image|max:10240',
            'sort_order' => 'nullable|integer|min:0',
            'is_public' => 'nullable|boolean',
        ]);
        unset($data['thumbnail_file']);
        $data['title'] = trim((string) ($data['title'] ?? '')) ?: null;
        $data['thumbnail_url'] = trim((string) ($data['thumbnail_url'] ?? '')) ?: null;
        $data['source_url'] = trim((string) ($data['source_url'] ?? ''));
        $data['embed_code'] = trim((string) ($data['embed_code'] ?? ''));

        if ($data['source_url'] !== '' && str_contains($data['source_url'], '<iframe')) {
            if ($data['embed_code'] === '') {
                $data['embed_code'] = $data['source_url'];
            }
            $data['source_url'] = '';
        }

        $embedSrc = EventLivestream::srcFromEmbedHtml($data['embed_code']);
        if ($data['embed_code'] !== '' && ! $embedSrc) {
            throw ValidationException::withMessages([
                'embed_code' => 'Paste a valid https iframe embed code from YouTube, LinkedIn, Facebook, or Vimeo.',
            ]);
        }
        if ($data['source_url'] === '' && $embedSrc) {
            $data['source_url'] = $embedSrc;
        }
        if ($data['source_url'] === '' && $data['embed_code'] === '') {
            throw ValidationException::withMessages([
                'source_url' => 'Add a livestream link or embedded code.',
            ]);
        }
        if ($data['source_url'] !== '' && ! preg_match('#^https?://#i', $data['source_url']) && ! EventLivestream::youtubeIdFromText($data['source_url'])) {
            $data['source_url'] = 'https://' . ltrim($data['source_url'], '/');
        }

        if (! Schema::hasColumn('event_livestreams', 'embed_code')) {
            unset($data['embed_code']);
        } else {
            $data['embed_code'] = $data['embed_code'] !== '' ? $data['embed_code'] : null;
        }

        return $data;
    }

    private function storeThumbnailUpload(Request $request): ?string
    {
        if (! $request->hasFile('thumbnail_file')) {
            return null;
        }
        $file = $request->file('thumbnail_file');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            throw ValidationException::withMessages([
                'thumbnail_file' => 'Upload a JPG, PNG, GIF, or WebP thumbnail.',
            ]);
        }
        $name = 'event-livestream-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
        $dir = public_path('images/events/livestreams');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (function_exists('public_upload_move')) {
            public_upload_move($file, $dir, $name);
        } else {
            $file->move($dir, $name);
        }

        return 'images/events/livestreams/' . $name;
    }

    private function isStoredThumbnail(string $value): bool
    {
        $value = trim($value);

        return $value !== '' && ! preg_match('#^https?://#i', $value);
    }
}
