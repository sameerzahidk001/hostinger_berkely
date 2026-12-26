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
        'name', 'slug', 'pace', 'publishing_days', 'processing_fee', 'publishing_fee',
        'currency', 'description', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'publishing_days' => 'integer',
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
                    $table->decimal('processing_fee', 10, 2)->default(0);
                    $table->decimal('publishing_fee', 10, 2)->default(0);
                    $table->string('currency', 8)->default('GBP');
                    $table->text('description')->nullable();
                    $table->boolean('is_active')->default(true);
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->timestamps();
                });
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
