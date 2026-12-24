<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EventMembershipType extends Model
{
    protected $table = 'event_membership_types';

    protected $fillable = [
        'name', 'slug', 'features', 'badge_image', 'card_background', 'ticket_type_id', 'price', 'currency', 'is_paid', 'is_default', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_paid' => 'boolean',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'price' => 'float',
    ];

    public static function ensureTable(): bool
    {
        try {
            $created = false;
            if (! Schema::hasTable('event_membership_types')) {
                Schema::create('event_membership_types', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 180);
                    $table->string('slug', 200)->unique();
                    $table->text('features')->nullable();
                    $table->string('badge_image', 255)->nullable();
                    $table->string('card_background', 255)->nullable();
                    $table->unsignedBigInteger('ticket_type_id')->nullable();
                    $table->decimal('price', 10, 2)->nullable();
                    $table->string('currency', 8)->nullable();
                    $table->boolean('is_paid')->default(false);
                    $table->boolean('is_default')->default(false);
                    $table->boolean('is_active')->default(true);
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->timestamps();
                });
                $created = Schema::hasTable('event_membership_types');
            }

            self::ensureFeaturesColumn();
            self::ensureBadgeColumn();
            self::ensureCardBackgroundColumn();
            self::ensureTicketTypeColumn();
            self::ensurePriceColumns();

            if ($created) {
                self::seedDefaults();
            }

            return Schema::hasTable('event_membership_types');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_membership_types');
        }
    }

    public static function ensureFeaturesColumn(): void
    {
        try {
            if (! Schema::hasTable('event_membership_types') || Schema::hasColumn('event_membership_types', 'features')) {
                return;
            }
            Schema::table('event_membership_types', function (Blueprint $table) {
                $table->text('features')->nullable()->after('slug');
            });
        } catch (\Throwable $e) {
        }
    }

    public static function ensureBadgeColumn(): void
    {
        try {
            if (! Schema::hasTable('event_membership_types') || Schema::hasColumn('event_membership_types', 'badge_image')) {
                return;
            }
            Schema::table('event_membership_types', function (Blueprint $table) {
                $table->string('badge_image', 255)->nullable()->after('features');
            });
        } catch (\Throwable $e) {
        }
    }

    public static function ensureCardBackgroundColumn(): void
    {
        try {
            if (! Schema::hasTable('event_membership_types') || Schema::hasColumn('event_membership_types', 'card_background')) {
                return;
            }
            Schema::table('event_membership_types', function (Blueprint $table) {
                $column = $table->string('card_background', 255)->nullable();
                if (Schema::hasColumn('event_membership_types', 'badge_image')) {
                    $column->after('badge_image');
                }
            });
        } catch (\Throwable $e) {
        }
    }

    public static function ensureTicketTypeColumn(): void
    {
        try {
            if (! Schema::hasTable('event_membership_types') || Schema::hasColumn('event_membership_types', 'ticket_type_id')) {
                return;
            }
            Schema::table('event_membership_types', function (Blueprint $table) {
                $column = $table->unsignedBigInteger('ticket_type_id')->nullable();
                if (Schema::hasColumn('event_membership_types', 'card_background')) {
                    $column->after('card_background');
                }
            });
        } catch (\Throwable $e) {
        }
    }

    public function ticketType()
    {
        return $this->belongsTo(EventTicketType::class, 'ticket_type_id');
    }

    public static function ensurePriceColumns(): void
    {
        try {
            if (! Schema::hasTable('event_membership_types')) {
                return;
            }
            if (! Schema::hasColumn('event_membership_types', 'price')) {
                Schema::table('event_membership_types', function (Blueprint $table) {
                    $table->decimal('price', 10, 2)->nullable();
                });
            }
            if (! Schema::hasColumn('event_membership_types', 'currency')) {
                Schema::table('event_membership_types', function (Blueprint $table) {
                    $table->string('currency', 8)->nullable();
                });
            }
        } catch (\Throwable $e) {
        }
    }

    public function badgeUrl(): ?string
    {
        if (! Schema::hasColumn('event_membership_types', 'badge_image')) {
            return null;
        }

        return $this->storedImageUrl($this->badge_image ?? null);
    }

    public function cardBackgroundUrl(): ?string
    {
        if (! Schema::hasColumn('event_membership_types', 'card_background')) {
            return null;
        }

        return $this->storedImageUrl($this->card_background ?? null);
    }

    public function cardBackgroundIsLight(): bool
    {
        $path = trim((string) ($this->card_background ?? ''));
        if ($path === '' || ! Schema::hasColumn('event_membership_types', 'card_background')) {
            return false;
        }
        if (function_exists('restore_public_upload_if_missing')) {
            restore_public_upload_if_missing($path);
        }
        $absolute = public_path(ltrim(str_replace('\\', '/', $path), '/'));
        if (! is_file($absolute) || ! function_exists('imagecreatefromstring')) {
            return false;
        }

        try {
            $raw = @file_get_contents($absolute);
            $image = $raw ? @imagecreatefromstring($raw) : false;
            if (! $image) {
                return false;
            }
            $width = imagesx($image);
            $height = imagesy($image);
            $sum = 0;
            $samples = 0;
            for ($i = 0; $i < 12; $i++) {
                $x = (int) min($width - 1, max(0, (($i % 4) + 0.5) * $width / 4));
                $y = (int) min($height - 1, max(0, (intdiv($i, 4) + 0.5) * $height / 3));
                $rgb = imagecolorat($image, $x, $y);
                $r = ($rgb >> 16) & 255;
                $g = ($rgb >> 8) & 255;
                $b = $rgb & 255;
                $sum += (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
                $samples++;
            }
            imagedestroy($image);

            return $samples > 0 && ($sum / $samples) >= 160;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function storedImageUrl(mixed $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }
        if (function_exists('displayable_media_url')) {
            $url = displayable_media_url($path);
            if ($url) {
                return $url;
            }
        }
        if (preg_match('#^https?://#i', $path) || str_starts_with($path, '/')) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }

    public static function typeForUser($user): ?self
    {
        if (! $user || ! self::ensureTable()) {
            return null;
        }

        $slug = method_exists($user, 'eventMembershipTypeSlug')
            ? $user->eventMembershipTypeSlug()
            : 'standard-member';

        $type = self::query()->where('slug', $slug)->first();
        if ($type) {
            return $type;
        }

        return self::defaultType();
    }

    public static function seedDefaults(): void
    {
        if (! Schema::hasTable('event_membership_types')) {
            return;
        }

        $defaults = [
            ['name' => 'Standard Member', 'slug' => 'standard-member', 'is_paid' => false, 'is_default' => true, 'sort_order' => 10],
            ['name' => 'Paid Member', 'slug' => 'paid-member', 'is_paid' => true, 'is_default' => false, 'sort_order' => 20],
        ];

        foreach ($defaults as $row) {
            try {
                self::query()->firstOrCreate(
                    ['slug' => $row['slug']],
                    [
                        'name' => $row['name'],
                        'is_paid' => $row['is_paid'],
                        'is_default' => $row['is_default'],
                        'is_active' => true,
                        'sort_order' => $row['sort_order'],
                    ]
                );
            } catch (\Throwable $e) {
            }
        }
    }

    public static function makeSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'membership-type';
        $slug = $base;
        $i = 2;
        while (self::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }

    public static function defaultType(): ?self
    {
        if (! self::ensureTable()) {
            return null;
        }

        return self::query()->where('is_default', true)->orderBy('sort_order')->first()
            ?: self::query()->where('slug', 'standard-member')->first()
            ?: self::query()->orderBy('sort_order')->first();
    }

    public static function labelForUser($user): string
    {
        $fallback = 'Standard Member';
        if (! $user) {
            return $fallback;
        }

        self::ensureTable();
        $slug = method_exists($user, 'eventMembershipTypeSlug')
            ? $user->eventMembershipTypeSlug()
            : 'standard-member';

        if (Schema::hasTable('event_membership_types')) {
            $type = self::query()->where('slug', $slug)->first();
            if ($type) {
                return (string) $type->name;
            }
            $default = self::defaultType();
            if ($default) {
                return (string) $default->name;
            }
        }

        return in_array($slug, ['paid-member', 'paid', 'paid_member'], true) ? 'Paid Member' : $fallback;
    }
}
