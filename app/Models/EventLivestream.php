<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventLivestream extends Model
{
    protected $table = 'event_livestreams';

    public const PLATFORMS = [
        'youtube' => 'YouTube',
        'linkedin' => 'LinkedIn',
        'facebook' => 'Facebook',
    ];

    protected $fillable = [
        'event_id', 'platform', 'title', 'source_url', 'thumbnail_url', 'sort_order', 'is_public',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_public' => 'boolean',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('event_livestreams')) {
                return true;
            }
            Schema::create('event_livestreams', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->index();
                $table->string('platform', 20)->default('youtube')->index();
                $table->string('title', 180)->nullable();
                $table->string('source_url', 500);
                $table->string('thumbnail_url', 500)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_public')->default(true);
                $table->timestamps();
            });

            return Schema::hasTable('event_livestreams');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_livestreams');
        }
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function platformLabel(): string
    {
        return self::PLATFORMS[$this->platform] ?? ucfirst((string) $this->platform);
    }

    public function youtubeVideoId(): ?string
    {
        if ($this->platform !== 'youtube') {
            return null;
        }
        $url = trim((string) $this->source_url);
        if ($url === '') {
            return null;
        }
        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|live\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/i', $url, $m)) {
            return $m[1];
        }
        if (preg_match('/^[A-Za-z0-9_-]{6,}$/', $url)) {
            return $url;
        }

        return null;
    }

    public function youtubeEmbedUrl(): ?string
    {
        $id = $this->youtubeVideoId();
        if (! $id) {
            return null;
        }

        return 'https://www.youtube.com/embed/' . $id . '?autoplay=1&rel=0';
    }

    public function resolvedThumbnailUrl(): ?string
    {
        $custom = trim((string) ($this->thumbnail_url ?? ''));
        if ($custom !== '') {
            if (preg_match('#^https?://#i', $custom) || str_starts_with($custom, '/')) {
                return $custom;
            }

            return asset(ltrim($custom, '/'));
        }

        $ytId = $this->youtubeVideoId();
        if ($ytId) {
            return 'https://img.youtube.com/vi/' . $ytId . '/hqdefault.jpg';
        }

        return null;
    }

    public function watchUrl(): string
    {
        $url = trim((string) $this->source_url);
        if ($url === '') {
            return '#';
        }
        if (! preg_match('#^https?://#i', $url)) {
            return 'https://' . ltrim($url, '/');
        }

        return $url;
    }
}
