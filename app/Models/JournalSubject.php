<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JournalSubject extends Model
{
    protected $table = 'journal_subjects';

    protected $fillable = [
        'name', 'slug', 'description', 'discipline_id', 'access_mode', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'discipline_id' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('journal_subjects')) {
                Schema::create('journal_subjects', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 180);
                    $table->string('slug', 180)->unique();
                    $table->text('description')->nullable();
                    $table->unsignedBigInteger('discipline_id')->nullable()->index();
                    $table->string('access_mode', 20)->default('open');
                    $table->boolean('is_active')->default(true);
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->timestamps();
                });
            }

            self::ensureColumns();

            return Schema::hasTable('journal_subjects');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_subjects');
        }
    }

    public static function ensureColumns(): void
    {
        try {
            if (! Schema::hasTable('journal_subjects')) {
                return;
            }
            if (! Schema::hasColumn('journal_subjects', 'discipline_id')) {
                Schema::table('journal_subjects', function (Blueprint $table) {
                    $table->unsignedBigInteger('discipline_id')->nullable()->index()->after('description');
                });
            }
            if (! Schema::hasColumn('journal_subjects', 'access_mode')) {
                Schema::table('journal_subjects', function (Blueprint $table) {
                    $table->string('access_mode', 20)->default('open')->after('discipline_id');
                });
            }
        } catch (\Throwable $e) {
        }
    }

    public function discipline()
    {
        return $this->belongsTo(JournalDiscipline::class, 'discipline_id');
    }

    public function isLocked(): bool
    {
        return strtolower((string) ($this->access_mode ?? 'open')) === 'locked';
    }

    public function accessLabel(): string
    {
        return $this->isLocked() ? 'Locked access' : 'Open access';
    }

    public static function makeSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'subject';
        $slug = $base;
        $i = 2;
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
