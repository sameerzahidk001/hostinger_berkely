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
        'event_id', 'platform', 'title', 'source_url', 'embed_code', 'thumbnail_url', 'sort_order', 'is_public',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_public' => 'boolean',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('event_livestreams')) {
                Schema::create('event_livestreams', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('event_id')->index();
                    $table->string('platform', 20)->default('youtube')->index();
                    $table->string('title', 180)->nullable();
                    $table->string('source_url', 500);
                    $table->text('embed_code')->nullable();
                    $table->string('thumbnail_url', 500)->nullable();
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->boolean('is_public')->default(true);
                    $table->timestamps();
                });
            }

            self::ensureColumns();

            return Schema::hasTable('event_livestreams');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_livestreams');
        }
    }

    public static function ensureColumns(): void
    {
        if (! Schema::hasTable('event_livestreams')) {
            return;
        }

        try {
            if (! Schema::hasColumn('event_livestreams', 'embed_code')) {
                Schema::table('event_livestreams', function (Blueprint $table) {
                    $table->text('embed_code')->nullable()->after('source_url');
                });
            }
        } catch (\Throwable $e) {
            // additive guard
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
        foreach ([$this->source_url, $this->embedSrc(), $this->embedCode()] as $candidate) {
            $id = self::youtubeIdFromText((string) $candidate);
            if ($id) {
                return $id;
            }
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

    public function embedCode(): string
    {
        self::ensureColumns();
        if (! Schema::hasColumn('event_livestreams', 'embed_code')) {
            return '';
        }

        return trim((string) ($this->embed_code ?? ''));
    }

    public function embedSrc(): ?string
    {
        $fromCode = self::srcFromEmbedHtml($this->embedCode());
        if ($fromCode) {
            return $fromCode;
        }

        return self::srcFromEmbedHtml((string) $this->source_url);
    }

    public function playerEmbedUrl(): ?string
    {
        $youtube = $this->youtubeEmbedUrl();
        if ($youtube) {
            return $youtube;
        }

        $src = $this->embedSrc();
        if (! $src) {
            return null;
        }

        return $src;
    }

    public static function youtubeIdFromText(string $text): ?string
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }
        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|live\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/i', $text, $m)) {
            return $m[1];
        }
        if (preg_match('/^[A-Za-z0-9_-]{6,}$/', $text)) {
            return $text;
        }

        return null;
    }

    public static function srcFromEmbedHtml(string $html): ?string
    {
        $html = trim($html);
        if ($html === '' || ! preg_match('/<iframe\b[^>]*\bsrc\s*=\s*([\'"])(.*?)\1/i', $html, $m)) {
            return null;
        }

        return self::safeEmbedSrc(html_entity_decode($m[2], ENT_QUOTES));
    }

    public static function safeEmbedSrc(?string $src): ?string
    {
        $src = trim((string) $src);
        if ($src === '' || ! preg_match('#^https://#i', $src)) {
            return null;
        }

        $host = strtolower((string) parse_url($src, PHP_URL_HOST));
        $allowed = [
            'youtube.com',
            'www.youtube.com',
            'youtube-nocookie.com',
            'www.youtube-nocookie.com',
            'player.vimeo.com',
            'www.linkedin.com',
            'linkedin.com',
            'www.facebook.com',
            'facebook.com',
            'web.facebook.com',
        ];
        if (! in_array($host, $allowed, true)) {
            return null;
        }

        return $src;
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
        if ($url === '' || str_contains($url, '<')) {
            $src = $this->embedSrc();
            $url = $src ?: '';
        }
        if ($url === '') {
            return '#';
        }
        if (! preg_match('#^https?://#i', $url)) {
            return 'https://' . ltrim($url, '/');
        }

        return $url;
    }
}
