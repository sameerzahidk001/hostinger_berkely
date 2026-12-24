<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventReview extends Model
{
    protected $table = 'event_reviews';

    protected $fillable = [
        'event_id', 'user_id', 'stars', 'comment', 'is_published', 'pending_stars', 'pending_comment',
    ];

    protected $casts = [
        'stars' => 'integer',
        'is_published' => 'boolean',
        'pending_stars' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('event_reviews')) {
                Schema::create('event_reviews', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('event_id')->index();
                    $table->unsignedBigInteger('user_id')->index();
                    $table->unsignedTinyInteger('stars');
                    $table->text('comment')->nullable();
                    $table->boolean('is_published')->default(false)->index();
                    $table->unsignedTinyInteger('pending_stars')->nullable();
                    $table->text('pending_comment')->nullable();
                    $table->timestamps();
                    $table->unique(['event_id', 'user_id']);
                });
            }

            self::ensurePendingColumns();

            return Schema::hasTable('event_reviews');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_reviews');
        }
    }

    public static function ensurePendingColumns(): void
    {
        try {
            if (! Schema::hasTable('event_reviews')) {
                return;
            }
            if (! Schema::hasColumn('event_reviews', 'pending_stars')) {
                Schema::table('event_reviews', function (Blueprint $table) {
                    $table->unsignedTinyInteger('pending_stars')->nullable();
                });
            }
            if (! Schema::hasColumn('event_reviews', 'pending_comment')) {
                Schema::table('event_reviews', function (Blueprint $table) {
                    $table->text('pending_comment')->nullable();
                });
            }
        } catch (\Throwable $e) {
            // GitHub pull must keep the reviews page working even if ALTER is blocked.
        }
    }

    public static function hasPendingColumns(): bool
    {
        try {
            return Schema::hasTable('event_reviews')
                && Schema::hasColumn('event_reviews', 'pending_stars')
                && Schema::hasColumn('event_reviews', 'pending_comment');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function hasPendingEdit(): bool
    {
        if (! self::hasPendingColumns()) {
            return false;
        }

        return trim((string) ($this->pending_comment ?? '')) !== '' || (int) ($this->pending_stars ?? 0) > 0;
    }

    public function isAwaitingApproval(): bool
    {
        return ! $this->is_published || $this->hasPendingEdit();
    }

    public function submittedStars(): int
    {
        if ($this->hasPendingEdit() && (int) ($this->pending_stars ?? 0) > 0) {
            return (int) $this->pending_stars;
        }

        return (int) $this->stars;
    }

    public function submittedComment(): string
    {
        if ($this->hasPendingEdit()) {
            return (string) ($this->pending_comment ?? '');
        }

        return (string) ($this->comment ?? '');
    }

    public function applyPendingEdit(): void
    {
        if (! $this->hasPendingEdit()) {
            return;
        }
        if ((int) ($this->pending_stars ?? 0) > 0) {
            $this->stars = (int) $this->pending_stars;
        }
        if (trim((string) ($this->pending_comment ?? '')) !== '') {
            $this->comment = (string) $this->pending_comment;
        }
        $this->clearPendingEdit();
    }

    public function clearPendingEdit(): void
    {
        if (! self::hasPendingColumns()) {
            return;
        }
        $this->pending_stars = null;
        $this->pending_comment = null;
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
        return $eventId > 0 && $userId > 0;
    }
}
