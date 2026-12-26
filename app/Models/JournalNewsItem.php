<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JournalNewsItem extends Model
{
    protected $table = 'journal_news_items';

    protected $fillable = [
        'title', 'slug', 'type', 'body', 'banner_image', 'is_published', 'published_at', 'published_timezone',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('journal_news_items')) {
                self::ensureColumns();

                return true;
            }
            Schema::create('journal_news_items', function (Blueprint $table) {
                $table->id();
                $table->string('title', 220);
                $table->string('slug', 240)->unique();
                $table->string('type', 40)->default('news'); // news | event
                $table->longText('body')->nullable();
                $table->string('banner_image', 255)->nullable();
                $table->boolean('is_published')->default(false);
                $table->timestamp('published_at')->nullable();
                $table->string('published_timezone', 80)->nullable();
                $table->timestamps();
            });
            self::ensureColumns();

            return Schema::hasTable('journal_news_items');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_news_items');
        }
    }

    public static function ensureColumns(): void
    {
        try {
            if (! Schema::hasTable('journal_news_items')) {
                return;
            }
            if (! Schema::hasColumn('journal_news_items', 'banner_image')) {
                Schema::table('journal_news_items', function (Blueprint $table) {
                    $table->string('banner_image', 255)->nullable();
                });
            }
            if (! Schema::hasColumn('journal_news_items', 'published_timezone')) {
                Schema::table('journal_news_items', function (Blueprint $table) {
                    $table->string('published_timezone', 80)->nullable();
                });
            }
        } catch (\Throwable $e) {
            // Keep the news pages working if a column cannot be added yet.
        }
    }

    public function publishedTimezone(): string
    {
        $timezone = trim((string) ($this->published_timezone ?? ''));
        if ($timezone !== '' && in_array($timezone, timezone_identifiers_list(), true)) {
            return $timezone;
        }

        return (string) config('app.timezone', 'Asia/Dubai');
    }

    public function publishedAtLabel(): string
    {
        if (! $this->published_at) {
            return '—';
        }

        $timezone = $this->publishedTimezone();

        return $this->published_at->copy()->timezone($timezone)->format('d M Y, H:i') . ' ' . $timezone;
    }

    public function bannerImageUrl(): string
    {
        $path = trim((string) ($this->banner_image ?? ''));
        if ($path === '') {
            return '';
        }
        if (function_exists('displayable_media_url')) {
            return (string) (displayable_media_url($path) ?: '');
        }

        return asset($path);
    }

    public function plainBody(): string
    {
        $text = html_entity_decode(strip_tags((string) $this->body), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'item';
        $slug = $base;
        $i = 2;
        while (
            self::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }
}
