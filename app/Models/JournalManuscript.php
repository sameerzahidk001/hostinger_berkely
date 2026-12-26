<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JournalManuscript extends Model
{
    protected $table = 'journal_manuscripts';

    protected $fillable = [
        'title', 'slug', 'abstract', 'keywords', 'status',
        'author_user_id', 'editor_user_id', 'subject_id', 'discipline_id', 'sub_subject_id',
        'manuscript_type', 'research_methodology', 'research_methodologies', 'sub_subject_ids', 'language', 'access_mode', 'issue_id',
        'corresponding_author_name', 'corresponding_author_email', 'orcid',
        'doi', 'html_body', 'pdf_path', 'references_text',
        'ai_disclosure', 'conflict_of_interest', 'ethics_confirmed',
        'submitted_at', 'decision_at', 'published_at', 'view_count',
        'decision_notes',
        'publishing_package_id', 'publishing_package_name', 'publishing_pace', 'publishing_days',
        'target_review_min', 'target_review_max', 'target_review_unit',
        'processing_fee', 'publishing_fee', 'payment_status', 'payment_amount', 'payment_currency',
        'payment_reference', 'paid_at',
        'submission_payment_status', 'submission_payment_amount', 'submission_payment_currency',
        'submission_payment_reference', 'submission_paid_at',
        'processing_payment_status', 'processing_payment_amount', 'processing_payment_currency',
        'processing_payment_reference', 'processing_paid_at',
    ];

    protected $casts = [
        'ethics_confirmed' => 'boolean',
        'submitted_at' => 'datetime',
        'decision_at' => 'datetime',
        'published_at' => 'datetime',
        'view_count' => 'integer',
        'sub_subject_ids' => 'array',
        'publishing_package_id' => 'integer',
        'publishing_days' => 'integer',
        'target_review_min' => 'integer',
        'target_review_max' => 'integer',
        'processing_fee' => 'float',
        'publishing_fee' => 'float',
        'payment_amount' => 'float',
        'paid_at' => 'datetime',
        'submission_payment_amount' => 'float',
        'submission_paid_at' => 'datetime',
        'processing_payment_amount' => 'float',
        'processing_paid_at' => 'datetime',
    ];

    public static function ensureTable(): bool
    {
        try {
            if (! Schema::hasTable('journal_manuscripts')) {
            Schema::create('journal_manuscripts', function (Blueprint $table) {
                $table->id();
                $table->string('title', 500);
                $table->string('slug', 220)->unique();
                $table->text('abstract')->nullable();
                $table->string('keywords', 500)->nullable();
                $table->string('status', 40)->default('draft');
                // draft|submitted|under_review|revision|accepted|rejected|published|withdrawn
                $table->unsignedBigInteger('author_user_id')->nullable()->index();
                $table->unsignedBigInteger('editor_user_id')->nullable()->index();
                $table->unsignedBigInteger('subject_id')->nullable()->index();
                $table->unsignedBigInteger('discipline_id')->nullable()->index();
                $table->string('access_mode', 20)->default('open');
                $table->unsignedBigInteger('issue_id')->nullable()->index();
                $table->string('corresponding_author_name', 180)->nullable();
                $table->string('corresponding_author_email', 180)->nullable();
                $table->string('orcid', 40)->nullable();
                $table->string('doi', 120)->nullable();
                $table->longText('html_body')->nullable();
                $table->string('pdf_path', 255)->nullable();
                $table->longText('references_text')->nullable();
                $table->text('ai_disclosure')->nullable();
                $table->text('conflict_of_interest')->nullable();
                $table->boolean('ethics_confirmed')->default(false);
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('decision_at')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->unsignedInteger('view_count')->default(0);
                $table->text('decision_notes')->nullable();
                $table->timestamps();
            });
            }

            self::ensureColumns();

            return Schema::hasTable('journal_manuscripts');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_manuscripts');
        }
    }

    public static function ensureColumns(): void
    {
        try {
            if (! Schema::hasTable('journal_manuscripts')) {
                return;
            }
            if (! Schema::hasColumn('journal_manuscripts', 'discipline_id')) {
                Schema::table('journal_manuscripts', function (Blueprint $table) {
                    $table->unsignedBigInteger('discipline_id')->nullable()->index()->after('subject_id');
                });
            }
            if (! Schema::hasColumn('journal_manuscripts', 'access_mode')) {
                Schema::table('journal_manuscripts', function (Blueprint $table) {
                    $table->string('access_mode', 20)->default('open')->after('discipline_id');
                });
            }
            if (! Schema::hasColumn('journal_manuscripts', 'sub_subject_id')) {
                Schema::table('journal_manuscripts', function (Blueprint $table) {
                    $table->unsignedBigInteger('sub_subject_id')->nullable()->index();
                });
            }
            if (! Schema::hasColumn('journal_manuscripts', 'manuscript_type')) {
                Schema::table('journal_manuscripts', function (Blueprint $table) {
                    $table->string('manuscript_type', 120)->nullable();
                });
            }
            if (! Schema::hasColumn('journal_manuscripts', 'research_methodology')) {
                Schema::table('journal_manuscripts', function (Blueprint $table) {
                    $table->string('research_methodology', 120)->nullable();
                });
            }
            if (! Schema::hasColumn('journal_manuscripts', 'language')) {
                Schema::table('journal_manuscripts', function (Blueprint $table) {
                    $table->string('language', 80)->nullable();
                });
            }
            if (! Schema::hasColumn('journal_manuscripts', 'sub_subject_ids')) {
                Schema::table('journal_manuscripts', function (Blueprint $table) {
                    $table->text('sub_subject_ids')->nullable();
                });
            }
            if (! Schema::hasColumn('journal_manuscripts', 'research_methodologies')) {
                Schema::table('journal_manuscripts', function (Blueprint $table) {
                    $table->text('research_methodologies')->nullable();
                });
            }
            $paymentColumns = [
                'publishing_package_id' => fn (Blueprint $table) => $table->unsignedBigInteger('publishing_package_id')->nullable()->index(),
                'publishing_package_name' => fn (Blueprint $table) => $table->string('publishing_package_name', 180)->nullable(),
                'publishing_pace' => fn (Blueprint $table) => $table->string('publishing_pace', 20)->nullable(),
                'publishing_days' => fn (Blueprint $table) => $table->unsignedInteger('publishing_days')->nullable(),
                'target_review_min' => fn (Blueprint $table) => $table->unsignedInteger('target_review_min')->nullable(),
                'target_review_max' => fn (Blueprint $table) => $table->unsignedInteger('target_review_max')->nullable(),
                'target_review_unit' => fn (Blueprint $table) => $table->string('target_review_unit', 20)->nullable(),
                'processing_fee' => fn (Blueprint $table) => $table->decimal('processing_fee', 10, 2)->nullable(),
                'publishing_fee' => fn (Blueprint $table) => $table->decimal('publishing_fee', 10, 2)->nullable(),
                'payment_status' => fn (Blueprint $table) => $table->string('payment_status', 20)->nullable(),
                'payment_amount' => fn (Blueprint $table) => $table->decimal('payment_amount', 10, 2)->nullable(),
                'payment_currency' => fn (Blueprint $table) => $table->string('payment_currency', 8)->nullable(),
                'payment_reference' => fn (Blueprint $table) => $table->string('payment_reference', 120)->nullable(),
                'paid_at' => fn (Blueprint $table) => $table->timestamp('paid_at')->nullable(),
                'submission_payment_status' => fn (Blueprint $table) => $table->string('submission_payment_status', 20)->nullable(),
                'submission_payment_amount' => fn (Blueprint $table) => $table->decimal('submission_payment_amount', 10, 2)->nullable(),
                'submission_payment_currency' => fn (Blueprint $table) => $table->string('submission_payment_currency', 8)->nullable(),
                'submission_payment_reference' => fn (Blueprint $table) => $table->string('submission_payment_reference', 120)->nullable(),
                'submission_paid_at' => fn (Blueprint $table) => $table->timestamp('submission_paid_at')->nullable(),
                'processing_payment_status' => fn (Blueprint $table) => $table->string('processing_payment_status', 20)->nullable(),
                'processing_payment_amount' => fn (Blueprint $table) => $table->decimal('processing_payment_amount', 10, 2)->nullable(),
                'processing_payment_currency' => fn (Blueprint $table) => $table->string('processing_payment_currency', 8)->nullable(),
                'processing_payment_reference' => fn (Blueprint $table) => $table->string('processing_payment_reference', 120)->nullable(),
                'processing_paid_at' => fn (Blueprint $table) => $table->timestamp('processing_paid_at')->nullable(),
            ];
            foreach ($paymentColumns as $column => $callback) {
                if (! Schema::hasColumn('journal_manuscripts', $column)) {
                    Schema::table('journal_manuscripts', $callback);
                }
            }
            if (Schema::hasColumn('journal_manuscripts', 'research_methodologies')) {
                try {
                    $column = \Illuminate\Support\Facades\DB::select("SHOW COLUMNS FROM journal_manuscripts LIKE 'research_methodologies'");
                    $type = strtolower((string) ($column[0]->Type ?? ''));
                    if ($type !== '' && str_contains($type, 'varchar')) {
                        \Illuminate\Support\Facades\DB::statement('ALTER TABLE journal_manuscripts MODIFY research_methodologies TEXT NULL');
                    }
                } catch (\Throwable $e) {
                }
            }
        } catch (\Throwable $e) {
        }
    }

    public static function manuscriptTypes(): array
    {
        try {
            if (class_exists(JournalManuscriptType::class) && JournalManuscriptType::ensureTable()) {
                $names = JournalManuscriptType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name')->all();
                if ($names !== []) {
                    return $names;
                }
            }
        } catch (\Throwable $e) {
        }

        return [
            'Original Research Article',
            'Review Article',
            'Case Study',
            'Short Communication',
            'Conceptual Paper',
            'Book Review',
        ];
    }

    public static function researchMethodologies(): array
    {
        try {
            if (class_exists(JournalResearchMethodology::class) && JournalResearchMethodology::ensureTable()) {
                $names = JournalResearchMethodology::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name')->all();
                if ($names !== []) {
                    return $names;
                }
            }
        } catch (\Throwable $e) {
        }

        return [
            'Quantitative Research',
            'Qualitative Research',
            'Mixed Methods',
            'Conceptual / Theoretical',
            'Case Study',
            'Systematic Review',
        ];
    }

    /**
     * @return array<int, int>
     */
    public function selectedSubSubjectIds(): array
    {
        $ids = array_values(array_filter(array_map('intval', (array) ($this->sub_subject_ids ?? []))));
        if ($ids === [] && ! empty($this->sub_subject_id)) {
            $ids = [(int) $this->sub_subject_id];
        }

        return $ids;
    }

    /**
     * @return array<int, string>
     */
    public function selectedMethodologies(): array
    {
        $raw = trim((string) ($this->research_methodologies ?: $this->research_methodology ?: ''));
        if ($raw === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    public function subSubjectLabel(): string
    {
        $ids = $this->selectedSubSubjectIds();
        if ($ids === []) {
            return trim((string) optional($this->subSubject)->name);
        }
        try {
            $names = JournalSubSubject::query()->whereIn('id', $ids)->orderBy('name')->pluck('name')->all();
            if ($names !== []) {
                return implode(', ', $names);
            }
        } catch (\Throwable $e) {
        }

        return trim((string) optional($this->subSubject)->name);
    }

    public function methodologyLabel(): string
    {
        $items = $this->selectedMethodologies();

        return $items !== [] ? implode(', ', $items) : '';
    }

    public function publicCode(): string
    {
        return 'BJM-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public static function languages(): array
    {
        return [
            'English',
            'Arabic',
            'French',
            'Spanish',
            'Urdu',
            'Hindi',
        ];
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    public function editor()
    {
        return $this->belongsTo(User::class, 'editor_user_id');
    }

    public function subject()
    {
        return $this->belongsTo(JournalSubject::class, 'subject_id');
    }

    public function subSubject()
    {
        return $this->belongsTo(JournalSubSubject::class, 'sub_subject_id');
    }

    public function discipline()
    {
        return $this->belongsTo(JournalDiscipline::class, 'discipline_id');
    }

    public function isLocked(): bool
    {
        return strtolower((string) ($this->access_mode ?? 'open')) === 'locked';
    }

    public function accessLabel(): string
    {
        return $this->isLocked() ? 'Locked Access' : 'Open Access';
    }

    public function articleTypeLabel(): string
    {
        $type = trim((string) ($this->manuscript_type ?? ''));

        return $type !== '' ? $type : 'Research article';
    }

    public function categoryLabel(): string
    {
        $discipline = trim((string) optional($this->discipline ?: optional($this->subject)->discipline)->name);
        $subject = trim((string) optional($this->subject)->name);
        $subSubject = $this->subSubjectLabel();
        $bits = array_values(array_filter([$discipline, $subject, $subSubject], fn ($v) => $v !== ''));

        return $bits !== [] ? implode(' · ', $bits) : 'Research Article';
    }

    public function publishingPackage()
    {
        return $this->belongsTo(JournalPublishingPackage::class, 'publishing_package_id');
    }

    public function legacyCombinedPaid(): bool
    {
        return strtolower((string) ($this->payment_status ?? '')) === 'paid'
            && trim((string) ($this->submission_payment_status ?? '')) === ''
            && trim((string) ($this->processing_payment_status ?? '')) === '';
    }

    public function feeCurrency(): string
    {
        $currency = strtoupper(trim((string) ($this->payment_currency ?: optional($this->publishingPackage)->currencyCode() ?: '')));

        return $currency !== '' ? $currency : 'GBP';
    }

    public function submissionFeeAmount(): float
    {
        if ($this->processing_fee !== null && $this->processing_fee !== '') {
            return round((float) $this->processing_fee, 2);
        }

        return round((float) optional($this->publishingPackage)->processing_fee, 2);
    }

    public function processingFeeAmount(): float
    {
        if ($this->publishing_fee !== null && $this->publishing_fee !== '') {
            return round((float) $this->publishing_fee, 2);
        }

        return round((float) optional($this->publishingPackage)->publishing_fee, 2);
    }

    public function isSubmissionFeePaid(): bool
    {
        if ($this->legacyCombinedPaid()) {
            return true;
        }
        if (strtolower((string) ($this->submission_payment_status ?? '')) === 'paid') {
            return true;
        }

        return (int) ($this->publishing_package_id ?? 0) > 0 && $this->submissionFeeAmount() <= 0;
    }

    public function isProcessingFeePaid(): bool
    {
        if ($this->legacyCombinedPaid()) {
            return true;
        }
        if (strtolower((string) ($this->processing_payment_status ?? '')) === 'paid') {
            return true;
        }

        return (int) ($this->publishing_package_id ?? 0) > 0
            && $this->isAcceptedForProcessingFee()
            && $this->processingFeeAmount() <= 0;
    }

    public function isAcceptedForProcessingFee(): bool
    {
        return in_array((string) $this->status, ['accepted', 'published'], true);
    }

    public function isPaid(): bool
    {
        if ($this->legacyCombinedPaid()) {
            return true;
        }

        return $this->isSubmissionFeePaid() && $this->isProcessingFeePaid()
            && (int) ($this->publishing_package_id ?? 0) > 0;
    }

    public function duePaymentStage(): ?string
    {
        if (in_array((string) $this->status, ['draft', 'rejected', 'withdrawn'], true)) {
            return null;
        }
        if ((int) ($this->publishing_package_id ?? 0) <= 0) {
            return null;
        }
        if (! $this->isSubmissionFeePaid()) {
            return 'submission';
        }
        if ($this->isAcceptedForProcessingFee() && ! $this->isProcessingFeePaid()) {
            return 'processing';
        }

        return null;
    }

    public function duePaymentAmount(): float
    {
        return $this->duePaymentStage() === 'processing'
            ? $this->processingFeeAmount()
            : ($this->duePaymentStage() === 'submission' ? $this->submissionFeeAmount() : 0.0);
    }

    public function duePaymentLabel(): string
    {
        $stage = $this->duePaymentStage();
        if ($stage === null) {
            return $this->paymentStatusLabel();
        }
        $name = $stage === 'processing' ? 'Processing fee' : 'Submission fee';

        return $name . ' · ' . $this->feeCurrency() . ' ' . number_format($this->duePaymentAmount(), 2);
    }

    public function isPaymentPending(): bool
    {
        return $this->duePaymentStage() !== null;
    }

    public function paymentStatusLabel(): string
    {
        if ((int) ($this->publishing_package_id ?? 0) <= 0 && ! $this->legacyCombinedPaid()) {
            return 'Package not selected';
        }
        if ($this->isPaid()) {
            return 'Paid';
        }
        $stage = $this->duePaymentStage();
        if ($stage === 'submission') {
            return 'Submission fee due';
        }
        if ($stage === 'processing') {
            return 'Processing fee due';
        }
        if ($this->isSubmissionFeePaid()) {
            return 'Submission fee paid';
        }

        return 'Payment pending';
    }

    public function feePayLabel(string $stage): string
    {
        if ((int) ($this->publishing_package_id ?? 0) <= 0 && ! $this->legacyCombinedPaid()) {
            return '—';
        }

        $isProcessing = $stage === 'processing';
        $paid = $isProcessing ? $this->isProcessingFeePaid() : $this->isSubmissionFeePaid();
        $amount = $isProcessing ? $this->processingFeeAmount() : $this->submissionFeeAmount();
        $currency = $isProcessing
            ? strtoupper(trim((string) ($this->processing_payment_currency ?: $this->feeCurrency())))
            : strtoupper(trim((string) ($this->submission_payment_currency ?: $this->feeCurrency())));
        $money = trim($currency . ' ' . number_format($amount, 2));

        if ($paid) {
            return 'Paid · ' . $money;
        }
        if ($isProcessing && ! $this->isAcceptedForProcessingFee()) {
            return 'After acceptance · ' . $money;
        }
        if ($isProcessing && $this->isSubmissionFeePaid() && $this->isAcceptedForProcessingFee() && ! $this->isProcessingFeePaid()) {
            return 'Pay · ' . $money;
        }
        if ($this->duePaymentStage() === ($isProcessing ? 'processing' : 'submission')) {
            return 'Pay · ' . $money;
        }

        return $money;
    }

    public function pdfRelativePath(): string
    {
        $rel = ltrim(str_replace('\\', '/', (string) $this->pdf_path), '/');
        if ($rel === '' || str_contains($rel, '..')) {
            return '';
        }

        return $rel;
    }

    public function pdfAbsolutePath(): ?string
    {
        $rel = $this->pdfRelativePath();
        if ($rel === '') {
            return null;
        }
        if (function_exists('restore_public_upload_if_missing')) {
            restore_public_upload_if_missing($rel);
        }
        $full = public_path($rel);

        return is_file($full) ? $full : null;
    }

    public function hasPdfFile(): bool
    {
        return $this->pdfAbsolutePath() !== null;
    }

    public function pdfDownloadName(): string
    {
        $base = basename($this->pdfRelativePath() ?: 'manuscript.pdf');
        $code = method_exists($this, 'publicCode') ? $this->publicCode() : ('manuscript-' . $this->id);

        return $code . '-' . $base;
    }

    public function hasChosenPublishingPackage(): bool
    {
        return (int) ($this->publishing_package_id ?? 0) > 0
            || trim((string) ($this->publishing_package_name ?? '')) !== '';
    }

    public function canChoosePublishingPackage(): bool
    {
        return ! $this->hasChosenPublishingPackage()
            && ! $this->isSubmissionFeePaid()
            && ! in_array((string) $this->status, ['rejected', 'withdrawn'], true);
    }

    public function canChangePublishingPackage(): bool
    {
        return $this->hasChosenPublishingPackage()
            && ! $this->isSubmissionFeePaid()
            && ! in_array((string) $this->status, ['rejected', 'withdrawn'], true);
    }

    public function needsPublishingPayment(): bool
    {
        return $this->duePaymentStage() !== null;
    }

    public function packageLabel(): string
    {
        $name = trim((string) ($this->publishing_package_name ?: optional($this->publishingPackage)->name));
        if ($name === '') {
            return '—';
        }
        $bits = [$name];
        $review = $this->targetReviewLabel();
        if ($review !== '—') {
            $bits[] = $review;
        }

        return implode(' · ', $bits);
    }

    public function targetReviewLabel(): string
    {
        $min = (int) ($this->target_review_min ?: optional($this->publishingPackage)->targetReviewMin() ?: 0);
        $max = (int) ($this->target_review_max ?: optional($this->publishingPackage)->targetReviewMax() ?: $this->publishing_days ?: 0);
        $unit = strtolower(trim((string) ($this->target_review_unit ?: optional($this->publishingPackage)->targetReviewUnit() ?: 'days')));
        if (! in_array($unit, ['days', 'weeks', 'months', 'years'], true)) {
            $unit = 'days';
        }
        if ($min <= 0 && $max <= 0) {
            return '—';
        }
        if ($min > 0 && $max > 0 && $min !== $max) {
            return $min . '-' . $max . ' ' . $unit;
        }

        $value = max($min, $max);
        $unitLabel = $value === 1 ? rtrim($unit, 's') : $unit;

        return $value . ' ' . $unitLabel;
    }

    public function paymentDetailsLabel(): string
    {
        if ((int) ($this->publishing_package_id ?? 0) <= 0 && ! $this->legacyCombinedPaid()) {
            return $this->paymentStatusLabel();
        }

        return 'Submission fee: ' . $this->feePayLabel('submission')
            . ' · Processing fee: ' . $this->feePayLabel('processing');
    }

    public function issue()
    {
        return $this->belongsTo(JournalIssue::class, 'issue_id');
    }

    public function reviews()
    {
        return $this->hasMany(JournalPeerReview::class, 'manuscript_id');
    }

    public static function makeSlug(string $title): string
    {
        $base = Str::slug(Str::limit($title, 80, '')) ?: 'manuscript';
        $slug = $base . '-' . Str::lower(Str::random(6));
        while (static::query()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . Str::lower(Str::random(6));
        }

        return $slug;
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
