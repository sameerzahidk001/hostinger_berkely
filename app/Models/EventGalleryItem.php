<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventGalleryItem extends Model
{
    protected $table = 'event_gallery_items';

    protected $fillable = [
        'event_id', 'section_id', 'media_type', 'title', 'caption', 'description',
        'source_url', 'file_path', 'workdrive_file_id', 'thumbnail_url',
        'speaker_id', 'member_id', 'sort_order', 'is_public',
    ];

    protected $casts = [
        'section_id' => 'integer',
        'speaker_id' => 'integer',
        'member_id' => 'integer',
        'sort_order' => 'integer',
        'is_public' => 'boolean',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('event_gallery_items')) {
                self::ensureExtraColumns();

                return true;
            }
            Schema::create('event_gallery_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->index();
                $table->unsignedBigInteger('section_id')->nullable()->index();
                $table->string('media_type', 20)->default('image');
                $table->string('title', 180)->nullable();
                $table->text('caption')->nullable();
                $table->text('description')->nullable();
                $table->string('source_url', 500)->nullable();
                $table->string('file_path', 255)->nullable();
                $table->string('workdrive_file_id', 120)->nullable();
                $table->string('thumbnail_url', 500)->nullable();
                $table->unsignedBigInteger('speaker_id')->nullable()->index();
                $table->unsignedBigInteger('member_id')->nullable()->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_public')->default(true);
                $table->timestamps();
            });
            self::ensureExtraColumns();

            return Schema::hasTable('event_gallery_items');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_gallery_items');
        }
    }

    public static function ensureExtraColumns(): void
    {
        if (! Schema::hasTable('event_gallery_items')) {
            return;
        }
        $columns = [
            'section_id' => fn (Blueprint $t) => $t->unsignedBigInteger('section_id')->nullable()->index()->after('event_id'),
            'description' => fn (Blueprint $t) => $t->text('description')->nullable()->after('caption'),
            'file_path' => fn (Blueprint $t) => $t->string('file_path', 255)->nullable()->after('source_url'),
            'speaker_id' => fn (Blueprint $t) => $t->unsignedBigInteger('speaker_id')->nullable()->index()->after('thumbnail_url'),
            'member_id' => fn (Blueprint $t) => $t->unsignedBigInteger('member_id')->nullable()->index()->after('speaker_id'),
        ];
        foreach ($columns as $name => $adder) {
            try {
                if (Schema::hasColumn('event_gallery_items', $name)) {
                    continue;
                }
                Schema::table('event_gallery_items', $adder);
            } catch (\Throwable $e) {
            }
        }
        try {
            if (Schema::hasColumn('event_gallery_items', 'source_url')) {
                $column = collect(Schema::getColumns('event_gallery_items'))->firstWhere('name', 'source_url');
                if (is_array($column) && empty($column['nullable'])) {
                    \Illuminate\Support\Facades\DB::statement('ALTER TABLE event_gallery_items MODIFY source_url VARCHAR(500) NULL');
                }
            }
        } catch (\Throwable $e) {
        }
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function section()
    {
        return $this->belongsTo(EventGallerySection::class, 'section_id');
    }

    public function speaker()
    {
        return $this->belongsTo(EventSpeaker::class, 'speaker_id');
    }

    public function member()
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function mediaUrl(): string
    {
        $file = trim((string) ($this->file_path ?? ''));
        if ($file !== '') {
            return str_starts_with($file, 'http') ? $file : asset(ltrim($file, '/'));
        }

        return trim((string) ($this->source_url ?? ''));
    }

    public function thumbUrl(): string
    {
        $thumb = trim((string) ($this->thumbnail_url ?? ''));
        if ($thumb !== '') {
            return str_starts_with($thumb, 'http') ? $thumb : asset(ltrim($thumb, '/'));
        }
        $youtube = $this->youtubeId();
        if ($youtube) {
            return 'https://img.youtube.com/vi/' . $youtube . '/hqdefault.jpg';
        }
        if ($this->media_type !== 'video') {
            return $this->mediaUrl();
        }

        return '';
    }

    public function youtubeId(): ?string
    {
        $url = $this->mediaUrl();
        if (preg_match('~(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{6,})~', $url, $match)) {
            return $match[1];
        }

        return null;
    }

    public function youtubeEmbedUrl(): ?string
    {
        $id = $this->youtubeId();

        return $id ? 'https://www.youtube.com/embed/' . $id . '?autoplay=1&rel=0' : null;
    }

    public function isDirectVideoFile(): bool
    {
        $url = strtolower($this->mediaUrl());

        return (bool) preg_match('~\.(mp4|webm|mov|m4v)(\?|$)~', $url);
    }

    public function personName(): string
    {
        if ($this->speaker_id && $this->relationLoaded('speaker') && $this->speaker) {
            return (string) $this->speaker->name;
        }
        if ($this->speaker_id) {
            return (string) optional($this->speaker()->first())->name;
        }
        if ($this->member_id && $this->relationLoaded('member') && $this->member) {
            return (string) $this->member->name;
        }
        if ($this->member_id) {
            return (string) optional($this->member()->first())->name;
        }

        return '';
    }

    public function personTitle(): string
    {
        if ($this->speaker_id) {
            $speaker = $this->relationLoaded('speaker') ? $this->speaker : $this->speaker()->first();
            if ($speaker) {
                return $speaker->primaryTitleLabel();
            }
        }

        return '';
    }

    public function personValue(): string
    {
        if ($this->speaker_id) {
            return 'speaker:' . $this->speaker_id;
        }
        if ($this->member_id) {
            return 'member:' . $this->member_id;
        }

        return '';
    }
}
