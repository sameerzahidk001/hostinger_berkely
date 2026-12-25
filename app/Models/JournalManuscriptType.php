<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JournalManuscriptType extends Model
{
    protected $table = 'journal_manuscript_types';

    protected $fillable = [
        'name', 'slug', 'methodology_group_ids', 'methodology_ids', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'methodology_group_ids' => 'array',
        'methodology_ids' => 'array',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('journal_manuscript_types')) {
                Schema::create('journal_manuscript_types', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 180);
                    $table->string('slug', 180)->unique();
                    $table->boolean('is_active')->default(true);
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->timestamps();
                });
            }
            self::ensureColumns();
            if (Schema::hasTable('journal_manuscript_types')) {
                self::seedDefaults();
            }

            return Schema::hasTable('journal_manuscript_types');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_manuscript_types');
        }
    }

    public static function ensureColumns(): void
    {
        try {
            if (! Schema::hasTable('journal_manuscript_types')) {
                return;
            }
            if (! Schema::hasColumn('journal_manuscript_types', 'methodology_group_ids')) {
                Schema::table('journal_manuscript_types', function (Blueprint $table) {
                    $table->text('methodology_group_ids')->nullable();
                });
            }
            if (! Schema::hasColumn('journal_manuscript_types', 'methodology_ids')) {
                Schema::table('journal_manuscript_types', function (Blueprint $table) {
                    $table->text('methodology_ids')->nullable();
                });
            }
        } catch (\Throwable $e) {
        }
    }

    public static function seedDefaults(): void
    {
        if (! Schema::hasTable('journal_manuscript_types') || self::query()->exists()) {
            return;
        }

        $defaults = [
            'Original Research Article',
            'Review Article',
            'Case Study',
            'Short Communication',
            'Conceptual Paper',
            'Book Review',
        ];
        foreach ($defaults as $i => $name) {
            try {
                self::query()->create([
                    'name' => $name,
                    'slug' => self::makeSlug($name),
                    'is_active' => true,
                    'sort_order' => ($i + 1) * 10,
                ]);
            } catch (\Throwable $e) {
            }
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\JournalResearchMethodology>|iterable<int, object>  $methodologies
     * @return array<int, int>
     */
    public function resolvedMethodologyIds($methodologies): array
    {
        $ids = array_values(array_filter(array_map('intval', (array) ($this->methodology_ids ?? []))));
        if ($ids !== []) {
            return $ids;
        }

        $groupIds = array_values(array_filter(array_map('intval', (array) ($this->methodology_group_ids ?? []))));
        if ($groupIds === []) {
            return [];
        }

        $resolved = [];
        foreach ($methodologies as $method) {
            if (in_array((int) ($method->group_id ?? 0), $groupIds, true)) {
                $resolved[] = (int) $method->id;
            }
        }

        return $resolved;
    }

    public static function makeSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'manuscript-type';
        $slug = $base;
        $i = 2;
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
