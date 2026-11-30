<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventApplication extends Model
{
    protected $table = 'event_applications';

    public const TYPES = ['attend', 'speak', 'sponsor', 'exhibit'];

    public const STATUSES = ['pending', 'approved', 'rejected', 'withdrawn'];

    protected $fillable = [
        'event_id', 'user_id', 'apply_as', 'status', 'message',
        'organisation', 'job_title', 'reviewed_by', 'reviewed_at', 'admin_note',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('event_applications')) {
                return true;
            }
            Schema::create('event_applications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('apply_as', 40)->index(); // attend|speak|sponsor|exhibit
                $table->string('status', 40)->default('pending')->index();
                $table->text('message')->nullable();
                $table->string('organisation', 180)->nullable();
                $table->string('job_title', 180)->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('admin_note')->nullable();
                $table->timestamps();
                $table->unique(['event_id', 'user_id', 'apply_as']);
            });

            return Schema::hasTable('event_applications');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_applications');
        }
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'attend' => 'Attend',
            'speak' => 'Speak',
            'sponsor' => 'Sponsor',
            'exhibit' => 'Exhibit',
            default => ucfirst($type),
        };
    }

    public static function roleForType(string $type): ?string
    {
        return match ($type) {
            'attend' => 'event_attendee',
            'speak' => 'event_speaker',
            'sponsor' => 'event_sponsor',
            'exhibit' => 'event_exhibitor',
            default => null,
        };
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
