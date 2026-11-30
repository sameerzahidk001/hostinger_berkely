<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Event extends Model
{
    protected $table = 'events';

    public const TYPES = [
        'physical_conference' => 'Physical conference',
        'online_conference' => 'Online conference',
    ];

    public const APPLY_OPTIONS = [
        'attend' => 'Apply to attend',
        'speak' => 'Apply to speak',
        'sponsor' => 'Apply to sponsor',
        'exhibit' => 'Apply to exhibit',
    ];

    protected $fillable = [
        'title', 'slug', 'subtitle', 'summary', 'body',
        'status', 'event_type', 'starts_at', 'ends_at', 'timezone',
        'venue', 'location_type', 'banner_image',
        'registration_open_at', 'registration_close_at', 'capacity',
        'show_speakers', 'show_agenda', 'show_gallery',
        'allow_apply_attend', 'allow_apply_speak', 'allow_apply_sponsor', 'allow_apply_exhibit',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'registration_open_at' => 'datetime',
        'registration_close_at' => 'datetime',
        'show_speakers' => 'boolean',
        'show_agenda' => 'boolean',
        'show_gallery' => 'boolean',
        'allow_apply_attend' => 'boolean',
        'allow_apply_speak' => 'boolean',
        'allow_apply_sponsor' => 'boolean',
        'allow_apply_exhibit' => 'boolean',
        'capacity' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('events')) {
                self::ensureFeatureColumns();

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
                $table->string('event_type', 40)->default('physical_conference')->index();
                $table->timestamp('starts_at')->nullable()->index();
                $table->timestamp('ends_at')->nullable();
                $table->string('timezone', 64)->nullable();
                $table->string('venue', 255)->nullable();
                $table->string('location_type', 40)->default('venue'); // venue|online|hybrid (kept for legacy)
                $table->string('banner_image', 255)->nullable();
                $table->timestamp('registration_open_at')->nullable();
                $table->timestamp('registration_close_at')->nullable();
                $table->unsignedInteger('capacity')->nullable();
                $table->boolean('show_speakers')->default(true);
                $table->boolean('show_agenda')->default(true);
                $table->boolean('show_gallery')->default(false);
                $table->boolean('allow_apply_attend')->default(true);
                $table->boolean('allow_apply_speak')->default(true);
                $table->boolean('allow_apply_sponsor')->default(true);
                $table->boolean('allow_apply_exhibit')->default(true);
                $table->timestamps();
            });

            self::ensureFeatureColumns();

            return Schema::hasTable('events');
        } catch (\Throwable $e) {
            return Schema::hasTable('events');
        }
    }

    public static function ensureFeatureColumns(): void
    {
        if (! Schema::hasTable('events')) {
            return;
        }

        $columns = [
            'event_type' => fn (Blueprint $table) => $table->string('event_type', 40)->default('physical_conference')->nullable()->index()->after('status'),
            'allow_apply_attend' => fn (Blueprint $table) => $table->boolean('allow_apply_attend')->default(true)->after('show_gallery'),
            'allow_apply_speak' => fn (Blueprint $table) => $table->boolean('allow_apply_speak')->default(true)->after('allow_apply_attend'),
            'allow_apply_sponsor' => fn (Blueprint $table) => $table->boolean('allow_apply_sponsor')->default(true)->after('allow_apply_speak'),
            'allow_apply_exhibit' => fn (Blueprint $table) => $table->boolean('allow_apply_exhibit')->default(true)->after('allow_apply_sponsor'),
        ];

        foreach ($columns as $name => $adder) {
            try {
                if (Schema::hasColumn('events', $name)) {
                    continue;
                }
                Schema::table('events', $adder);
            } catch (\Throwable $e) {
                // additive guard — GitHub pull alone must not break live
            }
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

    public function applications()
    {
        return $this->hasMany(EventApplication::class, 'event_id')->orderByDesc('id');
    }

    public function topics()
    {
        return $this->belongsToMany(EventTopic::class, 'event_topic_event', 'event_id', 'event_topic_id')
            ->withTimestamps()
            ->orderBy('event_topics.sort_order')
            ->orderBy('event_topics.name');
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

    public function resolvedEventType(): string
    {
        $type = (string) ($this->event_type ?? '');
        if (array_key_exists($type, self::TYPES)) {
            return $type;
        }

        return ($this->location_type === 'online') ? 'online_conference' : 'physical_conference';
    }

    public function eventTypeLabel(): string
    {
        return self::TYPES[$this->resolvedEventType()] ?? 'Conference';
    }

    public function syncLocationFromEventType(?string $eventType = null): void
    {
        $type = $eventType ?: $this->resolvedEventType();
        $this->location_type = $type === 'online_conference' ? 'online' : 'venue';
    }

    /**
     * @return array<string, string> apply_as => label for enabled options
     */
    public function enabledApplyOptions(): array
    {
        self::ensureFeatureColumns();
        $options = [];
        foreach (self::APPLY_OPTIONS as $key => $label) {
            $column = 'allow_apply_' . $key;
            $enabled = Schema::hasColumn('events', $column)
                ? (bool) ($this->{$column} ?? true)
                : true;
            if ($enabled) {
                $options[$key] = $label;
            }
        }

        return $options;
    }

    public function allowsApply(string $type): bool
    {
        return array_key_exists($type, $this->enabledApplyOptions());
    }

    public function applicationsOpen(): bool
    {
        $now = now();
        if ($this->registration_open_at && $now->lt($this->registration_open_at)) {
            return false;
        }
        if ($this->registration_close_at && $now->gt($this->registration_close_at)) {
            return false;
        }

        return $this->isPublished() && $this->enabledApplyOptions() !== [];
    }

    public function locationLabel(): string
    {
        if ($this->resolvedEventType() === 'online_conference' || $this->location_type === 'online') {
            return 'Online conference';
        }
        if (filled($this->venue)) {
            return (string) $this->venue;
        }

        return $this->location_type === 'hybrid' ? 'Hybrid' : 'Physical conference';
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
