<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EventTicketType extends Model
{
    protected $table = 'event_ticket_types';

    protected $fillable = [
        'name', 'slug', 'badge_image',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('event_ticket_types')) {
                Schema::create('event_ticket_types', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 180);
                    $table->string('slug', 200)->unique();
                    $table->string('badge_image', 255)->nullable();
                    $table->timestamps();
                });
            }

            return Schema::hasTable('event_ticket_types');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_ticket_types');
        }
    }

    public function badgeUrl(): ?string
    {
        $path = trim((string) ($this->badge_image ?? ''));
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

    public function badgeAbsolutePath(): ?string
    {
        $path = trim((string) ($this->badge_image ?? ''));
        if ($path === '') {
            return null;
        }
        if (function_exists('restore_public_upload_if_missing')) {
            restore_public_upload_if_missing($path);
        }
        $absolute = public_path(ltrim(str_replace('\\', '/', $path), '/'));

        return is_file($absolute) ? $absolute : null;
    }

    public static function makeSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'ticket-type';
        $slug = $base;
        $i = 2;
        while (self::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }

    public static function forUser($user): ?self
    {
        if (! $user || ! self::ensureTable() || ! class_exists(EventMembershipType::class)) {
            return null;
        }

        $membership = EventMembershipType::typeForUser($user);
        if (! $membership || ! Schema::hasColumn('event_membership_types', 'ticket_type_id')) {
            return null;
        }

        $id = (int) ($membership->ticket_type_id ?? 0);
        if ($id < 1) {
            return null;
        }

        return self::query()->find($id);
    }
}
