<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventSpeaker extends Model
{
    protected $table = 'event_speakers';

    protected $fillable = [
        'event_id', 'name', 'job_title', 'organisation', 'bio',
        'photo', 'website_url', 'linkedin_url', 'sort_order', 'is_public',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('event_speakers')) {
                return true;
            }
            Schema::create('event_speakers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->index();
                $table->string('name', 180);
                $table->string('job_title', 180)->nullable();
                $table->string('organisation', 180)->nullable();
                $table->text('bio')->nullable();
                $table->string('photo', 255)->nullable();
                $table->string('website_url', 255)->nullable();
                $table->string('linkedin_url', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_public')->default(true);
                $table->timestamps();
            });

            return Schema::hasTable('event_speakers');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_speakers');
        }
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function photoUrl(): ?string
    {
        $photo = trim((string) $this->photo);
        if ($photo === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $photo) || str_starts_with($photo, '/')) {
            return $photo;
        }

        return asset('images/' . ltrim($photo, '/'));
    }
}
