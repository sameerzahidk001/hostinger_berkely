<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventAgendaSession extends Model
{
    protected $table = 'event_agenda_sessions';

    public const SPEAKER_TYPES = [
        'host' => 'Host',
        'host_speaker' => 'Host & Speaker',
        'co_host' => 'Co-Host',
        'speaker' => 'Speaker',
        'guest_speaker' => 'Guest Speaker',
        'guest_of_honor' => 'Guest of Honor',
        'sponsor_speaker' => 'Sponsor Speaker',
        'moderator' => 'Moderator',
        'panelist' => 'Panelist',
    ];

    protected $fillable = [
        'event_id', 'day_date', 'starts_at', 'ends_at',
        'title', 'description', 'room', 'track',
        'speaker_ids', 'speaker_roles', 'sort_order',
    ];

    protected $casts = [
        'day_date' => 'date',
        'speaker_ids' => 'array',
        'speaker_roles' => 'array',
        'sort_order' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('event_agenda_sessions')) {
                self::ensureSpeakerRolesColumn();

                return true;
            }
            Schema::create('event_agenda_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->index();
                $table->date('day_date')->nullable()->index();
                $table->string('starts_at', 16)->nullable(); // HH:MM
                $table->string('ends_at', 16)->nullable();
                $table->string('title', 255);
                $table->text('description')->nullable();
                $table->string('room', 120)->nullable();
                $table->string('track', 120)->nullable();
                $table->json('speaker_ids')->nullable();
                $table->json('speaker_roles')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
            self::ensureSpeakerRolesColumn();

            return Schema::hasTable('event_agenda_sessions');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_agenda_sessions');
        }
    }

    public static function ensureSpeakerRolesColumn(): void
    {
        try {
            if (! Schema::hasTable('event_agenda_sessions')
                || Schema::hasColumn('event_agenda_sessions', 'speaker_roles')) {
                return;
            }
            Schema::table('event_agenda_sessions', function (Blueprint $table) {
                $table->json('speaker_roles')->nullable()->after('speaker_ids');
            });
        } catch (\Throwable $e) {
            // Live schema stays usable if the host blocks ALTER.
        }
    }

    public static function normalizeSpeakerType(?string $type): string
    {
        $key = strtolower(trim((string) $type));
        $key = str_replace([' ', '-', '&'], ['_', '_', ''], $key);
        $aliases = [
            'hostspeaker' => 'host_speaker',
            'host__speaker' => 'host_speaker',
            'cohost' => 'co_host',
            'guestspeaker' => 'guest_speaker',
            'guest_of_honour' => 'guest_of_honor',
            'guestofhonor' => 'guest_of_honor',
            'guestofhonour' => 'guest_of_honor',
            'sponsorspeaker' => 'sponsor_speaker',
            'guest_of_honour' => 'guest_of_honor',
        ];
        $key = $aliases[$key] ?? $key;

        return array_key_exists($key, self::SPEAKER_TYPES) ? $key : 'speaker';
    }

    public static function speakerTypeLabel(?string $type): string
    {
        $key = self::normalizeSpeakerType($type);

        return self::SPEAKER_TYPES[$key] ?? 'Speaker';
    }

    /** @return array<int, string> */
    public function speakerRoleMap(): array
    {
        self::ensureSpeakerRolesColumn();
        $roles = [];
        $raw = Schema::hasColumn('event_agenda_sessions', 'speaker_roles')
            ? ($this->speaker_roles ?? [])
            : [];
        if (! is_array($raw)) {
            $raw = [];
        }
        foreach ($raw as $id => $type) {
            $speakerId = (int) $id;
            if ($speakerId > 0) {
                $roles[$speakerId] = self::normalizeSpeakerType(is_string($type) ? $type : null);
            }
        }
        foreach ($this->speakerIdList() as $speakerId) {
            if (! isset($roles[$speakerId])) {
                $roles[$speakerId] = 'speaker';
            }
        }

        return $roles;
    }

    public function speakerTypeFor(int $speakerId): string
    {
        return $this->speakerRoleMap()[$speakerId] ?? 'speaker';
    }

    /** @return list<int> */
    public function speakerIdList(): array
    {
        return collect($this->speaker_ids ?? [])
            ->map(function ($id) {
                if (is_array($id)) {
                    return (int) ($id['id'] ?? 0);
                }

                return (int) $id;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function timeLabel(): string
    {
        $start = trim((string) $this->starts_at);
        $end = trim((string) $this->ends_at);
        if ($start === '' && $end === '') {
            return '';
        }
        if ($start !== '' && $end !== '') {
            return $start . ' - ' . $end;
        }

        return $start ?: $end;
    }

    /**
     * @return \Illuminate\Support\Collection<int, EventSpeaker>
     */
    public function linkedSpeakers()
    {
        $ids = collect($this->speakerIdList());
        if ($ids->isEmpty()) {
            return collect();
        }

        EventSpeaker::ensureNullableEventId();
        $roles = $this->speakerRoleMap();
        $speakers = EventSpeaker::query()
            ->with('user')
            ->whereIn('id', $ids->all())
            ->get()
            ->keyBy('id');

        return $ids->map(function ($id) use ($speakers, $roles) {
            $speaker = $speakers->get($id);
            if (! $speaker) {
                return null;
            }
            $speaker->agenda_role = $roles[$id] ?? 'speaker';

            return $speaker;
        })->filter()->values();
    }
}
