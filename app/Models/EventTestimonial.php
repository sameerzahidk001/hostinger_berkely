<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventTestimonial extends Model
{
    protected $table = 'event_testimonials';

    protected $fillable = [
        'event_id', 'user_id', 'review_id', 'name', 'city', 'country',
        'text', 'image', 'rating', 'status', 'is_locked', 'priority', 'date',
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_locked' => 'boolean',
        'priority' => 'integer',
        'date' => 'date',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('event_testimonials')) {
                Schema::create('event_testimonials', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('event_id')->nullable()->index();
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                    $table->unsignedBigInteger('review_id')->nullable()->index();
                    $table->string('name', 180);
                    $table->string('city', 120)->nullable();
                    $table->string('country', 120)->nullable();
                    $table->text('text')->nullable();
                    $table->string('image', 255)->nullable();
                    $table->unsignedTinyInteger('rating')->nullable();
                    $table->string('status', 20)->default('hide')->index();
                    $table->boolean('is_locked')->default(true);
                    $table->unsignedInteger('priority')->nullable();
                    $table->date('date')->nullable();
                    $table->timestamps();
                });
            }

            return Schema::hasTable('event_testimonials');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_testimonials');
        }
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function review()
    {
        return $this->belongsTo(EventReview::class, 'review_id');
    }

    public function imageUrl(): ?string
    {
        $path = trim((string) ($this->image ?? ''));
        if ($path === '') {
            $userImage = trim((string) optional($this->user)->image);
            $path = $userImage;
        }
        if ($path === '') {
            return null;
        }
        if (function_exists('displayable_media_url')) {
            $url = displayable_media_url($path);
            if ($url) {
                return $url;
            }
        }
        if (preg_match('#^https?://#i', $path) || str_starts_with($path, '/')) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }
}
