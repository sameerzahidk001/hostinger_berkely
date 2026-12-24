<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EventPackage extends Model
{
    protected $table = 'event_packages';

    public const KINDS = [
        'sponsor' => 'Sponsorship',
        'exhibitor' => 'Exhibitor',
    ];

    protected $fillable = [
        'event_id', 'kind', 'name', 'slug', 'description', 'features',
        'currency', 'amount', 'sort_order', 'is_active', 'is_template',
        'copied_from_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'is_template' => 'boolean',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (Schema::hasTable('event_packages')) {
                return true;
            }
            Schema::create('event_packages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('event_id')->nullable()->index(); // null = global template
                $table->string('kind', 40)->index(); // sponsor|exhibitor
                $table->string('name', 180);
                $table->string('slug', 200)->nullable();
                $table->text('description')->nullable();
                $table->longText('features')->nullable();
                $table->string('currency', 8)->default('AED');
                $table->decimal('amount', 12, 2)->default(0);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_template')->default(false);
                $table->unsignedBigInteger('copied_from_id')->nullable();
                $table->timestamps();
            });

            return Schema::hasTable('event_packages');
        } catch (\Throwable $e) {
            return Schema::hasTable('event_packages');
        }
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function libraryTemplate(): ?self
    {
        if (! Schema::hasColumn('event_packages', 'copied_from_id') || ! Schema::hasColumn('event_packages', 'is_template')) {
            return null;
        }
        $id = (int) ($this->copied_from_id ?? 0);
        if ($id < 1) {
            return null;
        }

        return self::query()->where('is_template', true)->find($id);
    }

    public function applyLibraryValues(): self
    {
        $template = $this->libraryTemplate();
        if (! $template) {
            return $this;
        }
        foreach (['kind', 'name', 'slug', 'description', 'features', 'currency', 'amount', 'sort_order'] as $field) {
            $this->{$field} = $template->{$field};
        }

        return $this;
    }

    public function isAvailableOnEvent(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $template = $this->libraryTemplate();
        if ($template && ! $template->is_active) {
            return false;
        }

        return true;
    }

    public function isFree(): bool
    {
        return (float) $this->amount <= 0;
    }

    public function feeLabel(): string
    {
        if ($this->isFree()) {
            return 'Free';
        }

        return strtoupper((string) $this->currency) . ' ' . number_format((float) $this->amount, 2);
    }

    public function copyToEvent(int $eventId): self
    {
        $existing = self::query()
            ->where('event_id', $eventId)
            ->where('copied_from_id', $this->id)
            ->orderBy('id')
            ->get();
        if ($existing->isNotEmpty()) {
            $keep = $existing->first();
            if (! $keep->is_active) {
                $keep->is_active = true;
                $keep->save();
            }
            foreach ($existing->slice(1) as $duplicate) {
                if ($duplicate->is_active) {
                    $duplicate->is_active = false;
                    $duplicate->save();
                }
            }

            return $keep;
        }

        $copy = $this->replicate(['event_id', 'is_template', 'copied_from_id']);
        $copy->event_id = $eventId;
        $copy->is_template = false;
        $copy->copied_from_id = $this->id;
        $copy->is_active = true;
        $copy->save();

        return $copy;
    }
}
