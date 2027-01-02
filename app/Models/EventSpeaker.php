<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventSpeaker extends Model
{
    protected $table = 'event_speakers';

    protected $fillable = [
        'event_id', 'user_id', 'name', 'job_title', 'organisation', 'bio',
        'credentials', 'photo', 'website_url', 'linkedin_url', 'instagram_url',
        'country', 'sort_order', 'is_public', 'is_featured', 'featured_role',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('event_speakers')) {
                self::ensureExtraColumns();

                return true;
            }
            Schema::create('event_speakers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('name', 180);
                $table->string('job_title', 180)->nullable();
                $table->string('organisation', 180)->nullable();
                $table->text('bio')->nullable();
                $table->string('credentials', 255)->nullable();
                $table->string('photo', 255)->nullable();
                $table->string('website_url', 255)->nullable();
                $table->string('linkedin_url', 255)->nullable();
                $table->string('instagram_url', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_public')->default(true);
                $table->boolean('is_featured')->default(false);
                $table->string('featured_role', 80)->nullable(); // host|guest_of_honour|keynote
                $table->timestamps();
            });

            self::ensureExtraColumns();

            return Schema::hasTable('event_speakers');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_speakers');
        }
    }

    public static function ensureExtraColumns(): void
    {
        if (! Schema::hasTable('event_speakers')) {
            return;
        }
        $columns = [
            'user_id' => fn (Blueprint $t) => $t->unsignedBigInteger('user_id')->nullable()->index()->after('event_id'),
            'credentials' => fn (Blueprint $t) => $t->string('credentials', 255)->nullable()->after('bio'),
            'instagram_url' => fn (Blueprint $t) => $t->string('instagram_url', 255)->nullable()->after('linkedin_url'),
            'is_featured' => fn (Blueprint $t) => $t->boolean('is_featured')->default(false)->after('is_public'),
            'featured_role' => fn (Blueprint $t) => $t->string('featured_role', 80)->nullable()->after('is_featured'),
            'country' => fn (Blueprint $t) => $t->string('country', 120)->nullable()->after('organisation'),
        ];
        self::ensureNullableEventId();
        foreach ($columns as $name => $adder) {
            try {
                if (Schema::hasColumn('event_speakers', $name)) {
                    continue;
                }
                Schema::table('event_speakers', $adder);
            } catch (\Throwable $e) {
            }
        }
    }

    public static function ensureUserIdColumn(): void
    {
        self::ensureExtraColumns();
    }

    /** Library speakers are stored with no event, so any event can reuse them. */
    public static function ensureNullableEventId(): void
    {
        if (! Schema::hasTable('event_speakers') || ! Schema::hasColumn('event_speakers', 'event_id')) {
            return;
        }

        try {
            $column = collect(Schema::getColumns('event_speakers'))->firstWhere('name', 'event_id');
            if (is_array($column) && ! empty($column['nullable'])) {
                return;
            }
            \Illuminate\Support\Facades\DB::statement('ALTER TABLE event_speakers MODIFY event_id BIGINT UNSIGNED NULL');
        } catch (\Throwable $e) {
            // Live schema stays usable if the host blocks ALTER.
        }
    }

    public function scopeLibrary($query)
    {
        self::ensureNullableEventId();

        return $query->whereNull('event_id');
    }

    public static function choicesForEvent(int $eventId)
    {
        self::ensureTable();
        self::ensureNullableEventId();

        return static::query()
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Detailed speaker profile URL when a linked event user is approved for public view.
     * No user_id / pending / hidden → null (name stays plain text).
     */
    public function publicProfileUrl(): ?string
    {
        if (! $this->user_id) {
            return null;
        }

        $user = $this->relationLoaded('user') ? $this->user : $this->user()->first();
        if (! $user) {
            return null;
        }

        if ((int) ($user->approved ?? 0) !== 1) {
            return null;
        }

        if (! method_exists($user, 'eventPublicProfileIsVisible') || ! $user->eventPublicProfileIsVisible()) {
            return null;
        }

        return route('events.members.show', $user->id);
    }

    public function agendaRoleLabel(): string
    {
        $sessionRole = trim((string) ($this->agenda_role ?? ''));
        if ($sessionRole !== '') {
            return EventAgendaSession::speakerTypeLabel($sessionRole);
        }

        $role = strtolower(trim((string) ($this->featured_role ?? '')));

        return match ($role) {
            'host' => 'Host',
            'host_speaker', 'host & speaker' => 'Host & Speaker',
            'co_host', 'co-host' => 'Co-Host',
            'speaker' => 'Speaker',
            'guest_speaker' => 'Guest Speaker',
            'guest_of_honor', 'guest_of_honour', 'guest of honour', 'guest of honor' => 'Guest of Honor',
            'sponsor_speaker' => 'Sponsor Speaker',
            'moderator' => 'Moderator',
            'panelist' => 'Panelist',
            'keynote' => 'Keynote Speaker',
            default => 'Speaker',
        };
    }

    public function primaryTitleLabel(): string
    {
        return collect([
            trim((string) ($this->job_title ?? '')),
            trim((string) ($this->organisation ?? '')),
        ])->filter()->implode(' · ');
    }

    /** Bio / credentials lines shown as affiliation bullets on agenda cards. */
    public function affiliationLines(): array
    {
        $lines = [];
        $credentials = trim((string) ($this->credentials ?? ''));
        if ($credentials !== '') {
            foreach (preg_split('/\r\n|\r|\n|;/', $credentials) ?: [] as $line) {
                $line = trim((string) $line);
                if ($line !== '') {
                    $lines[] = $line;
                }
            }
        }
        $bioHtml = (string) ($this->bio ?? '');
        $bioHtml = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $bioHtml) ?? $bioHtml;
        $bioHtml = preg_replace('/<\/\s*(p|div|li|h[1-6])\s*>/i', "\n", $bioHtml) ?? $bioHtml;
        $bio = trim(html_entity_decode(strip_tags($bioHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($bio !== '') {
            foreach (preg_split('/\r\n|\r|\n/', $bio) ?: [] as $line) {
                $line = trim((string) $line);
                if ($line !== '' && ! in_array($line, $lines, true)) {
                    $lines[] = $line;
                }
            }
        }

        return array_values($lines);
    }

    public function photoUrl(): ?string
    {
        $candidates = [];
        $photo = trim((string) $this->photo);
        if ($photo !== '') {
            $candidates[] = $photo;
        }

        $user = $this->relationLoaded('user') ? $this->user : $this->user()->first();
        $userImage = trim((string) ($user->image ?? ''));
        if ($userImage !== '' && ! in_array($userImage, $candidates, true)) {
            $candidates[] = $userImage;
        }

        foreach ($candidates as $candidate) {
            $url = self::resolvePhotoUrl($candidate);
            if ($url) {
                return $url;
            }
        }

        return null;
    }

    /**
     * Return a photo URL that can actually be shown. Missing local files stay hidden
     * so cards fall back to initials instead of a broken image.
     */
    public static function resolvePhotoUrl(mixed $photo): ?string
    {
        if (is_array($photo)) {
            $photo = $photo['path'] ?? $photo['url'] ?? $photo['image'] ?? ($photo[0] ?? null);
        }

        $photo = trim((string) $photo);
        if ($photo === '' || $photo === 'null') {
            return null;
        }

        if (function_exists('displayable_media_url')) {
            $url = displayable_media_url($photo);
            if ($url) {
                return $url;
            }
        }

        $normalized = ltrim(str_replace('\\', '/', $photo), '/');
        if (str_starts_with($normalized, 'uploads/profiles/')) {
            $fallback = 'images/profiles/' . basename($normalized);
            if (function_exists('displayable_media_url')) {
                $url = displayable_media_url($fallback);
                if ($url) {
                    return $url;
                }
            }
        }

        $wordpress = self::wordpressPhotoUrl($photo);
        if ($wordpress) {
            return $wordpress;
        }

        if (preg_match('#^https?://#i', $photo)) {
            $host = strtolower((string) parse_url($photo, PHP_URL_HOST));
            $ownHosts = [
                'eduberkeley.com',
                'www.eduberkeley.com',
                'berkeleyschool.org',
                'www.berkeleyschool.org',
            ];
            $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
            if ($appHost !== '') {
                $ownHosts[] = $appHost;
                $ownHosts[] = 'www.' . $appHost;
            }

            if ($host !== '' && ! in_array($host, $ownHosts, true)) {
                return $photo;
            }
        }

        return null;
    }

    private static function wordpressPhotoUrl(string $photo): ?string
    {
        $path = $photo;
        if (preg_match('#^https?://#i', $photo)) {
            $path = (string) parse_url($photo, PHP_URL_PATH);
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($path, 'images/library/')) {
            $path = substr($path, strlen('images/library/'));
        }
        if (! str_starts_with($path, 'wp-content/uploads/')) {
            return null;
        }

        return 'https://women.berkeleyme.com/' . $path;
    }
}
