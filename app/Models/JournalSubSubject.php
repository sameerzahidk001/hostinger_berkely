<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JournalSubSubject extends Model
{
    protected $table = 'journal_sub_subjects';

    protected $fillable = [
        'name', 'slug', 'subject_id', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'subject_id' => 'integer',
        'sort_order' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('journal_sub_subjects')) {
                Schema::create('journal_sub_subjects', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 180);
                    $table->string('slug', 180)->unique();
                    $table->unsignedBigInteger('subject_id')->nullable()->index();
                    $table->boolean('is_active')->default(true);
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->timestamps();
                });
            }

            return Schema::hasTable('journal_sub_subjects');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_sub_subjects');
        }
    }

    public function subject()
    {
        return $this->belongsTo(JournalSubject::class, 'subject_id');
    }

    public static function makeSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'sub-subject';
        $slug = $base;
        $i = 2;
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
