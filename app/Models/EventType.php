<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EventType extends Model
{
    protected $table = 'event_types';

    protected $fillable = [
        'name', 'slug', 'location_mode', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('event_types')) {
                Schema::create('event_types', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 180);
                    $table->string('slug', 40)->unique();
                    $table->string('location_mode', 20)->default('venue');
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->boolean('is_active')->default(true);
                    $table->timestamps();
                });
            }

            if (Schema::hasTable('event_types')) {
                self::seedDefaults();
            }

            return Schema::hasTable('event_types');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_types');
        }
    }

    public static function seedDefaults(): void
    {
        if (! Schema::hasTable('event_types')) {
            return;
        }

        $defaults = [
            ['name' => 'Physical conference', 'slug' => 'physical_conference', 'location_mode' => 'venue', 'sort_order' => 10],
            ['name' => 'Online conference', 'slug' => 'online_conference', 'location_mode' => 'online', 'sort_order' => 20],
        ];

        foreach ($defaults as $row) {
            try {
                self::query()->firstOrCreate(
                    ['slug' => $row['slug']],
                    [
                        'name' => $row['name'],
                        'location_mode' => $row['location_mode'],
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
        $base = Str::slug($name, '_') ?: 'event_type';
        $base = Str::limit($base, 36, '');
        $slug = $base;
        $i = 2;
        while (
            self::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $suffix = '_' . $i;
            $slug = Str::limit($base, 40 - strlen($suffix), '') . $suffix;
            $i++;
        }

        return Str::limit($slug, 40, '');
    }

    public function isOnline(): bool
    {
        return $this->location_mode === 'online';
    }
}
