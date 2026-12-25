<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class JournalUserSubscription extends Model
{
    protected $table = 'journal_user_subscriptions';

    protected $fillable = [
        'user_id', 'subscription_type_id', 'status', 'starts_at', 'ends_at', 'notes',
        'amount', 'currency', 'payment_reference',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'amount' => 'float',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('journal_user_subscriptions')) {
                Schema::create('journal_user_subscriptions', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('user_id')->index();
                    $table->unsignedBigInteger('subscription_type_id')->nullable()->index();
                    $table->string('status', 40)->default('pending');
                    $table->timestamp('starts_at')->nullable();
                    $table->timestamp('ends_at')->nullable();
                    $table->text('notes')->nullable();
                    $table->decimal('amount', 10, 2)->nullable();
                    $table->string('currency', 8)->nullable();
                    $table->string('payment_reference', 120)->nullable();
                    $table->timestamps();
                });
            }

            static::ensureColumns();

            return Schema::hasTable('journal_user_subscriptions');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_user_subscriptions');
        }
    }

    public static function ensureColumns(): void
    {
        if (! Schema::hasTable('journal_user_subscriptions')) {
            return;
        }

        try {
            $addAmount = ! Schema::hasColumn('journal_user_subscriptions', 'amount');
            $addCurrency = ! Schema::hasColumn('journal_user_subscriptions', 'currency');
            $addReference = ! Schema::hasColumn('journal_user_subscriptions', 'payment_reference');
            if (! $addAmount && ! $addCurrency && ! $addReference) {
                return;
            }
            Schema::table('journal_user_subscriptions', function (Blueprint $table) use ($addAmount, $addCurrency, $addReference) {
                if ($addAmount) {
                    $table->decimal('amount', 10, 2)->nullable();
                }
                if ($addCurrency) {
                    $table->string('currency', 8)->nullable();
                }
                if ($addReference) {
                    $table->string('payment_reference', 120)->nullable();
                }
            });
        } catch (\Throwable $e) {
            // Keep runtime reads safe if a column cannot be added yet.
        }
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function type()
    {
        return $this->belongsTo(JournalSubscriptionType::class, 'subscription_type_id');
    }

    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        return true;
    }
}
