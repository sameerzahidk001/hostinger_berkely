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
            'sort_order' => 'nullable|integer|min:0',
            'is_public' => 'nullable|boolean',
        ]);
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
}
