<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JournalResearchMethodologyGroup extends Model
{
    protected $table = 'journal_research_methodology_groups';

    protected $fillable = [
        'name', 'slug', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('journal_research_methodology_groups')) {
                Schema::create('journal_research_methodology_groups', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 180);
                    $table->string('slug', 180)->unique();
                    $table->boolean('is_active')->default(true);
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->timestamps();
                });
            }

            return Schema::hasTable('journal_research_methodology_groups');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_research_methodology_groups');
        }
    }

    public function methodologies()
    {
        return $this->hasMany(JournalResearchMethodology::class, 'group_id');
    }

    public static function makeSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'methodology-group';
        $slug = $base;
        $i = 2;
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
