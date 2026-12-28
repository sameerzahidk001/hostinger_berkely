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

    public const CURRENCIES = ['USD', 'AED', 'SAR', 'GBP', 'OMR', 'QAR'];

    public static function currencyRule(bool $required = false): string
    {
        return ($required ? 'required' : 'nullable') . '|in:' . implode(',', self::CURRENCIES);
    }

    public const APPLY_OPTIONS = [
        'attend' => 'Register to attend',
        'speak' => 'Register to speak',
        'sponsor' => 'Register to sponsor',
        'exhibit' => 'Register to exhibit',
        'award' => 'Award nomination',
    ];

    public const PUBLIC_APPLY_LABELS = [
        'attend' => 'Attendee',
        'speak' => 'Speaker',
        'award' => 'Award Nominee',
        'sponsor' => 'Sponsor',
        'exhibit' => 'Exhibitor',
    ];

    public const PUBLIC_APPLY_ORDER = ['attend', 'speak', 'award', 'sponsor', 'exhibit'];

    protected $fillable = [
        'title', 'slug', 'subtitle', 'summary', 'body',
        'status', 'event_type', 'starts_at', 'ends_at', 'timezone',
        'venue', 'venue_address', 'venue_map_url', 'city', 'country', 'location_type', 'banner_image', 'cpd_credits',
        'registration_open_at', 'registration_close_at', 'capacity',
        'show_speakers', 'show_agenda', 'show_gallery', 'registrations_enabled',
        'allow_apply_attend', 'allow_apply_speak', 'allow_apply_sponsor', 'allow_apply_exhibit', 'allow_apply_award',
        'attend_currency', 'attend_amount', 'award_currency', 'award_amount', 'membership_apply_rules', 'special_tickets',
        'contact_name', 'contact_email', 'contact_phone', 'contact_whatsapp', 'contact_notes', 'contact_member_ids', 'contact_speaker_ids',
        'seo_title', 'meta_description', 'focus_keyword', 'keywords', 'thumbnail_alt', 'robots_index', 'robots_follow',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'registration_open_at' => 'datetime',
        'registration_close_at' => 'datetime',
        'show_speakers' => 'boolean',
        'show_agenda' => 'boolean',
        'show_gallery' => 'boolean',
        'registrations_enabled' => 'boolean',
        'allow_apply_attend' => 'boolean',
        'allow_apply_speak' => 'boolean',
        'allow_apply_sponsor' => 'boolean',
        'allow_apply_exhibit' => 'boolean',
        'allow_apply_award' => 'boolean',
        'attend_amount' => 'decimal:2',
        'award_amount' => 'decimal:2',
        'capacity' => 'integer',
        'contact_member_ids' => 'array',
        'contact_speaker_ids' => 'array',
        'membership_apply_rules' => 'array',
        'special_tickets' => 'array',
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
                $table->string('status', 40)->default('draft');
                $table->string('event_type', 40)->default('physical_conference')->index();
                $table->timestamp('starts_at')->nullable()->index();
                $table->timestamp('ends_at')->nullable();
                $table->string('timezone', 64)->nullable();
                $table->string('venue', 255)->nullable();
                $table->string('city', 120)->nullable();
                $table->string('country', 120)->nullable();
                $table->string('location_type', 40)->default('venue');
                $table->string('banner_image', 255)->nullable();
                $table->timestamp('registration_open_at')->nullable();
                $table->timestamp('registration_close_at')->nullable();
                $table->unsignedInteger('capacity')->nullable();
                $table->boolean('show_speakers')->default(true);
                $table->boolean('show_agenda')->default(true);
                $table->boolean('show_gallery')->default(false);
                $table->boolean('registrations_enabled')->default(true);
                $table->boolean('allow_apply_attend')->default(true);
                $table->boolean('allow_apply_speak')->default(true);
                $table->boolean('allow_apply_sponsor')->default(true);
                $table->boolean('allow_apply_exhibit')->default(true);
                $table->boolean('allow_apply_award')->default(false);
                $table->string('attend_currency', 8)->default('AED');
                $table->decimal('attend_amount', 12, 2)->default(0);
                $table->string('award_currency', 8)->default('AED');
                $table->decimal('award_amount', 12, 2)->default(0);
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
            'city' => fn (Blueprint $table) => $table->string('city', 120)->nullable()->after('venue'),
            'country' => fn (Blueprint $table) => $table->string('country', 120)->nullable()->after('city'),
            'registrations_enabled' => fn (Blueprint $table) => $table->boolean('registrations_enabled')->default(true)->after('show_gallery'),
            'allow_apply_attend' => fn (Blueprint $table) => $table->boolean('allow_apply_attend')->default(true)->after('registrations_enabled'),
            'allow_apply_speak' => fn (Blueprint $table) => $table->boolean('allow_apply_speak')->default(true)->after('allow_apply_attend'),
            'allow_apply_sponsor' => fn (Blueprint $table) => $table->boolean('allow_apply_sponsor')->default(true)->after('allow_apply_speak'),
            'allow_apply_exhibit' => fn (Blueprint $table) => $table->boolean('allow_apply_exhibit')->default(true)->after('allow_apply_sponsor'),
            'allow_apply_award' => fn (Blueprint $table) => $table->boolean('allow_apply_award')->default(false)->after('allow_apply_exhibit'),
            'attend_currency' => fn (Blueprint $table) => $table->string('attend_currency', 8)->default('AED')->after('allow_apply_award'),
            'attend_amount' => fn (Blueprint $table) => $table->decimal('attend_amount', 12, 2)->default(0)->after('attend_currency'),
            'award_currency' => fn (Blueprint $table) => $table->string('award_currency', 8)->default('AED')->after('attend_amount'),
            'award_amount' => fn (Blueprint $table) => $table->decimal('award_amount', 12, 2)->default(0)->after('award_currency'),
            'cpd_credits' => fn (Blueprint $table) => $table->string('cpd_credits', 120)->nullable()->after('banner_image'),
            'venue_address' => fn (Blueprint $table) => $table->string('venue_address', 500)->nullable()->after('venue'),
            'venue_map_url' => fn (Blueprint $table) => $table->string('venue_map_url', 500)->nullable()->after('venue_address'),
            'contact_name' => fn (Blueprint $table) => $table->string('contact_name', 180)->nullable()->after('award_amount'),
            'contact_email' => fn (Blueprint $table) => $table->string('contact_email', 180)->nullable()->after('contact_name'),
            'contact_phone' => fn (Blueprint $table) => $table->string('contact_phone', 80)->nullable()->after('contact_email'),
            'contact_whatsapp' => fn (Blueprint $table) => $table->string('contact_whatsapp', 80)->nullable()->after('contact_phone'),
            'contact_notes' => fn (Blueprint $table) => $table->text('contact_notes')->nullable()->after('contact_whatsapp'),
            'contact_member_ids' => fn (Blueprint $table) => $table->text('contact_member_ids')->nullable()->after('contact_notes'),
            'contact_speaker_ids' => fn (Blueprint $table) => $table->text('contact_speaker_ids')->nullable()->after('contact_member_ids'),
            'membership_apply_rules' => fn (Blueprint $table) => $table->text('membership_apply_rules')->nullable()->after('contact_speaker_ids'),
            'special_tickets' => fn (Blueprint $table) => $table->text('special_tickets')->nullable()->after('membership_apply_rules'),
            'seo_title' => fn (Blueprint $table) => $table->string('seo_title', 120)->nullable()->after('special_tickets'),
            'meta_description' => fn (Blueprint $table) => $table->string('meta_description', 320)->nullable()->after('seo_title'),
            'focus_keyword' => fn (Blueprint $table) => $table->string('focus_keyword', 80)->nullable()->after('meta_description'),
            'keywords' => fn (Blueprint $table) => $table->string('keywords', 400)->nullable()->after('focus_keyword'),
            'thumbnail_alt' => fn (Blueprint $table) => $table->string('thumbnail_alt', 125)->nullable()->after('keywords'),
            'robots_index' => fn (Blueprint $table) => $table->string('robots_index', 20)->nullable()->after('thumbnail_alt'),
            'robots_follow' => fn (Blueprint $table) => $table->string('robots_follow', 20)->nullable()->after('robots_index'),
        ];

        foreach ($columns as $name => $adder) {
            try {
                if (Schema::hasColumn('events', $name)) {
                    continue;
                }
                Schema::table('events', $adder);
            } catch (\Throwable $e) {
                // additive guard
            }
        }
    }

    public function speakers()
    {
        return $this->hasMany(EventSpeaker::class, 'event_id')->orderBy('sort_order')->orderBy('id');
    }

    public function partners()
    {
        $query = $this->hasMany(EventPartner::class, 'event_id')->orderBy('sort_order')->orderBy('id');
        if (class_exists(EventCompany::class)
            && Schema::hasTable('event_companies')
            && Schema::hasColumn('event_partners', 'company_id')) {
            $query->with('company');
        }

        return $query;
    }

    public function overviewPartners()
    {
        return $this->partners->filter(fn (EventPartner $p) => $p->displayArea() === 'overview')->values();
    }

    public function sponsorCompanies()
    {
        return $this->partners->filter(fn (EventPartner $p) => $p->displayArea() === 'sponsor')->values();
    }

    public function exhibitorCompanies()
    {
        return $this->partners->filter(fn (EventPartner $p) => $p->displayArea() === 'exhibitor')->values();
    }

    public function eventByPartners()
    {
        return $this->partners->filter(fn (EventPartner $p) => $p->displayArea() === 'event_by')->values();
    }

    /** @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, EventPartner>> */
    public function eventByPartnersGroupedBySection()
    {
        return $this->eventByPartners()->groupBy(function (EventPartner $partner) {
            $label = trim((string) $partner->section_label);

            return $label !== '' ? $label : 'Event by';
        });
    }

    public function paidCompanyNames(string $applyAs)
    {
        $applications = $this->relationLoaded('applications')
            ? $this->applications
            : $this->applications()->with('user')->get();

        return $applications
            ->filter(function ($application) use ($applyAs) {
                return $application->apply_as === $applyAs
                    && $application->isPaidOrFree()
                    && ! in_array($application->status, ['rejected', 'withdrawn'], true);
            })
            ->map(function ($application) {
                $organisation = trim((string) ($application->organisation ?? ''));
                if ($organisation !== '') {
                    return $organisation;
                }

                return trim((string) (optional($application->user)->name ?? ''));
            })
            ->filter()
            ->unique(fn ($name) => strtolower($name))
            ->values();
    }

    /** @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, EventPartner>> */
    public function partnersGroupedBySection()
    {
        return $this->overviewPartners()->groupBy(function (EventPartner $partner) {
            $label = trim((string) $partner->section_label);

            return $label !== '' ? $label : 'Partners';
        });
    }

    public function publicSpeakers()
    {
        return $this->speakers()->where('is_public', true);
    }

    public function featuredSpeakers()
    {
        return $this->publicSpeakers()->where('is_featured', true);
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

    public function packages()
    {
        return $this->hasMany(EventPackage::class, 'event_id')->orderBy('sort_order')->orderBy('id');
    }

    public function sponsorPackages()
    {
        return $this->packages()->where('kind', 'sponsor')->where('is_active', true);
    }

    public function exhibitorPackages()
    {
        return $this->packages()->where('kind', 'exhibitor')->where('is_active', true);
    }

    public function galleryItems()
    {
        return $this->hasMany(EventGalleryItem::class, 'event_id')->orderBy('sort_order')->orderBy('id');
    }

    public function publicGalleryItems()
    {
        return $this->galleryItems()->where('is_public', true);
    }

    public function gallerySections()
    {
        return $this->hasMany(EventGallerySection::class, 'event_id')->orderBy('sort_order')->orderBy('id');
    }

    public function publicGallerySections()
    {
        return $this->gallerySections()->where('is_public', true)->with(['publicItems.speaker', 'publicItems.member']);
    }

    public function livestreams()
    {
        return $this->hasMany(EventLivestream::class, 'event_id')->orderBy('sort_order')->orderBy('id');
    }

    public function publicLivestreams()
    {
        return $this->livestreams()->where('is_public', true);
    }

    public function showLivestreamGalleryTab(): bool
    {
        return ! $this->isPhysical()
            && $this->publicLivestreams->isNotEmpty();
    }

    public function reviews()
    {
        return $this->hasMany(EventReview::class, 'event_id')->orderByDesc('id');
    }

    public function publishedReviews()
    {
        return $this->reviews()->where('is_published', true);
    }

    public function topics()
    {
        return $this->belongsToMany(EventTopic::class, 'event_topic_event', 'event_id', 'event_topic_id')
            ->withTimestamps()
            ->orderBy('event_topics.sort_order')
            ->orderBy('event_topics.name');
    }

    public function seo()
    {
        if (! function_exists('ensure_seo_event_id_column_exists') || ! ensure_seo_event_id_column_exists()) {
            return $this->hasOne(PagesSEO::class, 'event_id')->whereRaw('1 = 0');
        }

        return $this->hasOne(PagesSEO::class, 'event_id');
    }

    public function seoRecord(): ?PagesSEO
    {
        if (! function_exists('ensure_seo_event_id_column_exists') || ! ensure_seo_event_id_column_exists()) {
            return null;
        }

        if ($this->relationLoaded('seo')) {
            return $this->seo;
        }

        return $this->seo()->first();
    }

    public function seoPreviewRecord(): PagesSEO
    {
        $saved = $this->seoRecord();
        if ($saved) {
            $saved->setRelation('event', $this);

            return $saved;
        }

        $preview = new PagesSEO([
            'event_id' => $this->id,
            'title' => $this->seoTitle(),
            'meta_description' => $this->seoDescription(),
            'focus_keyword' => Schema::hasColumn('events', 'focus_keyword') ? ($this->focus_keyword ?? '') : '',
            'keywords' => $this->seoKeywords(),
            'thumbnail' => $this->banner_image ?? '',
            'thumbnail_alt' => $this->seoImageAlt(),
            'robots_index' => Schema::hasColumn('events', 'robots_index') ? ($this->robots_index ?: 'index') : 'index',
            'robots_follow' => Schema::hasColumn('events', 'robots_follow') ? ($this->robots_follow ?: 'follow') : 'follow',
        ]);
        $preview->setRelation('event', $this);

        return $preview;
    }

    public function ensureSeoRecord(): ?PagesSEO
    {
        if (! $this->exists || ! function_exists('ensure_seo_event_id_column_exists') || ! ensure_seo_event_id_column_exists()) {
            return null;
        }

        $existing = PagesSEO::query()->where('event_id', $this->id)->first();
        if ($existing) {
            $this->setRelation('seo', $existing);

            return $existing;
        }

        $preview = $this->seoPreviewRecord();
        $seo = PagesSEO::query()->create([
            'event_id' => $this->id,
            'page_id' => null,
            'course_id' => null,
            'title' => $preview->title,
            'meta_description' => $preview->meta_description,
            'focus_keyword' => $preview->focus_keyword,
            'keywords' => $preview->keywords,
            'thumbnail' => $preview->thumbnail,
            'thumbnail_alt' => $preview->thumbnail_alt,
            'robots_index' => $preview->robots_index ?: 'index',
            'robots_follow' => $preview->robots_follow ?: 'follow',
        ]);
        $this->setRelation('seo', $seo);

        return $seo;
    }

    public function syncSeoFromRecord(PagesSEO $seo): void
    {
        self::ensureFeatureColumns();
        $map = [
            'seo_title' => trim((string) ($seo->title ?? '')) ?: null,
            'meta_description' => trim((string) ($seo->meta_description ?? '')) ?: null,
            'focus_keyword' => trim((string) ($seo->focus_keyword ?? '')) ?: null,
            'keywords' => trim((string) ($seo->keywords ?? '')) ?: null,
            'thumbnail_alt' => trim((string) ($seo->thumbnail_alt ?? '')) ?: null,
            'robots_index' => in_array((string) ($seo->robots_index ?? 'index'), ['index', 'noindex'], true) ? $seo->robots_index : 'index',
            'robots_follow' => in_array((string) ($seo->robots_follow ?? 'follow'), ['follow', 'nofollow'], true) ? $seo->robots_follow : 'follow',
        ];
        foreach ($map as $column => $value) {
            if (Schema::hasColumn('events', $column)) {
                $this->{$column} = $value;
            }
        }
        $this->save();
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

    public function pastOrUpcomingLabel(): string
    {
        return $this->isUpcoming() ? 'Upcoming' : 'Past';
    }

    public function cityCountryLabel(): string
    {
        if (! $this->isPhysical()) {
            return 'Online';
        }
        $parts = array_filter([
            trim((string) ($this->city ?? '')),
            trim((string) ($this->country ?? '')),
        ]);

        return $parts !== [] ? implode(', ', $parts) : '—';
    }

    public function adminStatusLabel(): string
    {
        return $this->status === 'published' ? 'Active' : ($this->status === 'draft' ? 'Draft' : ucfirst((string) $this->status));
    }

    public function venueMapLink(): ?string
    {
        if (! $this->isPhysical()) {
            return null;
        }
        $raw = Schema::hasColumn('events', 'venue_map_url') ? trim((string) ($this->venue_map_url ?? '')) : '';
        if ($raw !== '' && preg_match('#^https?://#i', $raw) && ! str_contains($raw, 'output=embed')) {
            return $raw;
        }
        $query = $this->venueDisplayLabel();
        if ($query === '') {
            return $raw !== '' ? $raw : null;
        }

        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query);
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(bool $activeOnly = true): array
    {
        static $cache = [];
        $cacheKey = $activeOnly ? 'active' : 'all';
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        try {
            if (class_exists(EventType::class) && EventType::ensureTable()) {
                $query = EventType::query()->orderBy('sort_order')->orderBy('name');
                if ($activeOnly) {
                    $query->where('is_active', true);
                }
                $options = $query->pluck('name', 'slug')->all();
                if ($options !== []) {
                    return $cache[$cacheKey] = $options;
                }
            }
        } catch (\Throwable $e) {
            // Fall back to the original two types if the table is not ready.
        }

        return $cache[$cacheKey] = self::TYPES;
    }

    /**
     * @return array<string, array{name: string, location_mode: string}>
     */
    public static function typeRecords(): array
    {
        static $records = null;
        if ($records !== null) {
            return $records;
        }

        $records = [];
        try {
            if (class_exists(EventType::class) && EventType::ensureTable()) {
                foreach (EventType::query()->get(['slug', 'name', 'location_mode']) as $row) {
                    $records[(string) $row->slug] = [
                        'name' => (string) $row->name,
                        'location_mode' => $row->location_mode === 'online' ? 'online' : 'venue',
                    ];
                }
            }
        } catch (\Throwable $e) {
            $records = [];
        }

        if ($records === []) {
            $records = [
                'physical_conference' => ['name' => 'Physical conference', 'location_mode' => 'venue'],
                'online_conference' => ['name' => 'Online conference', 'location_mode' => 'online'],
            ];
        }

        return $records;
    }

    public static function locationModeForType(?string $slug): string
    {
        $slug = (string) $slug;
        $records = self::typeRecords();
        if (isset($records[$slug])) {
            return $records[$slug]['location_mode'];
        }

        return $slug === 'online_conference' ? 'online' : 'venue';
    }

    public function resolvedEventType(): string
    {
        $type = (string) ($this->event_type ?? '');
        $records = self::typeRecords();
        if ($type !== '' && (array_key_exists($type, $records) || array_key_exists($type, self::TYPES))) {
            return $type;
        }

        return ($this->location_type === 'online') ? 'online_conference' : 'physical_conference';
    }

    public function eventTypeLabel(): string
    {
        $slug = $this->resolvedEventType();
        $records = self::typeRecords();
        if (isset($records[$slug]['name']) && $records[$slug]['name'] !== '') {
            return $records[$slug]['name'];
        }

        return self::TYPES[$slug] ?? 'Conference';
    }

    public function isPhysical(): bool
    {
        return self::locationModeForType($this->resolvedEventType()) !== 'online';
    }

    public function registrationsEnabled(): bool
    {
        self::ensureFeatureColumns();
        if (! Schema::hasColumn('events', 'registrations_enabled')) {
            return true;
        }

        return (bool) ($this->registrations_enabled ?? true);
    }

    public function enabledApplyOptions(): array
    {
        self::ensureFeatureColumns();
        if (! $this->registrationsEnabled()) {
            return [];
        }
        $options = [];
        foreach (self::APPLY_OPTIONS as $key => $label) {
            $column = 'allow_apply_' . $key;
            $enabled = Schema::hasColumn('events', $column)
                ? (bool) ($this->{$column} ?? ($key === 'award' ? false : true))
                : ($key !== 'award');
            if ($enabled) {
                $options[$key] = $label;
            }
        }

        return $options;
    }

    public function allowsApply(string $type): bool
    {
        if ($type === 'special') {
            return $this->specialTicketRows() !== [];
        }

        return array_key_exists($type, $this->enabledApplyOptions());
    }

    public function resolvedTimezone(): string
    {
        $tz = trim((string) ($this->timezone ?: ''));
        if ($tz !== '' && in_array($tz, timezone_identifiers_list(), true)) {
            return $tz;
        }

        return (string) config('app.timezone', 'Asia/Dubai');
    }

    public static function storageDatetimeFromEventLocal($value, ?string $timezone): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $tz = trim((string) $timezone);
        if ($tz === '' || ! in_array($tz, timezone_identifiers_list(), true)) {
            $tz = (string) config('app.timezone', 'Asia/Dubai');
        }

        return \Carbon\Carbon::parse($value, $tz)
            ->timezone(config('app.timezone', 'Asia/Dubai'))
            ->format('Y-m-d H:i:s');
    }

    public function hasStarted(): bool
    {
        return $this->starts_at !== null && now()->gte($this->starts_at);
    }

    public function hasEnded(): bool
    {
        return $this->ends_at !== null && now()->gt($this->ends_at);
    }

    public function agendaDisplayDate($session): string
    {
        $tz = $this->timezone ?: config('app.timezone');
        $start = $this->starts_at ? $this->starts_at->copy()->timezone($tz)->format('Y-m-d') : null;
        $end = $this->ends_at ? $this->ends_at->copy()->timezone($tz)->format('Y-m-d') : $start;
        $day = optional($session->day_date ?? null)->format('Y-m-d');
        if ($start && ($day === null || $day === '' || $day < $start || ($end && $day > $end))) {
            return $start;
        }

        return $day ?: 'undated';
    }

    public function agendaDisplayDateLabel($session): string
    {
        $day = $this->agendaDisplayDate($session);
        if ($day === 'undated') {
            return 'Date TBC';
        }

        return \Carbon\Carbon::parse($day)->format('l, d M Y');
    }

    public function hasPastDate(): bool
    {
        if ($this->hasStarted()) {
            return true;
        }
        if (! $this->ends_at) {
            return false;
        }
        if ($this->starts_at && $this->ends_at->lt($this->starts_at)) {
            return false;
        }

        return $this->hasEnded();
    }

    public function registrationClosed(): bool
    {
        if ($this->hasPastDate()) {
            return true;
        }
        $now = now();
        $closeAt = $this->registration_close_at;
        if ($closeAt && $this->starts_at && $closeAt->gte($this->starts_at)) {
            $closeAt = $this->starts_at->copy()->subSecond();
        }
        if ($closeAt && $now->gt($closeAt)) {
            return true;
        }
        if (! $this->registration_close_at && $this->starts_at) {
            $tz = $this->resolvedTimezone();
            $lockAt = $this->starts_at->copy()->timezone($tz)->subDay()->endOfDay();
            if ($now->gt($lockAt)) {
                return true;
            }
        }

        return false;
    }

    public function showPublicRegistration(): bool
    {
        if ($this->registrationClosed()) {
            return false;
        }

        return $this->enabledApplyOptions() !== [] || $this->specialTicketRows() !== [];
    }

    public function showMemberJoiningFee(): bool
    {
        return $this->registrationsEnabled() && ! $this->registrationClosed();
    }

    public function showCountdown(): bool
    {
        return $this->starts_at !== null && ! $this->hasEnded();
    }

    public function uniqueActivePackages(string $kind)
    {
        $rows = $this->packages
            ->filter(function ($pkg) {
                return method_exists($pkg, 'isAvailableOnEvent') ? $pkg->isAvailableOnEvent() : (bool) $pkg->is_active;
            })
            ->each(function ($pkg) {
                if (method_exists($pkg, 'applyLibraryValues')) {
                    $pkg->applyLibraryValues();
                }
            })
            ->where('kind', $kind)
            ->sortBy([
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])
            ->values();
        $seen = [];

        return $rows->filter(function ($pkg) use (&$seen) {
            $key = $pkg->copied_from_id
                ? 'template-' . $pkg->copied_from_id
                : 'name-' . strtolower(trim((string) $pkg->kind) . '|' . trim((string) $pkg->name) . '|' . (string) $pkg->amount);
            if (isset($seen[$key])) {
                return false;
            }
            $seen[$key] = true;

            return true;
        })->values();
    }

    public function publicApplyLabel(string $type): string
    {
        return self::PUBLIC_APPLY_LABELS[$type] ?? (self::APPLY_OPTIONS[$type] ?? ucfirst($type));
    }

    public function applicationsOpen(): bool
    {
        if (! $this->isPublished()) {
            return false;
        }
        if ($this->registrationClosed()) {
            return false;
        }
        $now = now();
        if ($this->registration_open_at && $now->lt($this->registration_open_at)) {
            return false;
        }

        return $this->enabledApplyOptions() !== [] || $this->specialTicketRows() !== [];
    }

    public function feeForApplyType(string $type, $user = null): array
    {
        self::ensureFeatureColumns();
        $rule = $this->applyRuleFor($type);
        $fallback = $this->legacyFeeForApplyType($type);

        if (($rule['fee_mode'] ?? 'fixed') === 'membership' && $user) {
            $typeId = (string) (int) optional(\App\Models\EventMembershipType::typeForUser($user))->id;
            $row = $rule['types'][$typeId] ?? null;
            if (is_array($row)) {
                return [
                    'currency' => strtoupper((string) ($row['currency'] ?? $fallback['currency'])) ?: $fallback['currency'],
                    'amount' => (float) ($row['amount'] ?? 0),
                ];
            }
        }

        return [
            'currency' => strtoupper((string) ($rule['fixed_currency'] ?? $fallback['currency'])) ?: $fallback['currency'],
            'amount' => array_key_exists('fixed_amount', $rule) ? (float) $rule['fixed_amount'] : (float) $fallback['amount'],
        ];
    }

    public function membershipMayApply(string $type, $user): bool
    {
        if ($type === 'special' || ! in_array($type, ['attend', 'speak', 'award'], true)) {
            return true;
        }
        if (! $user) {
            return true;
        }

        $rule = $this->applyRuleFor($type);
        if (($rule['allow_mode'] ?? 'all') !== 'selected') {
            return true;
        }

        $typeId = (string) (int) optional(\App\Models\EventMembershipType::typeForUser($user))->id;
        $row = $rule['types'][$typeId] ?? null;

        return is_array($row) && ! empty($row['allowed']);
    }

    public function applyRuleFor(string $type): array
    {
        $rules = $this->membershipApplyRules();

        return is_array($rules[$type] ?? null) ? $rules[$type] : [];
    }

    public function membershipApplyRules(): array
    {
        self::ensureFeatureColumns();
        if (! Schema::hasColumn('events', 'membership_apply_rules')) {
            return [];
        }

        $raw = $this->membership_apply_rules;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        return is_array($raw) ? $raw : [];
    }

    public function specialTicketsData(): array
    {
        self::ensureFeatureColumns();
        if (! Schema::hasColumn('events', 'special_tickets')) {
            return [];
        }

        $raw = $this->special_tickets;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $items = is_array($raw['items'] ?? null) ? $raw['items'] : $raw;
        $clean = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $ticketTypeId = (int) ($item['ticket_type_id'] ?? 0);
            if ($ticketTypeId <= 0) {
                continue;
            }
            $currency = strtoupper((string) ($item['currency'] ?? 'AED')) ?: 'AED';
            if (! in_array($currency, self::CURRENCIES, true)) {
                $currency = 'AED';
            }
            $clean[$ticketTypeId] = [
                'ticket_type_id' => $ticketTypeId,
                'currency' => $currency,
                'amount' => max(0, (float) ($item['amount'] ?? 0)),
            ];
        }

        return array_values($clean);
    }

    /**
     * @return list<array{id: int, name: string, badge: ?string, fee: string, currency: string, amount: float}>
     */
    public function specialTicketRows(): array
    {
        if (! $this->registrationsEnabled()) {
            return [];
        }
        $items = $this->specialTicketsData();
        if ($items === [] || ! class_exists(EventTicketType::class) || ! EventTicketType::ensureTable()) {
            return [];
        }

        $types = EventTicketType::query()
            ->whereIn('id', array_column($items, 'ticket_type_id'))
            ->get()
            ->keyBy('id');

        $rows = [];
        foreach ($items as $item) {
            $type = $types->get($item['ticket_type_id']);
            if (! $type) {
                continue;
            }
            $amount = (float) $item['amount'];
            $currency = $item['currency'];
            $rows[] = [
                'id' => (int) $type->id,
                'name' => (string) $type->name,
                'badge' => method_exists($type, 'badgeUrl') ? $type->badgeUrl() : null,
                'fee' => $amount <= 0 ? 'Free' : $currency . ' ' . number_format($amount, 2),
                'currency' => $currency,
                'amount' => $amount,
            ];
        }

        return $rows;
    }

    public function specialTicketFee(int $ticketTypeId): ?array
    {
        foreach ($this->specialTicketRows() as $row) {
            if ((int) $row['id'] === $ticketTypeId) {
                return [
                    'currency' => $row['currency'],
                    'amount' => (float) $row['amount'],
                    'name' => $row['name'],
                ];
            }
        }

        return null;
    }

    private function legacyFeeForApplyType(string $type): array
    {
        if ($type === 'award') {
            return [
                'currency' => strtoupper((string) ($this->award_currency ?: 'AED')),
                'amount' => (float) ($this->award_amount ?? 0),
            ];
        }
        if ($type === 'attend') {
            return [
                'currency' => strtoupper((string) ($this->attend_currency ?: 'AED')),
                'amount' => (float) ($this->attend_amount ?? 0),
            ];
        }

        return ['currency' => 'AED', 'amount' => 0.0];
    }

    public function attendFeeLabel(): string
    {
        return $this->publicApplyFeeLabel('attend');
    }

    /**
     * @return array{mode: string, amount: string, rows: list<array{name: string, badge: ?string, fee: string}>}
     */
    public function attendFeeBreakdown(): array
    {
        $rule = $this->applyRuleFor('attend');
        $mode = (($rule['fee_mode'] ?? 'fixed') === 'membership') ? 'membership' : 'fixed';
        $allowSelected = (($rule['allow_mode'] ?? 'all') === 'selected');
        $fixed = $this->feeForApplyType('attend');
        $fixedLabel = $fixed['amount'] <= 0
            ? 'Free'
            : $fixed['currency'] . ' ' . number_format($fixed['amount'], 2);

        $types = collect();
        try {
            if (class_exists(EventMembershipType::class) && EventMembershipType::ensureTable()) {
                static $activeMembershipTypes = null;
                if ($activeMembershipTypes === null) {
                    $activeMembershipTypes = EventMembershipType::query()
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('name')
                        ->get();
                }
                $types = $activeMembershipTypes;
            }
        } catch (\Throwable $e) {
            $types = collect();
        }

        $rows = [];
        foreach ($types as $type) {
            $typeRule = [];
            if (is_array($rule['types'][(string) $type->id] ?? null)) {
                $typeRule = $rule['types'][(string) $type->id];
            } elseif (is_array($rule['types'][$type->id] ?? null)) {
                $typeRule = $rule['types'][$type->id];
            }
            if ($allowSelected && empty($typeRule['allowed'])) {
                continue;
            }

            if ($mode === 'membership') {
                $currency = strtoupper((string) ($typeRule['currency'] ?? $fixed['currency'])) ?: $fixed['currency'];
                $amount = (float) ($typeRule['amount'] ?? 0);
                $fee = $amount <= 0 ? 'Free' : $currency . ' ' . number_format($amount, 2);
            } else {
                $fee = $fixedLabel;
            }

            $rows[] = [
                'name' => (string) $type->name,
                'badge' => method_exists($type, 'badgeUrl') ? $type->badgeUrl() : null,
                'fee' => $fee,
            ];
        }

        return [
            'mode' => $mode,
            'amount' => $fixedLabel,
            'rows' => $rows,
        ];
    }

    public function listingAttendFeeAmount(): float
    {
        $rule = $this->applyRuleFor('attend');
        if (($rule['fee_mode'] ?? 'fixed') === 'membership') {
            $amounts = [];
            foreach (($rule['types'] ?? []) as $row) {
                if (is_array($row)) {
                    $amounts[] = (float) ($row['amount'] ?? 0);
                }
            }
            if ($amounts !== []) {
                return max($amounts);
            }
        }

        return (float) ($this->feeForApplyType('attend')['amount'] ?? 0);
    }

    public function isAttendFree(): bool
    {
        return $this->listingAttendFeeAmount() <= 0;
    }

    public function awardFeeLabel(): string
    {
        return $this->publicApplyFeeLabel('award');
    }

    public function speakFeeLabel(): string
    {
        return $this->publicApplyFeeLabel('speak');
    }

    public function publicApplyFeeLabel(string $type): string
    {
        $rule = $this->applyRuleFor($type);
        if (($rule['fee_mode'] ?? 'fixed') === 'membership' && ! auth()->check()) {
            return 'Depends on membership';
        }

        $fee = $this->feeForApplyType($type, auth()->user());
        if ($fee['amount'] <= 0) {
            return 'Free';
        }

        return $fee['currency'] . ' ' . number_format($fee['amount'], 2);
    }

    public function bannerUrl(): ?string
    {
        $banner = trim((string) ($this->banner_image ?? ''));
        if ($banner === '') {
            return null;
        }
        if (function_exists('displayable_media_url')) {
            $url = displayable_media_url($banner);
            if ($url) {
                return $url;
            }
        }
        if (preg_match('#^https?://#i', $banner) || str_starts_with($banner, '/')) {
            return $banner;
        }

        return asset(ltrim($banner, '/'));
    }

    public function seoTitle(): string
    {
        self::ensureFeatureColumns();
        $fromSeo = trim((string) ($this->seoRecord()?->title ?? ''));
        if ($fromSeo !== '') {
            return $fromSeo;
        }
        $custom = Schema::hasColumn('events', 'seo_title') ? trim((string) ($this->seo_title ?? '')) : '';
        if ($custom !== '') {
            return $custom;
        }

        return trim((string) ($this->title ?? '')) ?: (string) config('app.name');
    }

    public function seoDescription(): string
    {
        self::ensureFeatureColumns();
        $fromSeo = trim((string) ($this->seoRecord()?->meta_description ?? ''));
        if ($fromSeo !== '') {
            return $fromSeo;
        }
        $custom = Schema::hasColumn('events', 'meta_description') ? trim((string) ($this->meta_description ?? '')) : '';
        if ($custom !== '') {
            return $custom;
        }
        $summary = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($this->summary ?? ''))) ?? '');
        if ($summary !== '') {
            if (mb_strlen($summary) <= 160) {
                return $summary;
            }
            $cut = rtrim(mb_substr($summary, 0, 157));
            $cut = preg_replace('/\s+\S*$/u', '', $cut) ?: $cut;

            return rtrim($cut, " \t.,;:") . '...';
        }
        $subtitle = trim((string) ($this->subtitle ?? ''));
        if ($subtitle !== '') {
            return $subtitle;
        }

        return trim((string) ($this->title ?? ''));
    }

    public function seoKeywords(): string
    {
        self::ensureFeatureColumns();
        $fromSeo = trim((string) ($this->seoRecord()?->keywords ?? ''));
        if ($fromSeo !== '') {
            return $fromSeo;
        }
        if (! Schema::hasColumn('events', 'keywords')) {
            return '';
        }

        return trim((string) ($this->keywords ?? ''));
    }

    public function seoImageAlt(): string
    {
        self::ensureFeatureColumns();
        $fromSeo = trim((string) ($this->seoRecord()?->thumbnail_alt ?? ''));
        if ($fromSeo !== '') {
            return $fromSeo;
        }
        $alt = Schema::hasColumn('events', 'thumbnail_alt') ? trim((string) ($this->thumbnail_alt ?? '')) : '';

        return $alt !== '' ? $alt : $this->seoTitle();
    }

    public function seoRobots(): string
    {
        self::ensureFeatureColumns();
        $seo = $this->seoRecord();
        $indexSource = $seo?->robots_index;
        $followSource = $seo?->robots_follow;
        if ($indexSource === null || $indexSource === '') {
            $indexSource = Schema::hasColumn('events', 'robots_index') ? ($this->robots_index ?? 'index') : 'index';
        }
        if ($followSource === null || $followSource === '') {
            $followSource = Schema::hasColumn('events', 'robots_follow') ? ($this->robots_follow ?? 'follow') : 'follow';
        }
        $indexRaw = strtolower(preg_replace('/[^a-z]/', '', (string) $indexSource) ?? 'index');
        $followRaw = strtolower(preg_replace('/[^a-z]/', '', (string) $followSource) ?? 'follow');
        $index = str_contains($indexRaw, 'noindex') ? 'noindex' : 'index';
        $follow = str_contains($followRaw, 'nofollow') ? 'nofollow' : 'follow';

        return $index . ', ' . $follow;
    }

    public function seoIsNoIndex(): bool
    {
        return str_starts_with($this->seoRobots(), 'noindex');
    }

    public function locationLabel(): string
    {
        if (! $this->isPhysical()) {
            return '';
        }
        $parts = array_filter([
            trim((string) ($this->venue ?? '')),
            trim((string) ($this->city ?? '')),
            trim((string) ($this->country ?? '')),
        ]);
        if ($parts !== []) {
            return implode(', ', $parts);
        }

        return $this->eventTypeLabel();
    }

    public function physicalLocationShort(): string
    {
        if (! $this->isPhysical()) {
            return 'Online';
        }

        return $this->venueDisplayLabel() ?: 'Venue TBC';
    }

    /** Full venue line for cards / hero, e.g. hotel + street + city + country. */
    public function venueDisplayLabel(): string
    {
        if (! $this->isPhysical()) {
            return '';
        }

        $parts = [];
        $name = trim((string) ($this->venue ?? ''));
        $address = Schema::hasColumn('events', 'venue_address')
            ? trim((string) ($this->venue_address ?? ''))
            : '';
        $city = trim((string) ($this->city ?? ''));
        $country = trim((string) ($this->country ?? ''));

        if ($name !== '') {
            $parts[] = $name;
        }
        if ($address !== '' && ! in_array($address, $parts, true)) {
            $parts[] = $address;
        }
        foreach ([$city, $country] as $part) {
            if ($part !== '' && ! in_array($part, $parts, true)) {
                $parts[] = $part;
            }
        }

        return implode(', ', $parts);
    }

    public function hasVenueSection(): bool
    {
        if (! $this->isPhysical()) {
            return false;
        }

        return $this->venueDisplayLabel() !== '' || $this->venueMapEmbedSrc() !== null;
    }

    public function venueMapEmbedSrc(): ?string
    {
        if (! Schema::hasColumn('events', 'venue_map_url')) {
            return null;
        }
        $raw = trim((string) ($this->venue_map_url ?? ''));
        if ($raw === '') {
            $query = $this->venueDisplayLabel();
            if ($query === '') {
                return null;
            }

            return 'https://maps.google.com/maps?q=' . rawurlencode($query) . '&z=15&output=embed';
        }

        if (preg_match('#google\.[^/]+/maps/embed#i', $raw) || str_contains($raw, 'output=embed')) {
            return $raw;
        }

        // Share / place URLs: prefer coordinates, else the venue address text.
        if (preg_match('#@(-?\d+\.\d+),(-?\d+\.\d+)#', $raw, $m)) {
            return 'https://maps.google.com/maps?q=' . rawurlencode($m[1] . ',' . $m[2]) . '&z=15&output=embed';
        }

        $query = $this->venueDisplayLabel();
        if ($query === '') {
            $query = preg_match('#^https?://#i', $raw) ? $this->venueDisplayLabel() : $raw;
        }
        if ($query === '') {
            $query = $raw;
        }

        return 'https://maps.google.com/maps?q=' . rawurlencode($query) . '&z=15&output=embed';
    }

    public function dateRangeLabel(): string
    {
        if (! $this->starts_at) {
            return 'Date TBC';
        }
        $tz = $this->timezone ?: config('app.timezone');
        $start = $this->starts_at->timezone($tz);
        if (! $this->ends_at) {
            return $start->format('l, d M Y, H:i') . ($this->timezone ? ' ' . $this->timezone : '');
        }
        $end = $this->ends_at->timezone($tz);
        if ($start->isSameDay($end)) {
            return $start->format('l, d M Y') . ', ' . $start->format('H:i') . '–' . $end->format('H:i')
                . ($this->timezone ? ' ' . $this->timezone : '');
        }

        return $start->format('l, d M Y H:i') . ' – ' . $end->format('l, d M Y H:i')
            . ($this->timezone ? ' ' . $this->timezone : '');
    }

    /** e.g. Sunday, 27 Dec 2026 */
    public function listingDateLabel(): string
    {
        if (! $this->starts_at) {
            return 'Date TBC';
        }
        $tz = $this->timezone ?: config('app.timezone');
        $start = $this->starts_at->timezone($tz);
        if ($this->ends_at) {
            $end = $this->ends_at->timezone($tz);
            if (! $start->isSameDay($end)) {
                return $start->format('l, d M Y') . ' – ' . $end->format('l, d M Y');
            }
        }

        return $start->format('l, d M Y');
    }

    /** e.g. 10:00–14:30 Asia/Dubai */
    public function listingTimeLabel(): string
    {
        if (! $this->starts_at) {
            return 'Time TBC';
        }
        $tz = $this->timezone ?: config('app.timezone');
        $start = $this->starts_at->timezone($tz);
        $tzLabel = $this->timezone ? ' ' . $this->timezone : '';
        if (! $this->ends_at) {
            return $start->format('H:i') . $tzLabel;
        }
        $end = $this->ends_at->timezone($tz);
        if ($start->isSameDay($end)) {
            return $start->format('H:i') . '–' . $end->format('H:i') . $tzLabel;
        }

        return $start->format('d M H:i') . ' – ' . $end->format('d M H:i') . $tzLabel;
    }

    public function cpdCreditsLabel(): ?string
    {
        if (! Schema::hasColumn('events', 'cpd_credits')) {
            return null;
        }
        $value = trim((string) ($this->cpd_credits ?? ''));

        return $value !== '' ? $value : null;
    }

    public function participantsCount(): ?int
    {
        if (! Schema::hasColumn('events', 'capacity')) {
            return null;
        }
        $count = (int) ($this->capacity ?? 0);

        return $count > 0 ? $count : null;
    }

    public function participantsLabel(): ?string
    {
        $count = $this->participantsCount();
        if ($count === null) {
            return null;
        }

        return $count . ' ' . ($count === 1 ? 'Participant' : 'Participants');
    }

    public function contactName(): string
    {
        return Schema::hasColumn('events', 'contact_name')
            ? trim((string) ($this->contact_name ?? ''))
            : '';
    }

    public function contactEmail(): string
    {
        return Schema::hasColumn('events', 'contact_email')
            ? trim((string) ($this->contact_email ?? ''))
            : '';
    }

    public function contactPhone(): string
    {
        return Schema::hasColumn('events', 'contact_phone')
            ? trim((string) ($this->contact_phone ?? ''))
            : '';
    }

    public function contactWhatsapp(): string
    {
        return Schema::hasColumn('events', 'contact_whatsapp')
            ? trim((string) ($this->contact_whatsapp ?? ''))
            : '';
    }

    public function contactNotes(): string
    {
        return Schema::hasColumn('events', 'contact_notes')
            ? trim((string) ($this->contact_notes ?? ''))
            : '';
    }

    public function contactWhatsappHref(): ?string
    {
        $raw = $this->contactWhatsapp();
        if ($raw === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $raw)) {
            return $raw;
        }
        $digits = preg_replace('/\D+/', '', $raw) ?: '';
        if ($digits === '') {
            return null;
        }

        return 'https://wa.me/' . $digits;
    }

    /** @return list<int> */
    public function contactMemberIds(): array
    {
        if (! Schema::hasColumn('events', 'contact_member_ids')) {
            return [];
        }

        $raw = $this->contact_member_ids;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $raw))));
    }

    public function contactMembers()
    {
        $ids = $this->contactMemberIds();
        if ($ids === []) {
            return collect();
        }

        $columns = ['id', 'name', 'email', 'mobile_number'];
        if (Schema::hasColumn('users', 'image')) {
            $columns[] = 'image';
        }
        if (Schema::hasColumn('users', 'event_profile')) {
            $columns[] = 'event_profile';
        }
        if (Schema::hasColumn('users', 'approved')) {
            $columns[] = 'approved';
        }

        $users = \App\Models\User::query()
            ->whereIn('id', $ids)
            ->get($columns)
            ->keyBy('id');

        return collect($ids)->map(fn ($id) => $users->get($id))->filter()->values();
    }

    /** @return list<int> */
    public function contactSpeakerIds(): array
    {
        if (! Schema::hasColumn('events', 'contact_speaker_ids')) {
            return [];
        }

        $raw = $this->contact_speaker_ids;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $raw))));
    }

    public function contactSpeakers()
    {
        $ids = $this->contactSpeakerIds();
        if ($ids === []) {
            return collect();
        }

        try {
            \App\Models\EventSpeaker::ensureTable();
            $speakers = \App\Models\EventSpeaker::query()
                ->with('user')
                ->whereIn('id', $ids)
                ->get()
                ->keyBy('id');
        } catch (\Throwable $e) {
            return collect();
        }

        return collect($ids)->map(fn ($id) => $speakers->get($id))->filter()->values();
    }

    /**
     * Public contact cards: selected members, then selected speakers.
     *
     * @return list<array<string, mixed>>
     */
    public function contactPeople(): array
    {
        $people = [];
        $seenUsers = [];

        foreach ($this->contactMembers() as $member) {
            $seenUsers[(int) $member->id] = true;
            $profile = method_exists($member, 'eventProfile') ? $member->eventProfile() : [];
            $profileUrl = null;
            if ((int) ($member->approved ?? 0) === 1 && method_exists($member, 'eventPublicProfileIsVisible') && $member->eventPublicProfileIsVisible()) {
                $profileUrl = route('events.members.show', $member->id);
            }
            $memberPhoto = \App\Models\EventSpeaker::resolvePhotoUrl($member->image ?? null);
            if (! $memberPhoto) {
                $linkedSpeaker = \App\Models\EventSpeaker::query()->where('user_id', $member->id)->orderByDesc('id')->first();
                $memberPhoto = $linkedSpeaker ? $linkedSpeaker->photoUrl() : null;
            }
            $people[] = [
                'name' => function_exists('display_person_name') ? display_person_name((string) $member->name) : (string) $member->name,
                'photo' => $memberPhoto,
                'job_title' => trim((string) ($profile['job_title'] ?? '')),
                'organisation' => trim((string) ($profile['organisation'] ?? '')),
                'email' => trim((string) ($member->email ?? '')),
                'phone' => trim((string) ($member->mobile_number ?? '')),
                'profile_url' => $profileUrl,
            ];
        }

        foreach ($this->contactSpeakers() as $speaker) {
            $userId = (int) ($speaker->user_id ?? 0);
            if ($userId > 0 && isset($seenUsers[$userId])) {
                continue;
            }
            $user = $speaker->user;
            $people[] = [
                'name' => function_exists('display_person_name') ? display_person_name((string) $speaker->name) : (string) $speaker->name,
                'photo' => $speaker->photoUrl(),
                'job_title' => trim((string) ($speaker->job_title ?? '')),
                'organisation' => trim((string) ($speaker->organisation ?? '')),
                'email' => trim((string) ($user->email ?? '')),
                'phone' => trim((string) ($user->mobile_number ?? '')),
                'profile_url' => $speaker->publicProfileUrl(),
            ];
        }

        return $people;
    }

    public function hasContactSection(): bool
    {
        return $this->contactPeople() !== []
            || $this->contactName() !== ''
            || $this->contactEmail() !== ''
            || $this->contactPhone() !== ''
            || $this->contactWhatsapp() !== ''
            || $this->contactNotes() !== '';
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
