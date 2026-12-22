<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventAgendaSession extends Model
{
    protected $table = 'event_agenda_sessions';

    protected $fillable = [
        'event_id', 'day_date', 'starts_at', 'ends_at',
        'title', 'description', 'room', 'track',
        'speaker_ids', 'sort_order',
    ];

    protected $casts = [
        'day_date' => 'date',
        'speaker_ids' => 'array',
        'sort_order' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('event_agenda_sessions')) {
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
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });

            return Schema::hasTable('event_agenda_sessions');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_agenda_sessions');
        }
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
        $ids = collect($this->speaker_ids ?? [])->map(fn ($id) => (int) $id)->filter()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        EventSpeaker::ensureNullableEventId();

        return EventSpeaker::query()
            ->with('user')
            ->whereIn('id', $ids->all())
            ->where(function ($q) {
                $q->whereNull('event_id')->orWhere('event_id', $this->event_id);
            })
            ->orderBy('sort_order')
            ->get();
    }
}
