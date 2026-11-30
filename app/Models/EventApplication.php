<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventApplication extends Model
{
    protected $table = 'event_applications';

    public const TYPES = ['attend', 'speak', 'sponsor', 'exhibit', 'award'];

    public const STATUSES = ['pending', 'approved', 'rejected', 'withdrawn'];

    public const PAYMENT_STATUSES = ['free', 'unpaid', 'paid', 'pending'];

    protected $fillable = [
        'event_id', 'user_id', 'apply_as', 'status', 'message',
        'organisation', 'job_title', 'reviewed_by', 'reviewed_at', 'admin_note',
        'event_package_id', 'currency', 'amount', 'payment_status', 'payment_id',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('event_applications')) {
                self::ensurePaymentColumns();

                return true;
            }
            Schema::create('event_applications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('apply_as', 40)->index();
                $table->string('status', 40)->default('pending')->index();
                $table->text('message')->nullable();
                $table->string('organisation', 180)->nullable();
                $table->string('job_title', 180)->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('admin_note')->nullable();
                $table->unsignedBigInteger('event_package_id')->nullable()->index();
                $table->string('currency', 8)->nullable();
                $table->decimal('amount', 12, 2)->default(0);
                $table->string('payment_status', 20)->default('pending')->index();
                $table->unsignedBigInteger('payment_id')->nullable();
                $table->timestamps();
                $table->unique(['event_id', 'user_id', 'apply_as']);
            });

            self::ensurePaymentColumns();

            return Schema::hasTable('event_applications');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_applications');
        }
    }

    public static function ensurePaymentColumns(): void
    {
        if (! Schema::hasTable('event_applications')) {
            return;
        }
        $columns = [
            'event_package_id' => fn (Blueprint $t) => $t->unsignedBigInteger('event_package_id')->nullable()->index()->after('admin_note'),
            'currency' => fn (Blueprint $t) => $t->string('currency', 8)->nullable()->after('event_package_id'),
            'amount' => fn (Blueprint $t) => $t->decimal('amount', 12, 2)->default(0)->after('currency'),
            'payment_status' => fn (Blueprint $t) => $t->string('payment_status', 20)->default('pending')->index()->after('amount'),
            'payment_id' => fn (Blueprint $t) => $t->unsignedBigInteger('payment_id')->nullable()->after('payment_status'),
        ];
        foreach ($columns as $name => $adder) {
            try {
                if (Schema::hasColumn('event_applications', $name)) {
                    continue;
                }
                Schema::table('event_applications', $adder);
            } catch (\Throwable $e) {
            }
        }
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'attend' => 'Attend',
            'speak' => 'Speak',
            'sponsor' => 'Sponsor',
            'exhibit' => 'Exhibit',
            'award' => 'Award nomination',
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
            'award' => 'event_award_nominee',
            default => null,
        };
    }

    public function feeLabel(): string
    {
        $amount = (float) ($this->amount ?? 0);
        $currency = strtoupper((string) ($this->currency ?: 'AED'));
        if ($amount <= 0) {
            return $currency . ' 0.00 (Free)';
        }

        return $currency . ' ' . number_format($amount, 2);
    }

    public function isPaidOrFree(): bool
    {
        return in_array($this->payment_status, ['paid', 'free'], true);
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function package()
    {
        return $this->belongsTo(EventPackage::class, 'event_package_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
