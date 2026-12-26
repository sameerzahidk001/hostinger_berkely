<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventPartner extends Model
{
    protected $table = 'event_partners';

    public const AREAS = [
        'overview' => 'Overview',
        'sponsor' => 'Sponsors',
        'exhibitor' => 'Exhibitors',
        'event_by' => 'Event by',
    ];

    protected $fillable = [
        'event_id', 'display_area', 'section_label', 'company_name', 'website_url', 'logo', 'bio', 'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('event_partners')) {
                Schema::create('event_partners', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('event_id')->index();
                    $table->string('display_area', 20)->default('overview')->index();
                    $table->string('section_label', 120); // e.g. Event by, Hosted by, Sponsored by
                    $table->string('company_name', 180);
                    $table->string('website_url', 255)->nullable();
                    $table->string('logo', 255)->nullable();
                    $table->text('bio')->nullable();
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->timestamps();
                });
            }

            if (Schema::hasTable('event_partners')) {
                if (! Schema::hasColumn('event_partners', 'display_area')) {
                    Schema::table('event_partners', function (Blueprint $table) {
                        $table->string('display_area', 20)->default('overview')->index()->after('event_id');
                    });
                }
                if (! Schema::hasColumn('event_partners', 'bio')) {
                    Schema::table('event_partners', function (Blueprint $table) {
                        $table->text('bio')->nullable()->after('logo');
                    });
                }
            }

            return Schema::hasTable('event_partners');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_partners');
        }
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function displayArea(): string
    {
        $area = trim((string) ($this->display_area ?? 'overview'));

        return array_key_exists($area, self::AREAS) ? $area : 'overview';
    }

    public function logoUrl(): ?string
    {
        $logo = trim((string) ($this->logo ?? ''));
        if ($logo === '') {
            return null;
        }
        if (function_exists('displayable_media_url')) {
            $url = displayable_media_url($logo);
            if ($url) {
                return $url;
            }
        }
        if (preg_match('#^https?://#i', $logo) || str_starts_with($logo, '/')) {
            return $logo;
        }

        return asset(ltrim($logo, '/'));
    }

    public function websiteHref(): ?string
    {
        $url = trim((string) ($this->website_url ?? ''));
        if ($url === '') {
            return null;
        }
        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }

        return $url;
    }

    public function bioText(): string
    {
        return trim((string) ($this->bio ?? ''));
    }
}
