<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JournalPublishingPackage extends Model
{
    protected $table = 'journal_publishing_packages';

    protected $fillable = [
        'name', 'slug', 'pace', 'publishing_days', 'target_review_min', 'target_review_max', 'target_review_unit',
        'processing_fee', 'publishing_fee',
        'currency', 'description', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'publishing_days' => 'integer',
        'target_review_min' => 'integer',
        'target_review_max' => 'integer',
        'processing_fee' => 'float',
        'publishing_fee' => 'float',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('journal_publishing_packages')) {
                Schema::create('journal_publishing_packages', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 180);
                    $table->string('slug', 200)->unique();
                    $table->string('pace', 20)->default('slow');
                    $table->unsignedInteger('publishing_days')->default(56);
                    $table->unsignedInteger('target_review_min')->nullable();
                    $table->unsignedInteger('target_review_max')->nullable();
                    $table->string('target_review_unit', 20)->default('days');
                    $table->decimal('processing_fee', 10, 2)->default(0);
                    $table->decimal('publishing_fee', 10, 2)->default(0);
                    $table->string('currency', 8)->default('GBP');
                    $table->text('description')->nullable();
                    $table->boolean('is_active')->default(true);
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->timestamps();
                });
            }

            if (Schema::hasTable('journal_publishing_packages')) {
                if (! Schema::hasColumn('journal_publishing_packages', 'target_review_min')) {
                    Schema::table('journal_publishing_packages', function (Blueprint $table) {
                        $table->unsignedInteger('target_review_min')->nullable();
                    });
                }
                if (! Schema::hasColumn('journal_publishing_packages', 'target_review_max')) {
                    Schema::table('journal_publishing_packages', function (Blueprint $table) {
                        $table->unsignedInteger('target_review_max')->nullable();
                    });
                }
                if (! Schema::hasColumn('journal_publishing_packages', 'target_review_unit')) {
                    Schema::table('journal_publishing_packages', function (Blueprint $table) {
                        $table->string('target_review_unit', 20)->nullable();
                    });
                }
            }

            return Schema::hasTable('journal_publishing_packages');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_publishing_packages');
        }
    }

    public static function makeSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'publishing-package';
        $slug = $base;
        $i = 2;
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    public function paceLabel(): string
    {
        return strtolower((string) $this->pace) === 'fast' ? 'Fast publishing' : 'Slow publishing';
    }

    public function targetReviewMin(): int
    {
        $min = (int) ($this->target_review_min ?: 0);
        if ($min > 0) {
            return $min;
        }

        return (int) ($this->publishing_days ?: 0);
    }

    public function targetReviewMax(): int
    {
        $max = (int) ($this->target_review_max ?: 0);
        if ($max > 0) {
            return $max;
        }

        return (int) ($this->publishing_days ?: $this->targetReviewMin());
    }

    public static function reviewUnits(): array
    {
        return [
            'days' => 'Days',
            'weeks' => 'Weeks',
            'months' => 'Months',
            'years' => 'Years',
        ];
    }

    public function targetReviewUnit(): string
    {
        $unit = strtolower(trim((string) ($this->target_review_unit ?: 'days')));

        return array_key_exists($unit, self::reviewUnits()) ? $unit : 'days';
    }

    public function targetReviewUnitLabel(?int $value = null): string
    {
        $unit = $this->targetReviewUnit();
        if ($value === 1) {
            return rtrim($unit, 's');
        }

        return $unit;
    }

    public function targetReviewLabel(): string
    {
        $min = $this->targetReviewMin();
        $max = $this->targetReviewMax();
        if ($min <= 0 && $max <= 0) {
            return '—';
        }
        if ($min > 0 && $max > 0 && $min !== $max) {
            return $min . '-' . $max . ' ' . $this->targetReviewUnitLabel();
        }

        $value = max($min, $max);

        return $value . ' ' . $this->targetReviewUnitLabel($value);
    }

    public function totalAmount(): float
    {
        return round((float) $this->processing_fee + (float) $this->publishing_fee, 2);
    }

    public function currencyCode(): string
    {
        return strtoupper(trim((string) ($this->currency ?: 'GBP'))) ?: 'GBP';
    }

    public function feeLabel(): string
    {
        $total = $this->totalAmount();
        if ($total <= 0) {
            return 'Free';
        }

        return $this->currencyCode() . ' ' . number_format($total, 2);
    }
}
