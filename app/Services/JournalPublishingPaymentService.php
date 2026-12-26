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

    public static function checkoutQuotes(JournalPublishingPackage $package, ?JournalManuscript $row = null): array
    {
        $amount = $row && method_exists($row, 'duePaymentAmount')
            ? (float) $row->duePaymentAmount()
            : $package->totalAmount();
        $currency = $row && method_exists($row, 'feeCurrency')
            ? $row->feeCurrency()
            : $package->currencyCode();

        return EventMembershipService::quotesForAmount($amount, $currency);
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
        if (Schema::hasColumn('journal_manuscripts', 'target_review_unit')) {
            $row->target_review_unit = method_exists($package, 'targetReviewUnit') ? $package->targetReviewUnit() : 'days';
        }
        if (Schema::hasColumn('journal_manuscripts', 'processing_fee')) {
            $row->processing_fee = (float) $package->processing_fee;
        }
        if (Schema::hasColumn('journal_manuscripts', 'publishing_fee')) {
            $row->publishing_fee = (float) $package->publishing_fee;
        }
        if (Schema::hasColumn('journal_manuscripts', 'payment_currency') && ! $row->isSubmissionFeePaid()) {
            $row->payment_currency = $package->currencyCode();
        }
        if (Schema::hasColumn('journal_manuscripts', 'submission_payment_status') && ! $row->isSubmissionFeePaid()) {
            $row->submission_payment_status = ((float) $package->processing_fee) > 0 ? 'pending' : 'paid';
            if (((float) $package->processing_fee) <= 0 && Schema::hasColumn('journal_manuscripts', 'submission_paid_at')) {
                $row->submission_paid_at = $row->submission_paid_at ?: now();
            }
        }
        if (Schema::hasColumn('journal_manuscripts', 'processing_payment_status')
            && in_array((string) $row->status, ['accepted', 'published'], true)
            && ! $row->isProcessingFeePaid()) {
            $row->processing_payment_status = ((float) $package->publishing_fee) > 0 ? 'pending' : 'paid';
            if (((float) $package->publishing_fee) <= 0 && Schema::hasColumn('journal_manuscripts', 'processing_paid_at')) {
                $row->processing_paid_at = $row->processing_paid_at ?: now();
            }
        }
        $row->save();
        $row->refresh();
        self::syncOverallPayment($row);
    }

    public static function markProcessingDue(JournalManuscript $row): void
    {
        if ((int) ($row->publishing_package_id ?? 0) <= 0) {
            return;
        }
        if ($row->isProcessingFeePaid()) {
            self::syncOverallPayment($row);

            return;
        }
        if (Schema::hasColumn('journal_manuscripts', 'processing_payment_status')) {
            $row->processing_payment_status = $row->processingFeeAmount() > 0 ? 'pending' : 'paid';
        }
        if ($row->processingFeeAmount() <= 0 && Schema::hasColumn('journal_manuscripts', 'processing_paid_at')) {
            $row->processing_paid_at = $row->processing_paid_at ?: now();
        }
        $row->save();
        $row->refresh();
        self::syncOverallPayment($row);
    }

    public static function markPaid(JournalManuscript $row, array $payment = []): void
    {
        $stage = method_exists($row, 'duePaymentStage') ? $row->duePaymentStage() : null;
        if ($stage === null && $row->isPaid()) {
            return;
        }
        if ($stage === null) {
            $stage = ! $row->isSubmissionFeePaid() ? 'submission' : 'processing';
        }

        $amount = array_key_exists('amount', $payment) ? $payment['amount'] : $row->duePaymentAmount();
        $currency = ! empty($payment['currency']) ? strtoupper((string) $payment['currency']) : $row->feeCurrency();
        $reference = ! empty($payment['reference']) ? (string) $payment['reference'] : null;

        if ($stage === 'processing') {
            if (Schema::hasColumn('journal_manuscripts', 'processing_payment_status')) {
                $row->processing_payment_status = 'paid';
            }
            if (Schema::hasColumn('journal_manuscripts', 'processing_payment_amount')) {
                $row->processing_payment_amount = $amount;
            }
            if (Schema::hasColumn('journal_manuscripts', 'processing_payment_currency')) {
                $row->processing_payment_currency = $currency;
            }
            if ($reference && Schema::hasColumn('journal_manuscripts', 'processing_payment_reference')) {
                $row->processing_payment_reference = $reference;
            }
            if (Schema::hasColumn('journal_manuscripts', 'processing_paid_at')) {
                $row->processing_paid_at = $row->processing_paid_at ?: now();
            }
        } else {
            if (Schema::hasColumn('journal_manuscripts', 'submission_payment_status')) {
                $row->submission_payment_status = 'paid';
            }
            if (Schema::hasColumn('journal_manuscripts', 'submission_payment_amount')) {
                $row->submission_payment_amount = $amount;
            }
            if (Schema::hasColumn('journal_manuscripts', 'submission_payment_currency')) {
                $row->submission_payment_currency = $currency;
            }
            if ($reference && Schema::hasColumn('journal_manuscripts', 'submission_payment_reference')) {
                $row->submission_payment_reference = $reference;
            }
            if (Schema::hasColumn('journal_manuscripts', 'submission_paid_at')) {
                $row->submission_paid_at = $row->submission_paid_at ?: now();
            }
        }

        if (Schema::hasColumn('journal_manuscripts', 'payment_amount')) {
            $row->payment_amount = $amount;
        }
        if (Schema::hasColumn('journal_manuscripts', 'payment_currency')) {
            $row->payment_currency = $currency;
        }
        if ($reference && Schema::hasColumn('journal_manuscripts', 'payment_reference')) {
            $row->payment_reference = $reference;
        }
        $row->save();
        $row->refresh();
        self::syncOverallPayment($row);
    }

    public static function syncOverallPayment(JournalManuscript $row): void
    {
        if (! Schema::hasColumn('journal_manuscripts', 'payment_status')) {
            return;
        }

        if ($row->isPaid()) {
            $row->payment_status = 'paid';
            if (Schema::hasColumn('journal_manuscripts', 'paid_at')) {
                $row->paid_at = $row->paid_at ?: now();
            }
        } elseif ($row->duePaymentStage() !== null || $row->isSubmissionFeePaid()) {
            $row->payment_status = 'pending';
        }
        $row->save();
    }
}
