<?php

namespace App\Services;

use App\Models\Role;
use Illuminate\Support\Facades\Schema;

class ConsultingRoleService
{
    public static function signupRoleName(): string
    {
        return 'consulting_client';
    }

    /**
     * @return array<string, string>
     */
    public static function definitions(): array
    {
        return [
            'consulting_client' => 'Consulting account — sign in, manage the session, and view payments.',
        ];
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_keys(self::definitions());
    }

    public static function ensureRoles(): array
    {
        if (! Schema::hasTable('roles')) {
            return [];
        }

        $created = [];
        foreach (self::definitions() as $name => $description) {
            $role = Role::query()->firstOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
            if (! filled($role->description)) {
                $role->description = $description;
                $role->save();
            }
            $created[] = $role;
        }

        return $created;
    }

    public static function isConsultingRoleName(?string $name): bool
    {
        $key = str_replace(['-', ' '], '_', strtolower(trim((string) $name)));

        return in_array($key, self::names(), true);
    }
}
