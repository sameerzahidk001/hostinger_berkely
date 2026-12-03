<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventReview extends Model
{
    protected $table = 'event_reviews';

    protected $fillable = [
        'event_id', 'user_id', 'stars', 'comment', 'is_published',
    ];

    protected $casts = [
        'stars' => 'integer',
        'is_published' => 'boolean',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('event_reviews')) {
                return true;
            }
            Schema::create('event_reviews', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedTinyInteger('stars');
                $table->text('comment')->nullable();
                $table->boolean('is_published')->default(false)->index();
                $table->timestamps();
                $table->unique(['event_id', 'user_id']);
            });

            return Schema::hasTable('event_reviews');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_reviews');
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

    public static function userCanReview(int $eventId, int $userId): bool
    {
        return EventApplication::query()
            ->where('event_id', $eventId)
            ->where('user_id', $userId)
            ->where('status', 'approved')
            ->where('apply_as', 'attend')
            ->whereIn('payment_status', ['paid', 'free'])
            ->exists();
    }
}
