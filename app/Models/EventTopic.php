<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EventTopic extends Model
{
    protected $table = 'event_topics';

    protected $fillable = [
        'name', 'slug', 'description', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            $created = false;
            if (! Schema::hasTable('event_topics')) {
                Schema::create('event_topics', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 180);
                    $table->string('slug', 200)->unique();
                    $table->text('description')->nullable();
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->boolean('is_active')->default(true);
                    $table->timestamps();
                });
                $created = Schema::hasTable('event_topics');
            }

            self::ensurePivotTable();
            if ($created) {
                self::seedDefaults();
            }

            return Schema::hasTable('event_topics');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_topics');
        }
    }

    public static function ensurePivotTable(): void
    {
        try {
            if (Schema::hasTable('event_topic_event')) {
                return;
            }
            Schema::create('event_topic_event', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->index();
                $table->unsignedBigInteger('event_topic_id')->index();
                $table->timestamps();
                $table->unique(['event_id', 'event_topic_id']);
            });
        } catch (\Throwable $e) {
            // additive guard
        }
    }

    public static function seedDefaults(): void
    {
        if (! Schema::hasTable('event_topics')) {
            return;
        }

        $defaults = [
            ['name' => 'CFO Conferences', 'slug' => 'cfo-conferences', 'sort_order' => 10],
            ['name' => 'HR Conference', 'slug' => 'hr-conference', 'sort_order' => 20],
            ['name' => 'CIMA Conferences', 'slug' => 'cima-conferences', 'sort_order' => 30],
        ];

        foreach ($defaults as $row) {
            try {
                self::query()->firstOrCreate(
                    ['slug' => $row['slug']],
                    [
                        'name' => $row['name'],
                        'description' => null,
                        'sort_order' => $row['sort_order'],
                        'is_active' => true,
                    ]
                );
            } catch (\Throwable $e) {
                // ignore seed race / missing table mid-deploy
            }
        }
    }

    public static function makeSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'topic';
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

    public function events()
    {
        return $this->belongsToMany(Event::class, 'event_topic_event', 'event_topic_id', 'event_id')
            ->withTimestamps();
    }

    public function publishedEvents()
    {
        return $this->events()->where('events.status', 'published');
    }
}
