<?php

namespace App\Models;

use App\Traits\TracksAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class InvoiceTermsTemplate extends Model
{
    use TracksAudit;

    protected $table = 'invoice_terms_templates';

    protected $fillable = [
        'name',
        'section',
        'body',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function ensureTable(): void
    {
        try {
            if (! Schema::hasTable('invoice_terms_templates')) {
                Schema::create('invoice_terms_templates', function (Blueprint $table) {
                    $table->id();
                    $table->string('name');
                    $table->string('section', 32)->nullable()->index();
                    $table->longText('body')->nullable();
                    $table->boolean('is_active')->default(true);
                    $table->unsignedBigInteger('created_by')->nullable()->index();
                    $table->unsignedBigInteger('updated_by')->nullable()->index();
                    $table->timestamps();
                });
            }

            if (Schema::hasTable('invoice_terms_templates') && ! Schema::hasColumn('invoice_terms_templates', 'created_by')) {
                Schema::table('invoice_terms_templates', function (Blueprint $table) {
                    $table->unsignedBigInteger('created_by')->nullable()->index();
                });
            }
            if (Schema::hasTable('invoice_terms_templates') && ! Schema::hasColumn('invoice_terms_templates', 'updated_by')) {
                Schema::table('invoice_terms_templates', function (Blueprint $table) {
                    $table->unsignedBigInteger('updated_by')->nullable()->index();
                });
            }
            if (Schema::hasTable('invoice_terms_templates') && ! Schema::hasColumn('invoice_terms_templates', 'section')) {
                Schema::table('invoice_terms_templates', function (Blueprint $table) {
                    $table->string('section', 32)->nullable()->index();
                });
            }

            if (Schema::hasTable('course_fees') && ! Schema::hasColumn('course_fees', 'invoice_terms_template_id')) {
                Schema::table('course_fees', function (Blueprint $table) {
                    $table->unsignedBigInteger('invoice_terms_template_id')->nullable()->index();
                });
            }

            if (Schema::hasTable('page_fee_packages') && ! Schema::hasColumn('page_fee_packages', 'invoice_terms_template_id')) {
                Schema::table('page_fee_packages', function (Blueprint $table) {
                    $table->unsignedBigInteger('invoice_terms_template_id')->nullable()->index();
                });
            }

            // One-time: link PAYTC1 (first template) to packages + refresh invoice T&C.
            // No admin "Apply to all" button — done automatically when PAYTC1 exists.
            self::ensureDefaultLinkedOnce();
        } catch (\Throwable $e) {
            Log::warning('invoice_terms_templates ensure failed: ' . $e->getMessage());
        }
    }

    /**
     * PAYTC1 (first template): attach to fee packages that have no template yet,
     * and when any package is linked, refresh existing invoice T&C bodies.
     * Driven by DB state (not a cache flag) so Hostinger pull fixes Create Invoice.
     */
    public static function ensureDefaultLinkedOnce(): void
    {
        try {
            if (! Schema::hasTable('invoice_terms_templates')) {
                return;
            }

            $template = static::query()->orderBy('id')->first();
            if (! $template || $template->sectionKey() === 'consulting') {
                return;
            }

            $linkedPackages = self::assignDefaultToUnlinkedPackages($template);
            if ($linkedPackages > 0
                && Schema::hasTable('payments')
                && Schema::hasColumn('payments', 'terms_conditions')
            ) {
                Payment::query()->update(['terms_conditions' => $template->body]);
            }
        } catch (\Throwable $e) {
            Log::warning('invoice_tnc default link failed: ' . $e->getMessage());
        }
    }

    /** Assign this template to every fee package and copy body onto existing invoices. */
    public function assignToAllPackagesAndRefreshInvoices(): array
    {
        $packages = 0;
        $invoices = 0;

        if (Schema::hasTable('course_fees') && Schema::hasColumn('course_fees', 'invoice_terms_template_id')) {
            $payload = ['invoice_terms_template_id' => $this->id];
            if (Schema::hasColumn('course_fees', 'terms_conditions')) {
                $payload['terms_conditions'] = $this->body;
            }
            $packages += CourseFee::query()->update($payload);
        }

        if (Schema::hasTable('page_fee_packages') && Schema::hasColumn('page_fee_packages', 'invoice_terms_template_id')) {
            $payload = ['invoice_terms_template_id' => $this->id];
            if (Schema::hasColumn('page_fee_packages', 'terms_conditions')) {
                $payload['terms_conditions'] = $this->body;
            }
            $packages += PageFeePackage::query()->update($payload);
        }

        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'terms_conditions')) {
            $invoices = Payment::query()->update(['terms_conditions' => $this->body]);
        }

        return ['packages' => (int) $packages, 'invoices' => (int) $invoices];
    }

    /**
     * Packages with no template yet get PAYTC1. Returns how many package rows were updated.
     */
    public static function assignDefaultToUnlinkedPackages(self $template): int
    {
        $updated = 0;

        if (Schema::hasTable('course_fees') && Schema::hasColumn('course_fees', 'invoice_terms_template_id')) {
            $payload = ['invoice_terms_template_id' => $template->id];
            if (Schema::hasColumn('course_fees', 'terms_conditions')) {
                $payload['terms_conditions'] = $template->body;
            }
            $updated += (int) CourseFee::query()->whereNull('invoice_terms_template_id')->update($payload);
        }

        if (Schema::hasTable('page_fee_packages') && Schema::hasColumn('page_fee_packages', 'invoice_terms_template_id')) {
            $payload = ['invoice_terms_template_id' => $template->id];
            if (Schema::hasColumn('page_fee_packages', 'terms_conditions')) {
                $payload['terms_conditions'] = $template->body;
            }
            $unlinked = PageFeePackage::query()
                ->with(['category.service.page'])
                ->whereNull('invoice_terms_template_id')
                ->get();
            foreach ($unlinked as $package) {
                $page = $package->category?->service?->page;
                if ($page && function_exists('cms_page_section') && cms_page_section($page) === 'consulting') {
                    continue;
                }
                $package->forceFill($payload)->save();
                $updated++;
            }
        }

        return $updated;
    }

    /** Public display code, e.g. PAYTC1 */
    public function displayCode(): string
    {
        return 'PAYTC' . (int) $this->id;
    }

    public function optionLabel(): string
    {
        return $this->displayCode() . ' — ' . $this->name;
    }

    public static function optionsForSelect(bool $activeOnly = true, ?string $section = null)
    {
        self::ensureTable();

        $query = static::query()->orderBy('id');
        if ($activeOnly) {
            $query->where('is_active', true);
        }
        $section = strtolower(trim((string) $section));
        if ($section !== '' && Schema::hasColumn('invoice_terms_templates', 'section')) {
            if ($section === 'school') {
                $query->where(function ($inner) {
                    $inner->whereNull('section')->orWhere('section', '')->orWhere('section', 'school');
                });
            } else {
                $query->where('section', $section);
            }
        }

        $columns = ['id', 'name', 'body', 'is_active'];
        if (Schema::hasColumn('invoice_terms_templates', 'section')) {
            $columns[] = 'section';
        }

        return $query->get($columns);
    }

    public function sectionKey(): string
    {
        $section = strtolower(trim((string) ($this->section ?? '')));

        return in_array($section, ['journal', 'events', 'consulting'], true) ? $section : 'school';
    }

    public function courseFees()
    {
        return $this->hasMany(CourseFee::class, 'invoice_terms_template_id');
    }

    public function pageFeePackages()
    {
        return $this->hasMany(PageFeePackage::class, 'invoice_terms_template_id');
    }
}
