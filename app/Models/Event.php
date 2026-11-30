<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Event extends Model
{
    protected $table = 'events';

    protected $fillable = [
        'title', 'slug', 'subtitle', 'summary', 'body',
        'status', 'starts_at', 'ends_at', 'timezone',
        'venue', 'location_type', 'banner_image',
        'registration_open_at', 'registration_close_at', 'capacity',
        'show_speakers', 'show_agenda', 'show_gallery',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'registration_open_at' => 'datetime',
        'registration_close_at' => 'datetime',
        'show_speakers' => 'boolean',
        'show_agenda' => 'boolean',
        'show_gallery' => 'boolean',
        'capacity' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('events')) {
                return true;
            }
            Schema::create('events', function (Blueprint $table) {
                $table->id();
                $table->string('title', 220);
                $table->string('slug', 240)->unique();
                $table->string('subtitle', 255)->nullable();
                $table->text('summary')->nullable();
                $table->longText('body')->nullable();
                $table->string('status', 40)->default('draft'); // draft|published|archived
                $table->timestamp('starts_at')->nullable()->index();
                $table->timestamp('ends_at')->nullable();
                $table->string('timezone', 64)->nullable();
                $table->string('venue', 255)->nullable();
                $table->string('location_type', 40)->default('venue'); // venue|online|hybrid
                $table->string('banner_image', 255)->nullable();
                $table->timestamp('registration_open_at')->nullable();
                $table->timestamp('registration_close_at')->nullable();
                $table->unsignedInteger('capacity')->nullable();
                $table->boolean('show_speakers')->default(true);
                $table->boolean('show_agenda')->default(true);
                $table->boolean('show_gallery')->default(false);
                $table->timestamps();
            });

            return Schema::hasTable('events');
        } catch (\Throwable $e) {
            return Schema::hasTable('events');
        }
    }

    public function speakers()
    {
        return $this->hasMany(EventSpeaker::class, 'event_id')->orderBy('sort_order')->orderBy('id');
    }

    public function publicSpeakers()
    {
        return $this->speakers()->where('is_public', true);
    }

    public function agendaSessions()
    {
        return $this->hasMany(EventAgendaSession::class, 'event_id')
            ->orderBy('day_date')
            ->orderBy('starts_at')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isUpcoming(): bool
    {
        if (! $this->starts_at) {
            return $this->isPublished();
        }

        return $this->starts_at->isFuture() || ($this->ends_at && $this->ends_at->isFuture());
    }

    public function locationLabel(): string
    {
        if ($this->location_type === 'online') {
            return 'Online';
        }
        if (filled($this->venue)) {
            return (string) $this->venue;
        }

        return $this->location_type === 'hybrid' ? 'Hybrid' : 'Venue TBC';
    }

    public function dateRangeLabel(): string
    {
        if (! $this->starts_at) {
            return 'Date TBC';
        }
        $tz = $this->timezone ?: config('app.timezone');
        $start = $this->starts_at->timezone($tz);
        if (! $this->ends_at) {
            return $start->format('d M Y, H:i') . ($this->timezone ? ' ' . $this->timezone : '');
        }
        $end = $this->ends_at->timezone($tz);
        if ($start->isSameDay($end)) {
            return $start->format('d M Y') . ', ' . $start->format('H:i') . '–' . $end->format('H:i')
                . ($this->timezone ? ' ' . $this->timezone : '');
        }

        return $start->format('d M Y H:i') . ' – ' . $end->format('d M Y H:i')
            . ($this->timezone ? ' ' . $this->timezone : '');
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'event';
        $slug = $base;
        $i = 2;
        while (
            self::query()
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }
}
