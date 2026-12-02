<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventPartner extends Model
{
    protected $table = 'event_partners';

    protected $fillable = [
        'event_id', 'section_label', 'company_name', 'website_url', 'logo', 'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('event_partners')) {
                return true;
            }
            Schema::create('event_partners', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->index();
                $table->string('section_label', 120); // e.g. Event by, Hosted by, Sponsored by
                $table->string('company_name', 180);
                $table->string('website_url', 255)->nullable();
                $table->string('logo', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });

            return Schema::hasTable('event_partners');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_partners');
        }
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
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
}
