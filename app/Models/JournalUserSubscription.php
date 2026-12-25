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
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('journal_user_subscriptions')) {
                return true;
            }
            Schema::create('journal_user_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('subscription_type_id')->nullable()->index();
                $table->string('status', 40)->default('pending');
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });

            return Schema::hasTable('journal_user_subscriptions');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_user_subscriptions');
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
