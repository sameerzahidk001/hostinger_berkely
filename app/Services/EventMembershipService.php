<?php

namespace App\Services;

use App\Models\EventMembershipType;
use App\Models\User;
use Carbon\Carbon;

class EventMembershipService
{
    public static function sync(?User $user): void
    {
        if (! $user) {
            return;
        }

        try {
            User::ensureEventProfileColumn();
            EventMembershipType::ensureTable();

            $profile = is_array($user->event_profile) ? $user->event_profile : [];
            $started = self::parseDate($profile['membership_started_at'] ?? null);
            $expires = self::parseDate($profile['membership_expires_at'] ?? null);
            $changed = false;

            if (! $started) {
                $started = now();
                $profile['membership_started_at'] = $started->toDateString();
                $changed = true;
            }

            $type = EventMembershipType::typeForUser($user);
            $isPaid = self::isPaidType($type);
            if ($isPaid && ! $expires) {
                $expires = $started->copy()->addYear();
                $profile['membership_expires_at'] = $expires->toDateString();
                $changed = true;
            }
            if (! $isPaid && filled($profile['membership_expires_at'] ?? null)) {
                unset($profile['membership_expires_at']);
                $expires = null;
                $changed = true;
            }
            if ($isPaid && $expires && now()->startOfDay()->gt($expires->copy()->startOfDay())) {
                $default = EventMembershipType::defaultType();
                $profile['membership_type'] = $default?->slug ?: 'standard-member';
                $profile['membership_started_at'] = now()->toDateString();
                unset($profile['membership_expires_at'], $profile['membership_pending_type_id'], $profile['membership_pending_amount'], $profile['membership_pending_currency']);
                $changed = true;
            }

            if ($changed) {
                $user->event_profile = $profile;
                $user->save();
            }
        } catch (\Throwable $e) {
        }
    }

    public static function activate(User $user, EventMembershipType $type, array $payment = []): void
    {
        User::ensureEventProfileColumn();
        $profile = is_array($user->event_profile) ? $user->event_profile : [];
        $profile['membership_type'] = $type->slug;
        $profile['membership_started_at'] = now()->toDateString();
        if (self::isPaidType($type)) {
            $profile['membership_expires_at'] = now()->addYear()->toDateString();
        } else {
            unset($profile['membership_expires_at']);
        }

        $amount = array_key_exists('amount', $payment) ? (float) $payment['amount'] : (float) ($type->price ?? 0);
        $currency = strtoupper(trim((string) ($payment['currency'] ?? ($type->currency ?: 'AED')))) ?: 'AED';
        $profile['membership_paid_amount'] = $amount;
        $profile['membership_paid_currency'] = $currency;
        $profile['membership_payment_status'] = $amount > 0 ? 'paid' : 'free';
        $profile['membership_paid_at'] = now()->toDateTimeString();
        if (! empty($payment['reference'])) {
            $profile['membership_payment_reference'] = (string) $payment['reference'];
        } else {
            unset($profile['membership_payment_reference']);
        }

        unset($profile['membership_pending_type_id'], $profile['membership_pending_amount'], $profile['membership_pending_currency']);
        $user->event_profile = $profile;
        $user->save();
    }

    public static function startedAt(?User $user): ?Carbon
    {
        return $user ? self::parseDate($user->eventProfile('membership_started_at')) : null;
    }

    public static function expiresAt(?User $user): ?Carbon
    {
        return $user ? self::parseDate($user->eventProfile('membership_expires_at')) : null;
    }

    public static function startedLabel(?User $user): string
    {
        $date = self::startedAt($user);

        return $date ? $date->format('d M Y') : '—';
    }

    public static function expiryLabel(?User $user): string
    {
        if ($user) {
            $type = EventMembershipType::typeForUser($user);
            if (! self::isPaidType($type)) {
                return 'Valid forever';
            }
        }

        $date = self::expiresAt($user);

        return $date ? $date->format('d M Y') : '—';
    }

    public static function isPaidType(?EventMembershipType $type): bool
    {
        return (bool) ($type && $type->is_paid && ! $type->is_default && $type->slug !== 'standard-member');
    }

    public static function needsRenewalReminder(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        self::sync($user);
        $user->refresh();

        $type = EventMembershipType::typeForUser($user);
        if (! $type || ! $type->is_paid || $type->is_default || $type->slug === 'standard-member') {
            return false;
        }

        $started = self::startedAt($user);
        $expires = self::expiresAt($user);
        if (! $started || ! $expires) {
            return false;
        }

        $remindFrom = $started->copy()->addMonths(11)->startOfDay();

        return now()->startOfDay()->gte($remindFrom) && now()->startOfDay()->lte($expires->copy()->startOfDay());
    }

    public static function feeLabel(EventMembershipType $type): string
    {
        $amount = (float) ($type->price ?? 0);
        $currency = strtoupper(trim((string) ($type->currency ?: 'AED'))) ?: 'AED';
        if ($amount <= 0) {
            return 'Free';
        }

        return $currency . ' ' . number_format($amount, 2);
    }

    public static function paymentLabel(?User $user, ?EventMembershipType $type = null): string
    {
        $type = $type ?: ($user ? EventMembershipType::typeForUser($user) : null);
        $amount = $user ? $user->eventProfile('membership_paid_amount') : null;
        $currency = $user ? strtoupper(trim((string) $user->eventProfile('membership_paid_currency'))) : '';
        $status = $user ? strtolower(trim((string) $user->eventProfile('membership_payment_status'))) : '';

        if ($amount === null || $amount === '') {
            return $type ? self::feeLabel($type) : 'Free';
        }

        $amount = (float) $amount;
        if ($status === 'free' || $amount <= 0) {
            return 'Free';
        }

        if ($currency === '') {
            $currency = strtoupper(trim((string) (optional($type)->currency ?: 'AED'))) ?: 'AED';
        }

        return 'Paid · ' . $currency . ' ' . number_format($amount, 2);
    }

    public static function paymentDetails(?User $user, ?EventMembershipType $type = null): array
    {
        $type = $type ?: ($user ? EventMembershipType::typeForUser($user) : null);
        $label = self::paymentLabel($user, $type);
        $paidAt = $user ? self::parseDate($user->eventProfile('membership_paid_at')) : null;
        $reference = $user ? trim((string) $user->eventProfile('membership_payment_reference')) : '';
        $isPaid = str_starts_with($label, 'Paid');

        return [
            'label' => $label,
            'is_paid' => $isPaid,
            'paid_at' => $paidAt ? $paidAt->format('d M Y, H:i') : '',
            'reference' => $reference,
        ];
    }

    public static function typeRank(?EventMembershipType $type): array
    {
        if (! $type) {
            return [0.0, 0, 0];
        }

        return [(float) ($type->price ?? 0), (int) ($type->sort_order ?? 0), (int) $type->id];
    }

    public static function compareTypes(?EventMembershipType $left, ?EventMembershipType $right): int
    {
        return self::typeRank($left) <=> self::typeRank($right);
    }

    public static function isHighestType(?EventMembershipType $current): bool
    {
        if (! $current) {
            return false;
        }

        $types = EventMembershipType::query()->where('is_active', true)->get();
        foreach ($types as $type) {
            if (self::compareTypes($type, $current) > 0) {
                return false;
            }
        }

        return true;
    }

    private static function parseDate(mixed $value): ?Carbon
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return null;
        }

        try {
            return Carbon::parse($raw);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
