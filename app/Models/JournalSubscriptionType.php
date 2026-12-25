<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JournalSubscriptionType extends Model
{
    protected $table = 'journal_subscription_types';

    protected $fillable = [
        'name', 'slug', 'features', 'price', 'currency', 'duration_days', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'price' => 'float',
        'duration_days' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('journal_subscription_types')) {
                Schema::create('journal_subscription_types', function (Blueprint $table) {
                    $table->id();
                    $table->string('name', 180);
                    $table->string('slug', 200)->unique();
                    $table->text('features')->nullable();
                    $table->decimal('price', 10, 2)->nullable();
                    $table->string('currency', 8)->nullable();
                    $table->unsignedInteger('duration_days')->default(365);
                    $table->boolean('is_active')->default(true);
                    $table->unsignedInteger('sort_order')->default(0);
                    $table->timestamps();
                });
            }

            if (Schema::hasTable('journal_subscription_types') && static::query()->count() === 0) {
                static::query()->create([
                    'name' => 'Annual research subscription',
                    'slug' => 'annual-research-subscription',
                    'features' => '<p>Annual access to subscribed journal research.</p>',
                    'price' => 250,
                    'currency' => 'GBP',
                    'duration_days' => 365,
                    'is_active' => true,
                    'sort_order' => 1,
                ]);
            }

            return Schema::hasTable('journal_subscription_types');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_subscription_types');
        }
    }

    public static function makeSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'subscription';
        $slug = $base;
        $i = 2;
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
