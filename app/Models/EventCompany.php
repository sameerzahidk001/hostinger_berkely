<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventCompany extends Model
{
    protected $table = 'event_companies';

    protected $fillable = [
        'company_name', 'website_url', 'logo', 'bio', 'country',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('event_companies')) {
                Schema::create('event_companies', function (Blueprint $table) {
                    $table->id();
                    $table->string('company_name', 180);
                    $table->string('website_url', 255)->nullable();
                    $table->string('logo', 255)->nullable();
                    $table->text('bio')->nullable();
                    $table->timestamps();
                });
            }

            self::ensureExtraColumns();
            EventPartner::ensureTable();
            self::syncFromExistingPartners();

            return Schema::hasTable('event_companies');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_companies');
        }
    }

    public static function ensureExtraColumns(): void
    {
        if (! Schema::hasTable('event_companies') || Schema::hasColumn('event_companies', 'country')) {
            return;
        }
        try {
            Schema::table('event_companies', function (Blueprint $table) {
                $table->string('country', 120)->nullable()->after('company_name');
            });
        } catch (\Throwable $e) {
        }
    }

    public static function syncFromExistingPartners(): void
    {
        if (! Schema::hasTable('event_companies') || ! Schema::hasTable('event_partners')) {
            return;
        }
        if (! Schema::hasColumn('event_partners', 'company_id')) {
            return;
        }

        try {
            $partners = EventPartner::query()
                ->where(function ($query) {
                    $query->whereNull('company_id')->orWhere('company_id', 0);
                })
                ->orderBy('id')
                ->get();
        } catch (\Throwable $e) {
            return;
        }

        $companies = static::query()->get();
        foreach ($partners as $partner) {
            $name = trim((string) ($partner->getAttributes()['company_name'] ?? ''));
            $logo = trim((string) ($partner->getAttributes()['logo'] ?? ''));
            $website = trim((string) ($partner->getAttributes()['website_url'] ?? ''));
            $bio = trim((string) ($partner->getAttributes()['bio'] ?? ''));
            if ($name === '' && $logo === '') {
                continue;
            }

            $match = $companies->first(function (self $company) use ($name, $logo) {
                $sameName = strcasecmp(trim((string) $company->company_name), $name) === 0;
                $sameLogo = $logo !== '' && trim((string) $company->logo) === $logo;

                return $sameName && ($logo === '' || $sameLogo || trim((string) $company->logo) === '');
            });

            if (! $match) {
                $match = static::query()->create([
                    'company_name' => $name !== '' ? $name : 'Company',
                    'website_url' => $website !== '' ? $website : null,
                    'logo' => $logo !== '' ? $logo : null,
                    'bio' => $bio !== '' ? $bio : null,
                ]);
                $companies->push($match);
            } elseif (trim((string) $match->logo) === '' && $logo !== '') {
                $match->logo = $logo;
                $match->save();
            }

            $partner->company_id = $match->id;
            $partner->save();
        }
    }

    public function assignments()
    {
        return $this->hasMany(EventPartner::class, 'company_id');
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
