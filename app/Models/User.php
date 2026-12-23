<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'mobile_number',
        'password',
        'short_description',
        'image',
        'gender',
        'date_of_birth',
        'address',
        'post_code',
        'nationality',
        'city',
        'latitude',
        'longitude',
        'country',
        'experience',
        'education',
        'expertise',
        'professional_qualifications',
        'executive_experience',
        'training_expertise',
        'corporate_training',
        'institutions',
        'teaching_methodology',
        'teaching_recognition',
        'availability',
        'linkedin',
        'long_description',
        'dbs_background',
        'instructor_showcase',
        'ip_address',
        'approved',
        'is_on_web',
        'student_id',
        'student_number',
        'journal_profile',
        'event_profile',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::created(function (User $user) {
            $user->ensureFixedStudentId();
        });
    }

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'journal_profile' => 'array',
        'event_profile' => 'array',
    ];

    public static function ensureJournalProfileColumn(): bool
    {
        try {
            if (! Schema::hasTable('users')) {
                return false;
            }
            if (Schema::hasColumn('users', 'journal_profile')) {
                return true;
            }
            Schema::table('users', function (Blueprint $table) {
                $table->json('journal_profile')->nullable();
            });

            return Schema::hasColumn('users', 'journal_profile');
        } catch (\Throwable $e) {
            return Schema::hasColumn('users', 'journal_profile');
        }
    }

    public static function ensureEventProfileColumn(): bool
    {
        try {
            if (! Schema::hasTable('users')) {
                return false;
            }
            if (Schema::hasColumn('users', 'event_profile')) {
                return true;
            }
            Schema::table('users', function (Blueprint $table) {
                $table->json('event_profile')->nullable();
            });

            return Schema::hasColumn('users', 'event_profile');
        } catch (\Throwable $e) {
            return Schema::hasColumn('users', 'event_profile');
        }
    }

    public function eventProfile(string $key = null, $default = null)
    {
        $profile = is_array($this->event_profile) ? $this->event_profile : [];
        if ($key === null) {
            return $profile;
        }

        return $profile[$key] ?? $default;
    }

    public function eventMembershipNumber(): string
    {
        return 'BEM-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function eventMembershipTypeLabel(): string
    {
        if (class_exists(\App\Models\EventMembershipType::class)) {
            return \App\Models\EventMembershipType::labelForUser($this);
        }

        $plan = strtolower(trim((string) $this->eventProfile('membership_type', '')));
        if (in_array($plan, ['paid', 'paid_member', 'paid-member', 'premium'], true)) {
            return 'Paid Member';
        }

        return 'Standard Member';
    }

    public function eventMembershipExpiryLabel(): string
    {
        if (class_exists(\App\Services\EventMembershipService::class)) {
            return \App\Services\EventMembershipService::expiryLabel($this);
        }

        $raw = trim((string) $this->eventProfile('membership_expires_at', ''));
        if ($raw === '') {
            return '—';
        }

        try {
            return \Carbon\Carbon::parse($raw)->format('d M Y');
        } catch (\Throwable $e) {
            return '—';
        }
    }

    public function eventMembershipBadgeUrl(): ?string
    {
        if (! class_exists(\App\Models\EventMembershipType::class)) {
            return null;
        }

        $type = \App\Models\EventMembershipType::typeForUser($this);

        return $type && method_exists($type, 'badgeUrl') ? $type->badgeUrl() : null;
    }

    public function eventMembershipCardBackgroundUrl(): ?string
    {
        if (! class_exists(\App\Models\EventMembershipType::class)) {
            return null;
        }

        $type = \App\Models\EventMembershipType::typeForUser($this);

        return $type && method_exists($type, 'cardBackgroundUrl') ? $type->cardBackgroundUrl() : null;
    }

    public function eventMembershipCardBackgroundIsLight(): bool
    {
        if (! class_exists(\App\Models\EventMembershipType::class)) {
            return false;
        }

        $type = \App\Models\EventMembershipType::typeForUser($this);

        return $type && method_exists($type, 'cardBackgroundIsLight') ? $type->cardBackgroundIsLight() : false;
    }

    public function eventMembershipTypeSlug(): string
    {
        $plan = strtolower(trim((string) $this->eventProfile('membership_type', '')));
        if ($plan === '' || in_array($plan, ['standard', 'standard_member', 'standard-member'], true)) {
            return 'standard-member';
        }
        if (in_array($plan, ['paid', 'paid_member', 'premium'], true)) {
            return 'paid-member';
        }

        return $plan;
    }

    public function setEventMembershipType(string $slug): void
    {
        self::ensureEventProfileColumn();
        $profile = is_array($this->event_profile) ? $this->event_profile : [];
        $profile['membership_type'] = strtolower(trim($slug)) ?: 'standard-member';
        $this->event_profile = $profile;
    }

    /** pending | approved | hidden — missing/unknown treated as pending (not public). */
    public function eventPublicProfileStatus(): string
    {
        $status = strtolower(trim((string) $this->eventProfile('public_status', 'pending')));

        return in_array($status, ['pending', 'approved', 'hidden'], true) ? $status : 'pending';
    }

    public function eventPublicProfileIsVisible(): bool
    {
        return $this->eventPublicProfileStatus() === 'approved';
    }

    public function setEventPublicProfileStatus(string $status, ?int $actorId = null): void
    {
        self::ensureEventProfileColumn();
        $status = strtolower(trim($status));
        if (! in_array($status, ['pending', 'approved', 'hidden'], true)) {
            $status = 'pending';
        }

        $profile = is_array($this->event_profile) ? $this->event_profile : [];
        $profile['public_status'] = $status;
        if ($status === 'approved') {
            $profile['public_approved_at'] = now()->toIso8601String();
            $profile['public_approved_by'] = $actorId;
        } else {
            $profile['public_approved_at'] = null;
            $profile['public_approved_by'] = null;
        }
        $this->event_profile = $profile;
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_has_roles');
    }

    public function hasPermission($permission)
    {
        return $this->roles()->whereHas('permissions', function ($query) use ($permission) {
            $query->where('name', $permission);
        })->exists();
    }

    public function countryarray()
    {
        return $this->belongsTo(Country::class, 'country', 'iso_code');
    }

    public function displayCountryName(): string
    {
        try {
            $related = $this->relationLoaded('countryarray') ? $this->countryarray : $this->countryarray()->first();
            $name = trim((string) ($related->name ?? ''));
            if ($name !== '') {
                return $name;
            }
        } catch (\Throwable $e) {
        }

        $raw = trim((string) ($this->country ?? ''));
        if ($raw === '') {
            return '—';
        }

        try {
            if (class_exists(Country::class) && \Illuminate\Support\Facades\Schema::hasTable('countries')) {
                $found = Country::query()
                    ->where('iso_code', $raw)
                    ->orWhere('name', $raw)
                    ->value('name');
                if (! empty($found)) {
                    return (string) $found;
                }
            }
        } catch (\Throwable $e) {
        }

        return $raw;
    }

    public function displayNationality(): string
    {
        $raw = trim((string) ($this->nationality ?? ''));

        return $raw !== '' ? $raw : '—';
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'user_id');
    }

    public function courses()
    {
        return $this->hasMany(Course::class, 'instructor_id');
    }

    public static function teachingMethodologyOptions(): array
    {
        return [
            'online_live_batch' => 'Online Live Classes for Batch',
            'on_campus' => 'On Campus (Face to Face)',
            'one_to_one_online' => 'One-to-one Individually Focused Online Live Classes',
        ];
    }

    public static function teachingRecognitionOptions(): array
    {
        return [
            'afhea' => 'Associate Fellowship of Advance HE (AFHEA)',
            'fhea' => 'Fellowship of Advance HE (FHEA)',
            'sfhea' => 'Senior Fellowship of Advance HE (SFHEA)',
            'pfhea' => 'Principal Fellowship of Advance HE (PFHEA)',
            'qtls' => 'Qualified Teacher Learning and Skills (QTLS)',
            'qts' => 'Qualified Teacher Status (QTS)',
            'level5_diploma_teaching' => 'Level 5 Diploma in Teaching (Further Education and Skills)',
            'pgce' => 'Postgraduate Certificate in Education (PGCE)',
            'certed' => 'Certificate in Education (CertEd)',
            'celta' => 'CELTA – Certificate in Teaching English to Speakers of Other Languages',
            'delta' => 'DELTA – Diploma in Teaching English to Speakers of Other Languages',
            'tkt' => 'TKT – Teaching Knowledge Test',
            'oct' => 'Ontario Certified Teacher (OCT)',
            'provincial_canada' => 'Provincial Teacher Certification (Canada)',
            'state_usa' => 'State Teacher Certification / Teaching License (USA)',
            'teacher_registration_australia' => 'Teacher Registration (Australia)',
            'teaching_council_ireland' => 'Teaching Council Registration (Ireland)',
        ];
    }

    public function educationList(): array
    {
        $raw = $this->education ?? null;
        if (is_array($raw)) {
            return array_values(array_filter(array_map(static fn ($v) => trim((string) $v), $raw), static fn ($v) => $v !== ''));
        }
        $decoded = json_decode((string) $raw, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map(static fn ($v) => trim((string) $v), $decoded), static fn ($v) => $v !== ''));
        }
        $plain = trim((string) $raw);

        return $plain !== '' ? [$plain] : [];
    }

    public function professionalQualificationsList(): array
    {
        $raw = $this->professional_qualifications ?? null;
        if (is_array($raw)) {
            return array_values(array_filter(array_map(static fn ($v) => trim((string) $v), $raw), static fn ($v) => $v !== ''));
        }
        $decoded = json_decode((string) $raw, true);
        if (is_array($decoded)) {
            return array_values(array_filter(array_map(static fn ($v) => trim((string) $v), $decoded), static fn ($v) => $v !== ''));
        }
        $plain = trim((string) $raw);

        return $plain !== '' ? [$plain] : [];
    }

    public function expertiseList(): array
    {
        $raw = $this->expertise ?? null;
        if (is_array($raw)) {
            return array_values(array_filter(array_map('strval', $raw)));
        }
        $decoded = json_decode((string) $raw, true);

        return is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];
    }

    public function teachingMethodologyList(): array
    {
        $raw = $this->teaching_methodology ?? null;
        if (is_array($raw)) {
            return array_values(array_filter(array_map('strval', $raw)));
        }
        $decoded = json_decode((string) $raw, true);

        return is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];
    }

    public function teachingRecognitionList(): array
    {
        $raw = $this->teaching_recognition ?? null;
        if (is_array($raw)) {
            return array_values(array_filter(array_map('strval', $raw)));
        }
        $decoded = json_decode((string) $raw, true);

        return is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];
    }

    /**
     * @return list<string>
     */
    public function teachingRecognitionLabels(): array
    {
        $selected = $this->teachingRecognitionList();
        if ($selected === []) {
            return [];
        }

        return array_values(array_intersect_key(
            self::teachingRecognitionOptions(),
            array_flip($selected)
        ));
    }

    public function availabilityData(): array
    {
        $raw = $this->availability ?? null;
        if (is_array($raw)) {
            return $raw;
        }
        $decoded = json_decode((string) $raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    public static function ensureInstructorExtraColumns(): bool
    {
        if (! Schema::hasTable('users')) {
            return false;
        }

        $needed = [
            'expertise',
            'teaching_methodology',
            'teaching_recognition',
            'availability',
            'long_description',
            'professional_qualifications',
            'executive_experience',
            'training_expertise',
            'corporate_training',
            'institutions',
            'dbs_background',
            'instructor_showcase',
            'lms_permissions',
        ];
        $missing = array_values(array_filter($needed, fn ($col) => ! Schema::hasColumn('users', $col)));
        if ($missing !== []) {
            Schema::table('users', function (Blueprint $table) use ($missing) {
                if (in_array('expertise', $missing, true)) {
                    $table->text('expertise')->nullable();
                }
                if (in_array('teaching_methodology', $missing, true)) {
                    $table->text('teaching_methodology')->nullable();
                }
                if (in_array('teaching_recognition', $missing, true)) {
                    $table->text('teaching_recognition')->nullable();
                }
                if (in_array('availability', $missing, true)) {
                    $table->text('availability')->nullable();
                }
                if (in_array('long_description', $missing, true)) {
                    $table->longText('long_description')->nullable();
                }
                if (in_array('professional_qualifications', $missing, true)) {
                    $table->text('professional_qualifications')->nullable();
                }
                if (in_array('executive_experience', $missing, true)) {
                    $table->longText('executive_experience')->nullable();
                }
                if (in_array('training_expertise', $missing, true)) {
                    $table->longText('training_expertise')->nullable();
                }
                if (in_array('corporate_training', $missing, true)) {
                    $table->longText('corporate_training')->nullable();
                }
                if (in_array('institutions', $missing, true)) {
                    $table->longText('institutions')->nullable();
                }
                if (in_array('dbs_background', $missing, true)) {
                    $table->longText('dbs_background')->nullable();
                }
                if (in_array('instructor_showcase', $missing, true)) {
                    $table->longText('instructor_showcase')->nullable();
                }
                if (in_array('lms_permissions', $missing, true)) {
                    $table->text('lms_permissions')->nullable();
                }
            });
        }

        // Teaching & Academic Experience / Professional Profile use CKEditor — varchar truncates saves.
        foreach (['experience', 'short_description'] as $column) {
            if (! Schema::hasColumn('users', $column)) {
                continue;
            }
            $type = strtolower((string) Schema::getColumnType('users', $column));
            if (in_array($type, ['text', 'longtext', 'mediumtext'], true)) {
                continue;
            }
            try {
                DB::statement("ALTER TABLE `users` MODIFY `{$column}` LONGTEXT NULL");
            } catch (\Throwable $e) {
                // Hostinger may already have widened the column.
            }
        }

        return true;
    }

    /**
     * Hostinger deploys often skip artisan migrate; ensure map coordinates exist.
     */
    public static function ensureLatLngColumns(): bool
    {
        if (! Schema::hasTable('users')) {
            return false;
        }

        $needLat = ! Schema::hasColumn('users', 'latitude');
        $needLng = ! Schema::hasColumn('users', 'longitude');
        if (! $needLat && ! $needLng) {
            return true;
        }

        Schema::table('users', function (Blueprint $table) use ($needLat, $needLng) {
            if ($needLat) {
                $table->decimal('latitude', 10, 7)->nullable()->after('city');
            }
            if ($needLng) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
        });

        return Schema::hasColumn('users', 'latitude') && Schema::hasColumn('users', 'longitude');
    }

    public static function ensureStudentNumberColumn(): bool
    {
        return static::ensureStudentIdColumn();
    }

    public static function ensureStudentIdColumn(): bool
    {
        if (! Schema::hasTable('users')) {
            return false;
        }
        if (! Schema::hasColumn('users', 'student_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('student_id', 20)->nullable();
            });
        }
        if (! Schema::hasColumn('users', 'student_number')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('student_number', 20)->nullable();
            });
        }

        return Schema::hasColumn('users', 'student_id');
    }

    public static function backfillMissingStudentIds(): void
    {
        if (! static::ensureStudentIdColumn()) {
            return;
        }

        $query = static::query();
        $query->where(function ($outer) {
            $outer->whereNull('student_id')->orWhere('student_id', '');
            if (Schema::hasColumn('users', 'student_number')) {
                $outer->orWhereNull('student_number')->orWhere('student_number', '');
            }
        });

        foreach ($query->orderBy('id')->cursor() as $user) {
            $user->ensureFixedStudentId();
        }
    }

    public function studentIdValue(): string
    {
        return static::normalizeBsbStudentId((string) ($this->student_id ?? ''))
            ?: static::normalizeBsbStudentId((string) ($this->student_number ?? ''));
    }

    public function ensureFixedStudentId(): string
    {
        if (! static::ensureStudentIdColumn()) {
            return '';
        }

        $existing = $this->studentIdValue();
        if ($existing !== '') {
            $this->writeStudentId($existing);

            return $existing;
        }

        $next = static::nextBsbStudentId();
        $this->writeStudentId($next);

        return $next;
    }

    protected function writeStudentId(string $value): void
    {
        $dirty = false;
        if (Schema::hasColumn('users', 'student_id') && (string) ($this->student_id ?? '') !== $value) {
            $this->student_id = $value;
            $dirty = true;
        }
        if (Schema::hasColumn('users', 'student_number') && (string) ($this->student_number ?? '') !== $value) {
            $this->student_number = $value;
            $dirty = true;
        }
        if ($dirty) {
            $this->save();
        }
    }

    public static function normalizeBsbStudentId(string $value): string
    {
        $value = strtoupper(trim($value));
        if (preg_match('/^BSB(\d{1,7})$/', $value, $m)) {
            return 'BSB' . str_pad($m[1], 7, '0', STR_PAD_LEFT);
        }

        return '';
    }

    public static function nextBsbStudentId(): string
    {
        static $seq = null;
        if ($seq === null) {
            $seq = 0;
            $scans = [
                ['users', 'student_id'],
                ['users', 'student_number'],
                ['lms_certificates', 'student_number'],
                ['student_completions', 'student_number'],
            ];
            foreach ($scans as [$table, $column]) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                    continue;
                }
                $values = DB::table($table)->where($column, 'like', 'BSB%')->pluck($column);
                foreach ($values as $value) {
                    $normalized = static::normalizeBsbStudentId((string) $value);
                    $n = $normalized === '' ? 0 : (int) substr($normalized, 3);
                    if ($n > $seq) {
                        $seq = $n;
                    }
                }
            }
        }
        $seq++;
        if ($seq > 9999999) {
            $seq = 9999999;
        }

        return 'BSB' . str_pad((string) $seq, 7, '0', STR_PAD_LEFT);
    }

    public function hasMapLocation(): bool
    {
        return $this->latitude !== null
            && $this->longitude !== null
            && is_numeric($this->latitude)
            && is_numeric($this->longitude);
    }

    public static function encodeListField(?array $items): string
    {
        $clean = array_values(array_filter(
            array_map(static fn ($v) => trim((string) $v), $items ?? []),
            static fn ($v) => $v !== ''
        ));

        return json_encode($clean);
    }

    public static function teachingAvailabilitySlots(): array
    {
        return [
            'before_work' => 'Before Work',
            'morning' => 'Morning',
            'afternoon' => 'Afternoon',
            'after_work' => 'After Work',
            'evening' => 'Evening',
            'overnight' => 'Overnight',
        ];
    }

    public static function teachingAvailabilityDays(): array
    {
        return [
            'MO' => 'Mon',
            'TU' => 'Tue',
            'WE' => 'Wed',
            'TH' => 'Thu',
            'FR' => 'Fri',
            'SA' => 'Sat',
            'SU' => 'Sun',
        ];
    }

    public static function encodeAvailabilityField(?array $data): string
    {
        $data = $data ?? [];
        $flexible = in_array($data['flexible'] ?? 'no', [true, 1, '1', 'yes', 'Yes'], true) ? 'yes' : 'no';
        $slotKeys = array_keys(self::teachingAvailabilitySlots());
        $dayKeys = array_keys(self::teachingAvailabilityDays());
        $grid = [];
        $rawGrid = is_array($data['grid'] ?? null) ? $data['grid'] : [];

        foreach ($dayKeys as $day) {
            $dayData = is_array($rawGrid[$day] ?? null) ? $rawGrid[$day] : [];
            $row = [];
            foreach ($slotKeys as $slot) {
                $on = in_array($dayData[$slot] ?? null, [true, 1, '1', 'on', 'yes'], true);
                if ($on) {
                    $row[$slot] = true;
                }
            }
            if ($row !== []) {
                $grid[$day] = $row;
            }
        }

        // Prefer new grid when posted; keep legacy fields only if no grid posted.
        if ($grid !== [] || ($data['type'] ?? '') === 'grid' || array_key_exists('grid', $data)) {
            return json_encode([
                'type' => 'grid',
                'grid' => $grid,
                'flexible' => $flexible,
            ]);
        }

        $frequency = ($data['frequency'] ?? 'particular') === 'daily' ? 'daily' : 'particular';
        $days = array_values(array_filter(array_map('strval', (array) ($data['days'] ?? []))));
        $days = array_values(array_intersect($days, $dayKeys));
        if ($frequency === 'daily') {
            $days = [];
        }

        $daySlots = [];
        $rawSlots = is_array($data['day_slots'] ?? null) ? $data['day_slots'] : [];
        foreach ($days as $code) {
            $slot = is_array($rawSlots[$code] ?? null) ? $rawSlots[$code] : [];
            $start = trim((string) ($slot['start_time'] ?? ''));
            $end = trim((string) ($slot['end_time'] ?? ''));
            $tz = trim((string) ($slot['timezone'] ?? ($data['timezone'] ?? 'Asia/Dubai')));
            if ($tz === '') {
                $tz = 'Asia/Dubai';
            }
            if ($start === '' && $end === '') {
                continue;
            }
            $daySlots[$code] = [
                'start_time' => $start,
                'end_time' => $end,
                'timezone' => $tz,
            ];
        }

        return json_encode([
            'frequency' => $frequency,
            'days' => $days,
            'day_slots' => $daySlots,
            'start_time' => (string) ($data['start_time'] ?? ''),
            'end_time' => (string) ($data['end_time'] ?? ''),
            'timezone' => (string) ($data['timezone'] ?? 'Asia/Dubai'),
            'flexible' => $flexible,
        ]);
    }

    /**
     * Day × period availability matrix for the Teaching Availability table.
     *
     * @return array<string, array<string, bool>>
     */
    public function availabilityGrid(): array
    {
        $availability = $this->availabilityData();
        $slotKeys = array_keys(self::teachingAvailabilitySlots());
        $dayKeys = array_keys(self::teachingAvailabilityDays());
        $matrix = [];
        foreach ($dayKeys as $day) {
            $matrix[$day] = array_fill_keys($slotKeys, false);
        }

        $grid = is_array($availability['grid'] ?? null) ? $availability['grid'] : null;
        if ($grid) {
            foreach ($dayKeys as $day) {
                $row = is_array($grid[$day] ?? null) ? $grid[$day] : [];
                foreach ($slotKeys as $slot) {
                    $matrix[$day][$slot] = in_array($row[$slot] ?? false, [true, 1, '1', 'on', 'yes'], true);
                }
            }

            return $matrix;
        }

        // Legacy: map old day/time availability into coarse slots.
        $days = $availability['days'] ?? [];
        if (($availability['frequency'] ?? '') === 'daily') {
            $days = $dayKeys;
        }
        $legacySlots = is_array($availability['day_slots'] ?? null) ? $availability['day_slots'] : [];
        foreach ((array) $days as $day) {
            $day = (string) $day;
            if (! isset($matrix[$day])) {
                continue;
            }
            $slot = is_array($legacySlots[$day] ?? null) ? $legacySlots[$day] : [];
            $hasTime = filled($slot['start_time'] ?? null) || filled($slot['end_time'] ?? null)
                || filled($availability['start_time'] ?? null) || filled($availability['end_time'] ?? null);
            if ($hasTime || $days !== []) {
                $matrix[$day]['morning'] = true;
                $matrix[$day]['afternoon'] = true;
            }
        }

        return $matrix;
    }

    public function hasAvailabilityGrid(): bool
    {
        foreach ($this->availabilityGrid() as $row) {
            foreach ($row as $on) {
                if ($on) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Match teaching availability grid for faculty search (day and/or period).
     */
    public function isAvailableForTeachingSlot(?string $day = null, ?string $period = null): bool
    {
        $day = $day ? strtoupper(trim($day)) : null;
        $period = $period ? strtolower(trim($period)) : null;
        $grid = $this->availabilityGrid();

        if ($day && $period) {
            return ! empty($grid[$day][$period]);
        }

        if ($day) {
            foreach (($grid[$day] ?? []) as $on) {
                if ($on) {
                    return true;
                }
            }

            return false;
        }

        if ($period) {
            foreach ($grid as $row) {
                if (! empty($row[$period])) {
                    return true;
                }
            }

            return false;
        }

        return $this->hasAvailabilityGrid();
    }

    /**
     * Human-readable availability lines for public / view profile (legacy + grid summary).
     *
     * @return list<string>
     */
    public function availabilityDisplayLines(): array
    {
        $availability = $this->availabilityData();
        if ($availability === []) {
            return [];
        }

        if (($availability['type'] ?? '') === 'grid' || isset($availability['grid'])) {
            if (! $this->hasAvailabilityGrid()) {
                return [];
            }
            $days = self::teachingAvailabilityDays();
            $slots = self::teachingAvailabilitySlots();
            $lines = [];
            foreach ($this->availabilityGrid() as $day => $row) {
                $on = [];
                foreach ($row as $slot => $active) {
                    if ($active) {
                        $on[] = $slots[$slot] ?? $slot;
                    }
                }
                if ($on !== []) {
                    $lines[] = ($days[$day] ?? $day) . ': ' . implode(', ', $on);
                }
            }
            if (in_array($availability['flexible'] ?? 'no', ['yes', true, 1, '1'], true) && $lines !== []) {
                $lines[count($lines) - 1] .= ' · Flexible';
            }

            return $lines;
        }

        $dayCodes = self::teachingAvailabilityDays();
        $flexible = in_array($availability['flexible'] ?? 'no', ['yes', true, 1, '1'], true);
        $lines = [];

        if (($availability['frequency'] ?? '') === 'daily') {
            $time = trim(($availability['start_time'] ?? '') . (($availability['start_time'] ?? '') && ($availability['end_time'] ?? '') ? ' – ' : '') . ($availability['end_time'] ?? ''));
            $tz = trim((string) ($availability['timezone'] ?? ''));
            $line = 'Daily';
            if ($time !== '') {
                $line .= ' · ' . $time;
            }
            if ($tz !== '') {
                $line .= ' (' . $tz . ')';
            }
            if ($flexible) {
                $line .= ' · Flexible';
            }
            if ($time !== '' || $tz !== '') {
                $lines[] = $line;
            }

            return $lines;
        }

        $days = $availability['days'] ?? [];
        $slots = is_array($availability['day_slots'] ?? null) ? $availability['day_slots'] : [];
        $legacyStart = trim((string) ($availability['start_time'] ?? ''));
        $legacyEnd = trim((string) ($availability['end_time'] ?? ''));
        $legacyTz = trim((string) ($availability['timezone'] ?? ''));

        foreach ((array) $days as $code) {
            $code = (string) $code;
            $label = $dayCodes[$code] ?? $code;
            $slot = is_array($slots[$code] ?? null) ? $slots[$code] : [];
            $start = trim((string) ($slot['start_time'] ?? $legacyStart));
            $end = trim((string) ($slot['end_time'] ?? $legacyEnd));
            $tz = trim((string) ($slot['timezone'] ?? $legacyTz));
            $time = trim($start . ($start && $end ? ' – ' : '') . $end);
            if ($time === '' && $tz === '') {
                continue;
            }
            $line = $label;
            if ($time !== '') {
                $line .= ' · ' . $time;
            }
            if ($tz !== '') {
                $line .= ' (' . $tz . ')';
            }
            $lines[] = $line;
        }

        if ($lines === [] && ($legacyStart !== '' || $legacyEnd !== '')) {
            $time = trim($legacyStart . ($legacyStart && $legacyEnd ? ' – ' : '') . $legacyEnd);
            $line = collect((array) $days)->map(fn ($d) => $dayCodes[$d] ?? $d)->filter()->implode(', ');
            $line = ($line !== '' ? $line : 'Particular days') . ($time !== '' ? ' · ' . $time : '');
            if ($legacyTz !== '') {
                $line .= ' (' . $legacyTz . ')';
            }
            $lines[] = $line;
        }

        if ($flexible && $lines !== []) {
            $lines[count($lines) - 1] .= ' · Flexible';
        }

        return $lines;
    }

    public static function dbsCheckLevelOptions(): array
    {
        return [
            'basic' => 'Basic',
            'standard' => 'Standard',
            'enhanced' => 'Enhanced',
            'enhanced_barred' => 'Enhanced with Barred List Check',
        ];
    }

    public static function dbsUpdateServiceStatusOptions(): array
    {
        return [
            'active' => 'Active',
            'expired' => 'Expired',
            'not_applicable' => 'Not Applicable',
        ];
    }

    public function dbsBackgroundData(): array
    {
        $raw = $this->dbs_background ?? null;
        if (is_array($raw)) {
            $data = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            $data = is_array($decoded) ? $decoded : [];
        } else {
            $data = [];
        }

        return array_merge([
            'holds_certificate' => '',
            'check_level' => '',
            'issue_date' => '',
            'certificate_number' => '',
            'update_service_registered' => '',
            'update_service_status' => '',
            'certificate_file' => '',
            'name_on_certificate' => '',
            'declaration' => false,
            'willing_to_undergo' => '',
        ], $data);
    }

    public function instructorShowcaseData(): array
    {
        $raw = $this->instructor_showcase ?? null;
        if (is_array($raw)) {
            $data = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            $data = is_array($decoded) ? $decoded : [];
        } else {
            $data = [];
        }

        $conference = is_array($data['conference_speaking'] ?? null) ? $data['conference_speaking'] : [];
        $articles = is_array($data['articles_writing'] ?? null) ? $data['articles_writing'] : [];

        return [
            'conference_speaking' => [
                'image' => (string) ($conference['image'] ?? ''),
                'items' => array_values(array_filter(
                    array_map(static function ($row) {
                        if (! is_array($row)) {
                            return null;
                        }
                        $name = trim((string) ($row['name'] ?? ''));
                        $venue = trim((string) ($row['venue'] ?? ''));
                        $date = trim((string) ($row['date'] ?? ''));
                        $link = trim((string) ($row['link'] ?? ''));
                        if ($name === '' && $venue === '' && $date === '' && $link === '') {
                            return null;
                        }

                        return compact('name', 'venue', 'date', 'link');
                    }, (array) ($conference['items'] ?? []))
                )),
            ],
            'awards' => array_values(array_filter(
                array_map(static function ($row) {
                    if (! is_array($row)) {
                        return null;
                    }
                    $image = trim((string) ($row['image'] ?? ''));
                    $name = trim((string) ($row['name'] ?? ''));
                    $venue = trim((string) ($row['venue'] ?? ''));
                    $date = trim((string) ($row['date'] ?? ''));
                    $link = trim((string) ($row['link'] ?? ''));
                    if ($image === '' && $name === '' && $venue === '' && $date === '' && $link === '') {
                        return null;
                    }

                    return compact('image', 'name', 'venue', 'date', 'link');
                }, (array) ($data['awards'] ?? []))
            )),
            'books' => array_values(array_filter(
                array_map(static function ($row) {
                    if (! is_array($row)) {
                        return null;
                    }
                    $image = trim((string) ($row['image'] ?? ''));
                    $name = trim((string) ($row['name'] ?? ''));
                    $description = trim((string) ($row['description'] ?? ''));
                    $link = trim((string) ($row['link'] ?? ''));
                    if ($image === '' && $name === '' && $description === '' && $link === '') {
                        return null;
                    }

                    return compact('image', 'name', 'description', 'link');
                }, (array) ($data['books'] ?? []))
            )),
            'articles_writing' => [
                'description' => trim((string) ($articles['description'] ?? '')),
                'topics' => array_values(array_filter(
                    array_map(static function ($row) {
                        if (! is_array($row)) {
                            return null;
                        }
                        $title = trim((string) ($row['title'] ?? ''));
                        $link = trim((string) ($row['link'] ?? ''));
                        if ($title === '' && $link === '') {
                            return null;
                        }

                        return compact('title', 'link');
                    }, (array) ($articles['topics'] ?? []))
                )),
            ],
            'podcasts' => array_values(array_filter(
                array_map(static function ($row) {
                    if (! is_array($row)) {
                        return null;
                    }
                    $image = trim((string) ($row['image'] ?? ''));
                    $name = trim((string) ($row['name'] ?? ''));
                    $date = trim((string) ($row['date'] ?? ''));
                    $link = trim((string) ($row['link'] ?? ''));
                    if ($image === '' && $name === '' && $date === '' && $link === '') {
                        return null;
                    }

                    return compact('image', 'name', 'date', 'link');
                }, (array) ($data['podcasts'] ?? []))
            )),
        ];
    }

    public function hasConferenceSpeaking(): bool
    {
        $data = $this->instructorShowcaseData()['conference_speaking'];

        return ($data['image'] ?? '') !== '' || ($data['items'] ?? []) !== [];
    }

    public function hasAwards(): bool
    {
        return $this->instructorShowcaseData()['awards'] !== [];
    }

    public function hasBooks(): bool
    {
        return $this->instructorShowcaseData()['books'] !== [];
    }

    public function hasArticlesWriting(): bool
    {
        $data = $this->instructorShowcaseData()['articles_writing'];

        return ($data['description'] ?? '') !== '' || ($data['topics'] ?? []) !== [];
    }

    public function hasPodcasts(): bool
    {
        return $this->instructorShowcaseData()['podcasts'] !== [];
    }

    public function applyInstructorExtraFields(\Illuminate\Http\Request $request): void
    {
        self::ensureInstructorExtraColumns();
        $this->education = self::encodeListField($request->input('education'));
        $this->professional_qualifications = self::encodeListField($request->input('professional_qualifications'));
        $this->expertise = self::encodeListField($request->input('expertise'));
        $allowedMethods = array_keys(self::teachingMethodologyOptions());
        $methods = array_values(array_intersect(
            array_map('strval', (array) $request->input('teaching_methodology', [])),
            $allowedMethods
        ));
        $this->teaching_methodology = json_encode($methods);
        $allowedRecognition = array_keys(self::teachingRecognitionOptions());
        $recognition = array_values(array_intersect(
            array_map('strval', (array) $request->input('teaching_recognition', [])),
            $allowedRecognition
        ));
        $this->teaching_recognition = json_encode($recognition);
        $this->availability = self::encodeAvailabilityField($request->input('availability'));

        foreach (['executive_experience', 'training_expertise', 'corporate_training', 'institutions'] as $field) {
            if ($request->exists($field)) {
                $this->{$field} = $request->input($field);
            }
        }

        if (
            $request->exists('conference')
            || $request->exists('awards')
            || $request->exists('books')
            || $request->exists('articles')
            || $request->exists('podcasts')
            || $request->hasFile('conference_image')
            || $request->files->has('awards')
            || $request->files->has('books')
            || $request->files->has('podcasts')
        ) {
            $this->applyInstructorShowcaseFields($request);
        }

        if ($request->exists('dbs') || $request->hasFile('dbs_certificate_file')) {
            $this->applyDbsBackgroundFields($request);
        }
    }

    public static function lmsPermissionOptions(): array
    {
        return [
            'create_folder' => 'Create Folder',
            'edit_folder' => 'Edit Folder',
            'assign_student_access' => 'Provide student access',
            'manage_batch' => 'Create / Edit Batch',
            'manage_schedule' => 'Create / Edit / Delete Schedule',
            'manage_question_bank' => 'Manage Question Bank',
            'create_student_assessments' => 'Create Practice & Mock (assigned courses)',
            'assign_student_assessments' => 'Assign Practice & Mock (assigned courses)',
            // Legacy combined key — still recognized via hasLmsPermission(); hidden from new UI.
            'manage_student_assessments' => 'Create / Assign Practice & Mock (legacy)',
        ];
    }

    public function lmsPermissionList(): array
    {
        $raw = $this->lms_permissions ?? null;
        if (is_array($raw)) {
            $keys = $raw;
        } else {
            $decoded = json_decode((string) $raw, true);
            $keys = is_array($decoded) ? $decoded : [];
        }

        $allowed = array_keys(self::lmsPermissionOptions());

        return array_values(array_intersect(array_map('strval', $keys), $allowed));
    }

    /** Options shown on instructor edit (excludes legacy combined key). */
    public static function lmsPermissionFormOptions(): array
    {
        return array_filter(
            self::lmsPermissionOptions(),
            fn ($label, $key) => $key !== 'manage_student_assessments',
            ARRAY_FILTER_USE_BOTH
        );
    }

    public function hasLmsPermission(string $key): bool
    {
        $list = $this->lmsPermissionList();
        if (in_array($key, $list, true)) {
            return true;
        }
        // Legacy combined tick grants both create and assign.
        if (in_array($key, ['create_student_assessments', 'assign_student_assessments'], true)
            && in_array('manage_student_assessments', $list, true)) {
            return true;
        }

        return false;
    }

    public function applyLmsPermissions(\Illuminate\Http\Request $request): void
    {
        self::ensureInstructorExtraColumns();
        if (! Schema::hasColumn('users', 'lms_permissions')) {
            return;
        }

        $allowed = array_keys(self::lmsPermissionOptions());
        $keys = array_values(array_intersect(
            array_map('strval', (array) $request->input('lms_permissions', [])),
            $allowed
        ));
        $this->lms_permissions = json_encode($keys);
    }

    public function applyInstructorShowcaseFields(\Illuminate\Http\Request $request): void
    {
        self::ensureInstructorExtraColumns();
        if (! Schema::hasColumn('users', 'instructor_showcase')) {
            return;
        }

        $current = $this->instructorShowcaseData();
        $normalizeUrl = static function ($value): string {
            $url = trim((string) $value);
            if ($url === '') {
                return '';
            }
            if (! preg_match('#^https?://#i', $url)) {
                $url = 'https://' . $url;
            }

            return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
        };
        $normalizeDate = static function ($value): string {
            $date = trim((string) $value);
            if ($date === '') {
                return '';
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                return $date;
            }

            return '';
        };
        $storeImage = static function ($file): string {
            if (! $file) {
                return '';
            }
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = strtolower($file->getClientOriginalExtension());
            $fileName = \Illuminate\Support\Str::slug($originalName) . '-' . time() . '-' . substr(uniqid('', true), -5) . '.' . $extension;
            $destinationPath = public_path('uploads/instructor-showcase/');
            if (function_exists('public_upload_move')) {
                public_upload_move($file, $destinationPath, $fileName);
            } else {
                if (! is_dir($destinationPath)) {
                    mkdir($destinationPath, 0755, true);
                }
                $file->move($destinationPath, $fileName);
            }

            return 'uploads/instructor-showcase/' . $fileName;
        };

        $conferenceInput = (array) $request->input('conference', []);
        $conferenceImage = (string) ($current['conference_speaking']['image'] ?? '');
        if ($request->boolean('conference_remove_image')) {
            $conferenceImage = '';
        }
        if ($request->hasFile('conference_image')) {
            $conferenceImage = $storeImage($request->file('conference_image'));
        } elseif (! empty($conferenceInput['existing_image'])) {
            $conferenceImage = trim((string) $conferenceInput['existing_image']);
        }
        $conferenceItems = [];
        foreach ((array) ($conferenceInput['items'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            $venue = trim((string) ($row['venue'] ?? ''));
            $date = $normalizeDate($row['date'] ?? '');
            $link = $normalizeUrl($row['link'] ?? '');
            if ($name === '' && $venue === '' && $date === '' && $link === '') {
                continue;
            }
            $conferenceItems[] = compact('name', 'venue', 'date', 'link');
        }

        $awards = [];
        foreach ((array) $request->input('awards', []) as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $image = trim((string) ($row['existing_image'] ?? ''));
            if (! empty($row['remove_image'])) {
                $image = '';
            }
            if ($request->hasFile('awards.' . $index . '.image')) {
                $image = $storeImage($request->file('awards.' . $index . '.image'));
            }
            $name = trim((string) ($row['name'] ?? ''));
            $venue = trim((string) ($row['venue'] ?? ''));
            $date = $normalizeDate($row['date'] ?? '');
            $link = $normalizeUrl($row['link'] ?? '');
            if ($image === '' && $name === '' && $venue === '' && $date === '' && $link === '') {
                continue;
            }
            $awards[] = compact('image', 'name', 'venue', 'date', 'link');
        }

        $books = [];
        foreach ((array) $request->input('books', []) as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $image = trim((string) ($row['existing_image'] ?? ''));
            if (! empty($row['remove_image'])) {
                $image = '';
            }
            if ($request->hasFile('books.' . $index . '.image')) {
                $image = $storeImage($request->file('books.' . $index . '.image'));
            }
            $name = trim((string) ($row['name'] ?? ''));
            $description = mb_substr(trim((string) ($row['description'] ?? '')), 0, 500);
            $link = $normalizeUrl($row['link'] ?? '');
            if ($image === '' && $name === '' && $description === '' && $link === '') {
                continue;
            }
            $books[] = compact('image', 'name', 'description', 'link');
        }

        $articlesInput = (array) $request->input('articles', []);
        $articleTopics = [];
        foreach ((array) ($articlesInput['topics'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = trim((string) ($row['title'] ?? ''));
            $link = $normalizeUrl($row['link'] ?? '');
            if ($title === '' && $link === '') {
                continue;
            }
            $articleTopics[] = compact('title', 'link');
        }

        $podcasts = [];
        foreach ((array) $request->input('podcasts', []) as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $image = trim((string) ($row['existing_image'] ?? ''));
            if (! empty($row['remove_image'])) {
                $image = '';
            }
            if ($request->hasFile('podcasts.' . $index . '.image')) {
                $image = $storeImage($request->file('podcasts.' . $index . '.image'));
            }
            $name = trim((string) ($row['name'] ?? ''));
            $date = $normalizeDate($row['date'] ?? '');
            $link = $normalizeUrl($row['link'] ?? '');
            if ($image === '' && $name === '' && $date === '' && $link === '') {
                continue;
            }
            $podcasts[] = compact('image', 'name', 'date', 'link');
        }

        $this->instructor_showcase = json_encode([
            'conference_speaking' => [
                'image' => $conferenceImage,
                'items' => $conferenceItems,
            ],
            'awards' => $awards,
            'books' => $books,
            'articles_writing' => [
                'description' => trim((string) ($articlesInput['description'] ?? '')),
                'topics' => $articleTopics,
            ],
            'podcasts' => $podcasts,
        ]);
    }

    public function applyDbsBackgroundFields(\Illuminate\Http\Request $request): void
    {
        self::ensureInstructorExtraColumns();
        if (! Schema::hasColumn('users', 'dbs_background')) {
            return;
        }

        $current = $this->dbsBackgroundData();
        $input = (array) $request->input('dbs', []);

        $yesNo = static function ($value): string {
            $v = strtolower(trim((string) $value));

            return in_array($v, ['yes', 'no'], true) ? $v : '';
        };

        $holds = $yesNo($input['holds_certificate'] ?? '');
        $levels = array_keys(self::dbsCheckLevelOptions());
        $level = (string) ($input['check_level'] ?? '');
        if (! in_array($level, $levels, true)) {
            $level = '';
        }

        $statuses = array_keys(self::dbsUpdateServiceStatusOptions());
        $status = (string) ($input['update_service_status'] ?? '');
        if (! in_array($status, $statuses, true)) {
            $status = '';
        }

        $issueDate = trim((string) ($input['issue_date'] ?? ''));
        if ($issueDate !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $issueDate)) {
            $issueDate = '';
        }

        $certificateFile = (string) ($current['certificate_file'] ?? '');
        if ($request->boolean('dbs_remove_certificate')) {
            $certificateFile = '';
        }
        if ($request->hasFile('dbs_certificate_file')) {
            $file = $request->file('dbs_certificate_file');
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = strtolower($file->getClientOriginalExtension());
            $fileName = \Illuminate\Support\Str::slug($originalName) . '-' . time() . '.' . $extension;
            $destinationPath = public_path('uploads/dbs/');
            if (function_exists('public_upload_move')) {
                public_upload_move($file, $destinationPath, $fileName);
            } else {
                if (! is_dir($destinationPath)) {
                    mkdir($destinationPath, 0755, true);
                }
                $file->move($destinationPath, $fileName);
            }
            $certificateFile = 'uploads/dbs/' . $fileName;
        }

        $payload = [
            'holds_certificate' => $holds,
            'check_level' => $holds === 'yes' ? $level : '',
            'issue_date' => $holds === 'yes' ? $issueDate : '',
            'certificate_number' => $holds === 'yes'
                ? trim((string) ($input['certificate_number'] ?? ''))
                : '',
            'update_service_registered' => $holds === 'yes'
                ? $yesNo($input['update_service_registered'] ?? '')
                : '',
            'update_service_status' => $holds === 'yes' ? $status : '',
            'certificate_file' => $holds === 'yes' ? $certificateFile : '',
            'name_on_certificate' => $holds === 'yes'
                ? trim((string) ($input['name_on_certificate'] ?? ''))
                : '',
            'declaration' => ! empty($input['declaration']),
            'willing_to_undergo' => $holds === 'no'
                ? $yesNo($input['willing_to_undergo'] ?? '')
                : '',
        ];

        $this->dbs_background = json_encode($payload);
    }

    public static function hasRichTextContent(?string $html): bool
    {
        return trim(strip_tags((string) $html)) !== '';
    }
}
