<?php

namespace App\Services;

use App\Models\Event;
use App\Models\JournalSubscriptionType;
use App\Models\JournalUserSubscription;
use App\Models\User;

class JournalSubscriptionService
{
    public static function feeLabel(JournalSubscriptionType $type): string
    {
        $amount = (float) ($type->price ?? 0);
        $currency = strtoupper(trim((string) ($type->currency ?: 'GBP'))) ?: 'GBP';
        if ($amount <= 0) {
            return 'Free';
        }

        return $currency . ' ' . number_format($amount, 2);
    }

    /**
     * @return array<string, array{amount: float, label: string, available: bool}>
     */
    public static function checkoutQuotes(JournalSubscriptionType $type): array
    {
        return EventMembershipService::quotesForAmount(
            (float) ($type->price ?? 0),
            strtoupper((string) ($type->currency ?: 'GBP')) ?: 'GBP'
        );
    }

    public static function activeForUser(?User $user, int $typeId): ?JournalUserSubscription
    {
        if (! $user || $typeId <= 0) {
            return null;
        }

        JournalUserSubscription::ensureTable();

        $rows = JournalUserSubscription::query()
            ->where('user_id', $user->id)
            ->where('subscription_type_id', $typeId)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->get();

        return $rows->first(fn ($row) => $row->isActive());
    }

    public static function activate(User $user, JournalSubscriptionType $type, array $payment = []): JournalUserSubscription
    {
        JournalUserSubscription::ensureTable();

        $existing = static::activeForUser($user, (int) $type->id);
        $days = (int) ($type->duration_days ?: 365);
        $starts = now();
        $ends = now()->addDays($days > 0 ? $days : 365);

        $payload = [
            'status' => 'active',
            'starts_at' => $starts,
            'ends_at' => $ends,
            'notes' => (string) ($payment['notes'] ?? 'Paid journal subscription.'),
        ];
        if (array_key_exists('amount', $payment) && \Illuminate\Support\Facades\Schema::hasColumn('journal_user_subscriptions', 'amount')) {
            $payload['amount'] = $payment['amount'];
        }
        if (! empty($payment['currency']) && \Illuminate\Support\Facades\Schema::hasColumn('journal_user_subscriptions', 'currency')) {
            $payload['currency'] = strtoupper((string) $payment['currency']);
        }
        if (! empty($payment['reference']) && \Illuminate\Support\Facades\Schema::hasColumn('journal_user_subscriptions', 'payment_reference')) {
            $payload['payment_reference'] = (string) $payment['reference'];
        }

        if ($existing) {
            $existing->fill($payload);
            $existing->save();

            return $existing;
        }

        $pending = JournalUserSubscription::query()
            ->where('user_id', $user->id)
            ->where('subscription_type_id', $type->id)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->first();

        if ($pending) {
            $pending->fill($payload);
            $pending->save();

            return $pending;
        }

        return JournalUserSubscription::query()->create(array_merge($payload, [
            'user_id' => $user->id,
            'subscription_type_id' => $type->id,
        ]));
    }

    public static function currencies(): array
    {
        return Event::CURRENCIES;
    }
}
