<?php

namespace App\Services;

use App\Models\Event;
use App\Models\JournalManuscript;
use App\Models\JournalPublishingPackage;
use Illuminate\Support\Facades\Schema;

class JournalPublishingPaymentService
{
    public static function currencies(): array
    {
        return Event::CURRENCIES;
    }

    public static function activePackages()
    {
        if (! class_exists(JournalPublishingPackage::class) || ! JournalPublishingPackage::ensureTable()) {
            return collect();
        }

        return JournalPublishingPackage::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public static function checkoutQuotes(JournalPublishingPackage $package): array
    {
        return EventMembershipService::quotesForAmount(
            $package->totalAmount(),
            $package->currencyCode()
        );
    }

    public static function applyPackage(JournalManuscript $row, JournalPublishingPackage $package): void
    {
        if (! Schema::hasColumn('journal_manuscripts', 'publishing_package_id')) {
            return;
        }

        $row->publishing_package_id = $package->id;
        if (Schema::hasColumn('journal_manuscripts', 'publishing_package_name')) {
            $row->publishing_package_name = $package->name;
        }
        if (Schema::hasColumn('journal_manuscripts', 'publishing_pace')) {
            $row->publishing_pace = $package->pace;
        }
        if (Schema::hasColumn('journal_manuscripts', 'publishing_days')) {
            $row->publishing_days = (int) $package->targetReviewMax();
        }
        if (Schema::hasColumn('journal_manuscripts', 'target_review_min')) {
            $row->target_review_min = (int) $package->targetReviewMin();
        }
        if (Schema::hasColumn('journal_manuscripts', 'target_review_max')) {
            $row->target_review_max = (int) $package->targetReviewMax();
        }
        if (Schema::hasColumn('journal_manuscripts', 'processing_fee')) {
            $row->processing_fee = (float) $package->processing_fee;
        }
        if (Schema::hasColumn('journal_manuscripts', 'publishing_fee')) {
            $row->publishing_fee = (float) $package->publishing_fee;
        }
        if (Schema::hasColumn('journal_manuscripts', 'payment_currency') && ! $row->isPaid()) {
            $row->payment_currency = $package->currencyCode();
        }
        if (Schema::hasColumn('journal_manuscripts', 'payment_amount') && ! $row->isPaid()) {
            $row->payment_amount = $package->totalAmount();
        }
        if (Schema::hasColumn('journal_manuscripts', 'payment_status') && ! $row->isPaid()) {
            $row->payment_status = $package->totalAmount() > 0 ? 'pending' : 'paid';
            if ($package->totalAmount() <= 0 && Schema::hasColumn('journal_manuscripts', 'paid_at')) {
                $row->paid_at = $row->paid_at ?: now();
            }
        }
        $row->save();
    }

    public static function markPaid(JournalManuscript $row, array $payment = []): void
    {
        if (! Schema::hasColumn('journal_manuscripts', 'payment_status')) {
            return;
        }

        $row->payment_status = 'paid';
        if (array_key_exists('amount', $payment) && Schema::hasColumn('journal_manuscripts', 'payment_amount')) {
            $row->payment_amount = $payment['amount'];
        }
        if (! empty($payment['currency']) && Schema::hasColumn('journal_manuscripts', 'payment_currency')) {
            $row->payment_currency = strtoupper((string) $payment['currency']);
        }
        if (! empty($payment['reference']) && Schema::hasColumn('journal_manuscripts', 'payment_reference')) {
            $row->payment_reference = (string) $payment['reference'];
        }
        if (Schema::hasColumn('journal_manuscripts', 'paid_at')) {
            $row->paid_at = $row->paid_at ?: now();
        }
        $row->save();
    }
}
