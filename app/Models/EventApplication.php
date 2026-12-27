<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EventApplication extends Model
{
    protected $table = 'event_applications';

    public const TYPES = ['attend', 'speak', 'sponsor', 'exhibit', 'award', 'special'];

    public const STATUSES = ['pending', 'approved', 'rejected', 'withdrawn'];

    public const PAYMENT_STATUSES = ['free', 'unpaid', 'paid', 'pending'];

    protected $fillable = [
        'event_id', 'user_id', 'apply_as', 'status', 'message',
        'organisation', 'job_title', 'reviewed_by', 'reviewed_at', 'admin_note',
        'event_package_id', 'currency', 'amount', 'payment_status', 'payment_id',
        'ticket_code', 'ticket_issued_at', 'ticket_type_id',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'ticket_issued_at' => 'datetime',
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
                $table->string('ticket_code', 40)->nullable()->unique();
                $table->timestamp('ticket_issued_at')->nullable();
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
            'ticket_code' => fn (Blueprint $t) => $t->string('ticket_code', 40)->nullable()->unique()->after('payment_id'),
            'ticket_issued_at' => fn (Blueprint $t) => $t->timestamp('ticket_issued_at')->nullable()->after('ticket_code'),
            'ticket_type_id' => fn (Blueprint $t) => $t->unsignedBigInteger('ticket_type_id')->nullable()->index()->after('ticket_issued_at'),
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
        if (str_starts_with($type, 'special')) {
            return 'Special seat';
        }

        return match ($type) {
            'attend' => 'Attendee',
            'speak' => 'Speaker',
            'sponsor' => 'Sponsor',
            'exhibit' => 'Exhibitor',
            'award' => 'Award nominee',
            default => ucfirst($type),
        };
    }

    public static function roleForType(string $type): ?string
    {
        if (str_starts_with($type, 'special')) {
            return 'event_attendee';
        }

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

    public function canIssueTicket(): bool
    {
        return $this->status === 'approved';
    }

    public function issueApprovedTicket(): void
    {
        $this->approveAndIssueIfPaid();
        if ($this->canIssueTicket()) {
            $this->ensureTicket();
        }
    }

    public function approveAndIssueIfPaid(): void
    {
        if ($this->payment_status !== 'paid') {
            return;
        }
        if (in_array((string) $this->status, ['withdrawn', 'rejected'], true)) {
            return;
        }

        if ($this->status !== 'approved') {
            $this->status = 'approved';
            $this->reviewed_at = $this->reviewed_at ?: now();
            $this->save();
        }

        $this->assignParticipationRoleIfEligible();
        $this->loadMissing(['event', 'user']);
        if ($this->event) {
            app(\App\Http\Controllers\Admin\EventApplicationController::class)->onApproved($this->event, $this);
        }
        if ($this->canIssueTicket()) {
            $this->ensureTicket();
        }
    }

    public function assignParticipationRoleIfEligible(): void
    {
        if (in_array((string) $this->status, ['withdrawn', 'rejected'], true) || ! $this->isPaidOrFree()) {
            return;
        }

        \App\Services\EventRoleService::ensureRoles();
        $roleName = self::roleForType((string) $this->apply_as);
        $user = $this->relationLoaded('user') ? $this->user : $this->user()->first();
        if (! $user || ! $roleName || ! Schema::hasTable('roles')) {
            return;
        }

        $role = \App\Models\Role::query()->where('name', $roleName)->first();
        if ($role && ! $user->roles()->where('roles.id', $role->id)->exists()) {
            $user->roles()->attach($role->id);
        }
    }

    public function memberTypeLabel(): string
    {
        $user = $this->relationLoaded('user') ? $this->user : $this->user()->first();
        if ($user && method_exists($user, 'eventMembershipTypeLabel')) {
            return $user->eventMembershipTypeLabel();
        }

        return 'Standard Member';
    }

    public function specialTicketTypeId(): int
    {
        if (Schema::hasColumn('event_applications', 'ticket_type_id') && (int) ($this->ticket_type_id ?? 0) > 0) {
            return (int) $this->ticket_type_id;
        }
        $applyAs = (string) $this->apply_as;
        if (str_starts_with($applyAs, 'special:')) {
            return (int) substr($applyAs, 8);
        }

        return 0;
    }

    public function resolvedTicketType(): ?\App\Models\EventTicketType
    {
        $specialId = $this->specialTicketTypeId();
        if ($specialId > 0 && class_exists(\App\Models\EventTicketType::class) && \App\Models\EventTicketType::ensureTable()) {
            $specialType = \App\Models\EventTicketType::query()->find($specialId);
            if ($specialType) {
                return $specialType;
            }
        }

        $user = $this->relationLoaded('user') ? $this->user : $this->user()->first();

        return $user && class_exists(\App\Models\EventTicketType::class)
            ? \App\Models\EventTicketType::forUser($user)
            : null;
    }

    public function ticketTypeLabel(): string
    {
        $specialId = $this->specialTicketTypeId();
        if ($specialId > 0 && class_exists(\App\Models\EventTicketType::class) && \App\Models\EventTicketType::ensureTable()) {
            $specialType = \App\Models\EventTicketType::query()->find($specialId);
            if ($specialType && filled($specialType->name)) {
                return (string) $specialType->name;
            }
        }

        $user = $this->relationLoaded('user') ? $this->user : $this->user()->first();
        if ($user && class_exists(\App\Models\EventTicketType::class)) {
            $ticketType = \App\Models\EventTicketType::forUser($user);
            if ($ticketType && filled($ticketType->name)) {
                return (string) $ticketType->name;
            }
        }

        return '—';
    }

    public function registeredAtLabel(): string
    {
        $when = $this->created_at;
        if (! $when) {
            return '—';
        }
        $event = $this->relationLoaded('event') ? $this->event : $this->event()->first();
        $tz = optional($event)->timezone ?: config('app.timezone');

        return $when->timezone($tz)->format('d M Y, H:i') . ($tz ? ' ' . $tz : '');
    }

    public function ticketIssuedAtLabel(): string
    {
        $ticketApp = $this->eventTicketApplication();
        if (! $ticketApp || ! $ticketApp->hasTicket() || ! $ticketApp->ticket_issued_at) {
            return '—';
        }
        $event = $this->relationLoaded('event') ? $this->event : $this->event()->first();
        $tz = optional($event)->timezone ?: config('app.timezone');

        return $ticketApp->ticket_issued_at->timezone($tz)->format('d M Y, H:i') . ($tz ? ' ' . $tz : '');
    }

    public function hasTicket(): bool
    {
        return Schema::hasColumn('event_applications', 'ticket_code')
            && trim((string) ($this->ticket_code ?? '')) !== '';
    }

    public function eventTicketApplication(): ?self
    {
        $existing = $this->existingEventTicketApplication();
        if ($existing) {
            return $existing;
        }

        return $this->hasTicket() ? $this : null;
    }

    public function existingEventTicketApplication(): ?self
    {
        self::ensurePaymentColumns();
        if (! Schema::hasColumn('event_applications', 'ticket_code') || ! $this->user_id || ! $this->event_id) {
            return $this->hasTicket() ? $this : null;
        }

        return self::query()
            ->where('user_id', $this->user_id)
            ->where('event_id', $this->event_id)
            ->whereNotNull('ticket_code')
            ->where('ticket_code', '!=', '')
            ->orderBy('id')
            ->first();
    }

    public function ensureTicket(bool $force = false): ?string
    {
        self::ensurePaymentColumns();
        if (! Schema::hasColumn('event_applications', 'ticket_code')) {
            return null;
        }
        $existing = $this->existingEventTicketApplication();
        if ($existing && (int) $existing->id !== (int) $this->id) {
            return $existing->ticket_code;
        }
        if (! $force && ! $this->canIssueTicket()) {
            return $this->hasTicket() ? $this->ticket_code : null;
        }
        if ($this->hasTicket() && ! $force) {
            return $this->ticket_code;
        }

        do {
            $code = 'EVT-' . strtoupper(Str::random(10));
        } while (self::query()->where('ticket_code', $code)->where('id', '!=', $this->id)->exists());

        $this->ticket_code = $code;
        $this->ticket_issued_at = now();
        $this->save();

        return $code;
    }

    public function ticketVerifyUrl(): ?string
    {
        $ticketApp = $this->eventTicketApplication();
        if (! $ticketApp || ! $ticketApp->hasTicket()) {
            return null;
        }

        return url('/events/ticket/verify/' . rawurlencode((string) $ticketApp->ticket_code));
    }

    public function ticketPortalUrl(): ?string
    {
        $ticketApp = $this->eventTicketApplication();
        if (! $ticketApp || ! $ticketApp->hasTicket()) {
            return null;
        }

        return url('/events/tickets/' . (int) $ticketApp->id);
    }

    public function qrImageUrl(int $size = 220): ?string
    {
        $verify = $this->ticketVerifyUrl();
        if (! $verify) {
            return null;
        }

        return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size . '&data=' . rawurlencode($verify);
    }

    public function ensureQrImageFile(): ?string
    {
        $code = trim((string) ($this->ticket_code ?? ''));
        $verify = $this->ticketVerifyUrl();
        if ($code === '' || ! $verify) {
            return null;
        }

        $dir = public_path('images/events/tickets/qr');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $path = $dir . DIRECTORY_SEPARATOR . $code . '.png';
        $relative = 'images/events/tickets/qr/' . $code . '.png';
        if (is_file($path) && filesize($path) > 0) {
            return $relative;
        }

        try {
            $response = Http::timeout(12)->get('https://api.qrserver.com/v1/create-qr-code/', [
                'size' => '280x280',
                'data' => $verify,
            ]);
            if ($response->successful() && $response->body() !== '') {
                file_put_contents($path, $response->body());

                return $relative;
            }
        } catch (\Throwable $e) {
        }

        return null;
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
