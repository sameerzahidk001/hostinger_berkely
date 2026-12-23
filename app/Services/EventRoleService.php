<?php

namespace App\Services;

use App\Models\Role;
use Illuminate\Support\Facades\Schema;

class EventRoleService
{
    /**
     * @return array<string, string> name => description
     */
    public static function definitions(): array
    {
        return [
            // Base account for /events signup — participation roles attach later per application.
            'event_member' => 'Events account holder — browse and apply to Berkeley events.',
            'event_attendee' => 'Event Attendee — register and attend Berkeley events.',
            'event_speaker' => 'Event Speaker — speak at events and maintain a public profile.',
            'event_sponsor' => 'Event Sponsor — sponsorship enquiries and partner profile.',
            'event_exhibitor' => 'Event Exhibitor — exhibit at Berkeley events.',
            'event_award_nominee' => 'Award Nominee — award nominations and related events.',
        ];
    }

    /** Role assigned on public /events/register (no picker). */
    public static function signupRoleName(): string
    {
        return 'event_member';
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

    public static function isEventRoleName(?string $name): bool
    {
        $key = str_replace(['-', ' '], '_', strtolower(trim((string) $name)));

        return str_starts_with($key, 'event_') && in_array($key, self::names(), true);
    }

    public static function label(?string $name): string
    {
        $key = str_replace(['-', ' '], '_', strtolower(trim((string) $name)));

        return match ($key) {
            'event_member' => 'Standard Member',
            'event_attendee' => 'Attendee',
            'event_speaker' => 'Speaker',
            'event_sponsor' => 'Sponsor',
            'event_exhibitor' => 'Exhibitor',
            'event_award_nominee' => 'Award nominee',
            default => ucfirst(str_replace('_', ' ', $key)),
        };
    }

    /**
     * @return list<string>
     */
    public static function visibleLabelsForUser($user): array
    {
        if (! $user) {
            return [];
        }

        if (method_exists($user, 'eventMembershipTypeLabel')) {
            return [$user->eventMembershipTypeLabel()];
        }

        return ['Standard Member'];
    }
}
