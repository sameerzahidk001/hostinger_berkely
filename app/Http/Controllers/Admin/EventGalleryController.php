<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventGalleryItem;
use App\Models\EventGallerySection;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class EventGalleryController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function storeSection(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        EventGallerySection::ensureTable();
        $data = $request->validate([
            'heading' => 'required|string|max:180',
            'section_type' => 'required|in:media,photos',
            'display_style' => 'nullable|in:grid,strip,featured',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $data['event_id'] = $event->id;
        $data['display_style'] = $data['section_type'] === 'photos'
            ? ($data['display_style'] ?? 'grid')
            : 'grid';
        $data['sort_order'] = (int) ($data['sort_order'] ?? $this->nextSectionSort((int) $event->id));
        $data['is_public'] = $request->boolean('is_public', true);
        EventGallerySection::query()->create($data);

        return $this->galleryBack($eventId, 'Gallery section added.');
    }

    public function updateSection(Request $request, string $eventId, string $id)
    {
        $row = EventGallerySection::query()->where('event_id', $eventId)->findOrFail($id);
        $data = $request->validate([
            'heading' => 'required|string|max:180',
            'section_type' => 'required|in:media,photos',
            'display_style' => 'nullable|in:grid,strip,featured',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $row->heading = $data['heading'];
        $row->section_type = $data['section_type'];
        $row->display_style = $row->section_type === 'photos'
            ? ($data['display_style'] ?? 'grid')
            : 'grid';
        $row->sort_order = (int) ($data['sort_order'] ?? 0);
        $row->is_public = $request->boolean('is_public');
        $row->save();

        return $this->galleryBack($eventId, 'Gallery section updated.');
    }

    public function destroySection(string $eventId, string $id)
    {
        $row = EventGallerySection::query()->where('event_id', $eventId)->findOrFail($id);
        EventGalleryItem::query()->where('event_id', $eventId)->where('section_id', $row->id)->delete();
        $row->delete();

        return $this->galleryBack($eventId, 'Gallery section removed.');
    }

    public function store(Request $request, string $eventId)
    {
        $event = Event::query()->findOrFail($eventId);
        EventGalleryItem::ensureTable();
        $section = $this->sectionForEvent($eventId, $request->input('section_id'));
        $isPhotos = $section && $section->isPhotos();

        if ($isPhotos) {
            $added = $this->storePhotoBatch($request, $event, $section);
            if ($added < 1) {
                return $this->galleryBack($eventId, 'Add at least one picture by upload or Zoho Drive URL.', 'error');
            }

            return $this->galleryBack($eventId, $added === 1 ? 'Picture added.' : $added . ' pictures added.');
        }

        $data = $this->validatedMedia($request, false);
        $filePath = $this->storeUploadedFile($request, 'media_file');
        $sourceUrl = trim((string) ($data['source_url'] ?? ''));
        if ($filePath === null && $sourceUrl === '') {
            return $this->galleryBack($eventId, 'Upload a picture or video, or paste a Zoho Drive / YouTube URL.', 'error');
        }

        $payload = $this->itemPayload($request, $event, $section, $data, $filePath, $sourceUrl);
        $uploadedThumb = $this->storeUploadedFile($request, 'thumbnail_file');
        if ($uploadedThumb) {
            $payload['thumbnail_url'] = $uploadedThumb;
        }
        EventGalleryItem::query()->create($payload);

        return $this->galleryBack($eventId, 'Gallery item added.');
    }

    public function update(Request $request, string $eventId, string $id)
    {
        $row = EventGalleryItem::query()->where('event_id', $eventId)->findOrFail($id);
        EventGalleryItem::ensureTable();
        $section = $this->sectionForEvent($eventId, $request->input('section_id', $row->section_id));
        $isPhotos = ($section && $section->isPhotos()) || $row->media_type === 'image' && $section && $section->isPhotos();

        if ($section && $section->isPhotos()) {
            $data = $request->validate([
                'title' => 'nullable|string|max:180',
                'source_url' => 'nullable|string|max:500',
                'sort_order' => 'nullable|integer|min:0',
                'section_id' => 'nullable|integer',
            ]);
            $filePath = $this->storeUploadedFile($request, 'media_file');
            if ($filePath) {
                $row->file_path = $filePath;
                $row->source_url = $filePath;
                $row->media_type = 'image';
            } elseif (trim((string) ($data['source_url'] ?? '')) !== '') {
                $row->source_url = trim((string) $data['source_url']);
                if (Schema::hasColumn('event_gallery_items', 'file_path')) {
                    $row->file_path = null;
                }
            }
            $row->title = $data['title'] ?? $row->title;
            $row->section_id = $section->id;
            $row->sort_order = (int) ($data['sort_order'] ?? $row->sort_order);
            $row->is_public = $request->boolean('is_public');
            $row->save();

            return $this->galleryBack($eventId, 'Picture updated.');
        }

        $data = $this->validatedMedia($request, true);
        $filePath = $this->storeUploadedFile($request, 'media_file');
        $sourceUrl = trim((string) ($data['source_url'] ?? ''));
        if ($filePath) {
            $row->file_path = $filePath;
            $row->source_url = $filePath;
        } elseif ($sourceUrl !== '') {
            $row->source_url = $sourceUrl;
            if (Schema::hasColumn('event_gallery_items', 'file_path')) {
                $row->file_path = null;
            }
        }
        if ($filePath === null && trim((string) ($row->source_url ?? '')) === '' && trim((string) ($row->file_path ?? '')) === '') {
            return $this->galleryBack($eventId, 'Upload a picture or video, or paste a Zoho Drive / YouTube URL.', 'error');
        }
        $row->media_type = $data['media_type'];
        $row->title = $data['title'] ?? null;
        $row->caption = $data['caption'] ?? null;
        if (Schema::hasColumn('event_gallery_items', 'description')) {
            $row->description = $data['description'] ?? null;
        }
        $row->workdrive_file_id = $data['workdrive_file_id'] ?? null;
        $uploadedThumb = $this->storeUploadedFile($request, 'thumbnail_file');
        if ($uploadedThumb) {
            $row->thumbnail_url = $uploadedThumb;
        } elseif (trim((string) ($data['thumbnail_url'] ?? '')) !== '') {
            $row->thumbnail_url = trim((string) $data['thumbnail_url']);
        } elseif (! preg_match('#^https?://#i', (string) $row->thumbnail_url)) {
            // Keep an uploaded thumbnail when the URL box is left blank.
        } else {
            $row->thumbnail_url = null;
        }
        $row->sort_order = (int) ($data['sort_order'] ?? $row->sort_order);
        $row->is_public = $request->boolean('is_public');
        if ($section) {
            $row->section_id = $section->id;
        } elseif ($request->filled('section_id') === false && Schema::hasColumn('event_gallery_items', 'section_id')) {
            $row->section_id = null;
        }
        $this->applyPerson($row, $request->input('person'));
        $row->save();

        return $this->galleryBack($eventId, 'Gallery item updated.');
    }

    public function destroy(string $eventId, string $id)
    {
        EventGalleryItem::query()->where('event_id', $eventId)->where('id', $id)->delete();

        return $this->galleryBack($eventId, 'Gallery item removed.');
    }

    private function galleryBack(string $eventId, string $message, string $type = 'success')
    {
        return redirect()
            ->route('admin.events.gallery.edit', $eventId)
            ->with($type, $message);
    }

    private function validatedMedia(Request $request, bool $updating): array
    {
        return $request->validate([
            'section_id' => 'nullable|integer',
            'media_type' => 'required|in:image,video',
            'title' => 'nullable|string|max:180',
            'caption' => 'nullable|string|max:2000',
            'description' => 'nullable|string',
            'source_url' => 'nullable|string|max:500',
            'workdrive_file_id' => 'nullable|string|max:120',
            'thumbnail_url' => 'nullable|string|max:500',
            'thumbnail_file' => 'nullable|file|image|max:10240',
            'person' => 'nullable|string|max:40',
            'sort_order' => 'nullable|integer|min:0',
            'media_file' => 'nullable|file|max:51200',
        ]);
    }

    private function itemPayload(Request $request, Event $event, ?EventGallerySection $section, array $data, ?string $filePath, string $sourceUrl): array
    {
        $payload = [
            'event_id' => $event->id,
            'media_type' => $data['media_type'],
            'title' => $data['title'] ?? null,
            'caption' => $data['caption'] ?? null,
            'source_url' => $filePath ?: ($sourceUrl !== '' ? $sourceUrl : null),
            'workdrive_file_id' => $data['workdrive_file_id'] ?? null,
            'thumbnail_url' => $data['thumbnail_url'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? $this->nextItemSort((int) $event->id, $section?->id)),
            'is_public' => $request->boolean('is_public', true),
        ];
        if (Schema::hasColumn('event_gallery_items', 'section_id')) {
            $payload['section_id'] = $section?->id;
        }
        if (Schema::hasColumn('event_gallery_items', 'description')) {
            $payload['description'] = $data['description'] ?? null;
        }
        if (Schema::hasColumn('event_gallery_items', 'file_path')) {
            $payload['file_path'] = $filePath;
        }
        $person = $this->parsedPerson($request->input('person'));
        if (Schema::hasColumn('event_gallery_items', 'speaker_id')) {
            $payload['speaker_id'] = $person['speaker_id'];
        }
        if (Schema::hasColumn('event_gallery_items', 'member_id')) {
            $payload['member_id'] = $person['member_id'];
        }

        return $payload;
    }

    private function storePhotoBatch(Request $request, Event $event, EventGallerySection $section): int
    {
        $request->validate([
            'photo_files' => 'nullable|array',
            'photo_files.*' => 'file|image|max:10240',
            'source_urls' => 'nullable|string',
            'title' => 'nullable|string|max:180',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $added = 0;
        $sort = $request->filled('sort_order')
            ? (int) $request->input('sort_order')
            : $this->nextItemSort((int) $event->id, (int) $section->id);
        foreach ((array) $request->file('photo_files', []) as $file) {
            if (! $file) {
                continue;
            }
            $path = $this->moveUpload($file, true);
            if (! $path) {
                continue;
            }
            $this->createPhotoItem($event, $section, $path, $path, $request->input('title'), $sort++);
            $added++;
        }
        $urls = preg_split('/\r\n|\r|\n/', (string) $request->input('source_urls', '')) ?: [];
        foreach ($urls as $url) {
            $url = trim($url);
            if ($url === '') {
                continue;
            }
            $this->createPhotoItem($event, $section, null, $url, $request->input('title'), $sort++);
            $added++;
        }

        return $added;
    }

    private function createPhotoItem(Event $event, EventGallerySection $section, ?string $filePath, string $sourceUrl, $title, int $sort): void
    {
        $payload = [
            'event_id' => $event->id,
            'media_type' => 'image',
            'title' => $title ?: null,
            'source_url' => $sourceUrl,
            'sort_order' => $sort,
            'is_public' => true,
        ];
        if (Schema::hasColumn('event_gallery_items', 'section_id')) {
            $payload['section_id'] = $section->id;
        }
        if (Schema::hasColumn('event_gallery_items', 'file_path')) {
            $payload['file_path'] = $filePath;
        }
        EventGalleryItem::query()->create($payload);
    }

    private function storeUploadedFile(Request $request, string $field): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }
        $file = $request->file($field);
        $isImage = str_starts_with((string) $file->getMimeType(), 'image/');

        return $this->moveUpload($file, $isImage);
    }

    private function moveUpload($file, bool $isImage): ?string
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $allowed = $isImage
            ? ['jpg', 'jpeg', 'png', 'gif', 'webp']
            : ['mp4', 'webm', 'mov', 'm4v'];
        if (! in_array($ext, $allowed, true)) {
            return null;
        }
        $name = 'event-gallery-' . time() . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
        $dir = public_path('images/events/gallery');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if ($isImage && function_exists('public_upload_move')) {
            public_upload_move($file, $dir, $name);
        } else {
            $file->move($dir, $name);
        }

        return 'images/events/gallery/' . $name;
    }

    private function sectionForEvent(string $eventId, $sectionId): ?EventGallerySection
    {
        if (! $sectionId || ! class_exists(EventGallerySection::class) || ! EventGallerySection::ensureTable()) {
            return null;
        }

        return EventGallerySection::query()->where('event_id', $eventId)->find($sectionId);
    }

    private function applyPerson(EventGalleryItem $row, $person): void
    {
        $parsed = $this->parsedPerson($person);
        if (Schema::hasColumn('event_gallery_items', 'speaker_id')) {
            $row->speaker_id = $parsed['speaker_id'];
        }
        if (Schema::hasColumn('event_gallery_items', 'member_id')) {
            $row->member_id = $parsed['member_id'];
        }
    }

    private function parsedPerson($person): array
    {
        $person = trim((string) $person);
        $speakerId = null;
        $memberId = null;
        if (preg_match('/^speaker:(\d+)$/', $person, $match)) {
            $speakerId = (int) $match[1];
        } elseif (preg_match('/^member:(\d+)$/', $person, $match)) {
            $memberId = (int) $match[1];
        }

        return ['speaker_id' => $speakerId, 'member_id' => $memberId];
    }

    private function nextSectionSort(int $eventId): int
    {
        return ((int) EventGallerySection::query()->where('event_id', $eventId)->max('sort_order')) + 1;
    }

    private function nextItemSort(int $eventId, ?int $sectionId): int
    {
        $query = EventGalleryItem::query()->where('event_id', $eventId);
        if ($sectionId && Schema::hasColumn('event_gallery_items', 'section_id')) {
            $query->where('section_id', $sectionId);
        }

        return ((int) $query->max('sort_order')) + 1;
    }
}
