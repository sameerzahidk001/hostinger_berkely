<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JournalResearchMethodology extends Model
{
    protected $table = 'journal_research_methodologies';

    protected $fillable = [
        'name', 'slug', 'manuscript_type_ids', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'manuscript_type_ids' => 'array',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('journal_research_methodologies')) {
                Schema::create('journal_research_methodologies', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 180);
                    $table->string('slug', 180)->unique();
                    $table->text('manuscript_type_ids')->nullable();
                    $table->boolean('is_active')->default(true);
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->timestamps();
                });
            }
            if (Schema::hasTable('journal_research_methodologies')) {
                self::seedDefaults();
            }

            return Schema::hasTable('journal_research_methodologies');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_research_methodologies');
        }
    }

    public static function seedDefaults(): void
    {
        if (! Schema::hasTable('journal_research_methodologies') || self::query()->exists()) {
            return;
        }

        $defaults = [
            'Quantitative Research',
            'Qualitative Research',
            'Mixed Methods',
            'Conceptual / Theoretical',
            'Case Study',
            'Systematic Review',
        ];
        foreach ($defaults as $i => $name) {
            try {
                self::query()->create([
                    'name' => $name,
                    'slug' => self::makeSlug($name),
                    'manuscript_type_ids' => [],
                    'is_active' => true,
                    'sort_order' => ($i + 1) * 10,
                ]);
            } catch (\Throwable $e) {
            }
        }
    }

    public function appliesToType(?int $typeId): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) ($this->manuscript_type_ids ?? []))));
        if ($ids === [] || ! $typeId) {
            return true;
        }

        return in_array($typeId, $ids, true);
    }

    public static function makeSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'methodology';
        $slug = $base;
        $i = 2;
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
