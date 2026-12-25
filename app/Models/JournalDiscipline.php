<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JournalDiscipline extends Model
{
    protected $table = 'journal_disciplines';

    protected $fillable = [
        'name', 'slug', 'description', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('journal_disciplines')) {
                return true;
            }
            Schema::create('journal_disciplines', function (Blueprint $table) {
                $table->id();
                $table->string('name', 180);
                $table->string('slug', 180)->unique();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });

            return Schema::hasTable('journal_disciplines');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_disciplines');
        }
    }

    public static function makeSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'discipline';
        $slug = $base;
        $i = 2;
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    public function subjects()
    {
        return $this->hasMany(JournalSubject::class, 'discipline_id');
    }
}
