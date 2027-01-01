<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EventCertificate extends Model
{
    protected $table = 'event_certificates';

    public const CODE_PREFIX = 'EVC-';

    protected $fillable = [
        'event_id', 'event_application_id', 'user_id', 'template_id',
        'certificate_code', 'cert_type', 'recipient_name', 'event_title',
        'award_title', 'award_line',
        'cpd_hours', 'status', 'qr_payload', 'pdf_path',
        'issued_at', 'completion_date', 'issued_by', 'emailed_at',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'completion_date' => 'date',
        'emailed_at' => 'datetime',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('event_certificates')) {
                Schema::create('event_certificates', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('event_id')->index();
                    $table->unsignedBigInteger('event_application_id')->nullable()->index();
                    $table->unsignedBigInteger('user_id')->index();
                    $table->unsignedBigInteger('template_id')->nullable()->index();
                    $table->string('certificate_code', 64)->unique();
                    $table->string('cert_type', 80)->nullable();
                    $table->string('recipient_name', 180);
                    $table->string('event_title', 255);
                    $table->string('cpd_hours', 100)->nullable();
                    $table->string('status', 20)->default('issued')->index();
                    $table->string('qr_payload', 500)->nullable();
                    $table->string('pdf_path', 500)->nullable();
                    $table->timestamp('issued_at')->nullable();
                    $table->date('completion_date')->nullable();
                    $table->unsignedBigInteger('issued_by')->nullable();
                    $table->timestamp('emailed_at')->nullable();
                    $table->timestamps();
                });
            }
            if (Schema::hasTable('event_certificates') && ! Schema::hasColumn('event_certificates', 'award_title')) {
                Schema::table('event_certificates', function (Blueprint $table) {
                    $table->string('award_title', 255)->nullable()->after('event_title');
                });
            }
            if (Schema::hasTable('event_certificates') && ! Schema::hasColumn('event_certificates', 'award_line')) {
                Schema::table('event_certificates', function (Blueprint $table) {
                    $table->string('award_line', 255)->nullable()->after('award_title');
                });
            }

            return Schema::hasTable('event_certificates');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_certificates');
        }
    }

    public static function nextCertificateCode(): string
    {
        $n = 1;
        try {
            $codes = self::query()->where('certificate_code', 'like', self::CODE_PREFIX . '%')->pluck('certificate_code');
            foreach ($codes as $code) {
                if (preg_match('/^' . preg_quote(self::CODE_PREFIX, '/') . '(\d+)$/', (string) $code, $m)) {
                    $n = max($n, ((int) $m[1]) + 1);
                }
            }
        } catch (\Throwable $e) {
        }

        do {
            $code = self::CODE_PREFIX . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
            $taken = self::query()->where('certificate_code', $code)->exists();
            $n++;
        } while ($taken);

        return $code;
    }

    public function verifyUrl(): string
    {
        $url = url('/events/ecert-verify/' . rawurlencode((string) $this->certificate_code));
        $memberId = $this->memberId();
        if ($memberId !== '') {
            $url .= '?sid=' . rawurlencode($memberId);
        }

        return $url;
    }

    public function memberId(): string
    {
        $user = $this->relationLoaded('user') ? $this->user : $this->user()->first();
        if ($user && method_exists($user, 'eventMembershipNumber')) {
            return trim((string) $user->eventMembershipNumber());
        }

        return '';
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function application()
    {
        return $this->belongsTo(EventApplication::class, 'event_application_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function template()
    {
        return $this->belongsTo(CertificateTemplate::class, 'template_id');
    }
}
