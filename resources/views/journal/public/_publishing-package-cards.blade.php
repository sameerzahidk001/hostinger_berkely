@php
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $packageHeading = trim((string) ($cardConfig['title'] ?? 'Publishing packages'));
    if ($packageHeading === '') {
        $packageHeading = 'Publishing packages';
    }
    $packageIntro = trim((string) ($cardConfig['description'] ?? ''));
    if ($packageIntro === '') {
        $packageIntro = 'Choose a publishing package. The submission fee is due after you submit. The processing fee is due after acceptance.';
    }
    $publishingPackages = collect();
    try {
        if (class_exists(\App\Models\JournalPublishingPackage::class) && \App\Models\JournalPublishingPackage::ensureTable()) {
            $publishingPackages = \App\Models\JournalPublishingPackage::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }
    } catch (\Throwable $e) {
        $publishingPackages = collect();
    }
    $canChoosePackage = auth()->check();
    $chooseUrl = $canChoosePackage
        ? route('journal.manuscripts.create')
        : (function_exists('path_register_url') ? path_register_url('journal') : url('/journal/register'));
@endphp
<style>
    .journal-pkg-shell { width:100%; box-sizing:border-box; padding:8px 0 28px; text-align:center; }
    .journal-pkg-shell h2 { margin:0 0 8px; color:#000435; font-size:26px; }
    .journal-pkg-intro { margin:0 auto 22px; max-width:640px; color:#4b5563; }
    .journal-pkg-grid {
        display:flex;
        flex-wrap:wrap;
        justify-content:center;
        align-items:stretch;
        gap:22px;
    }
    .journal-pkg-card {
        width:100%;
        max-width:320px;
        background:#fff;
        border:1px solid #e5e7eb;
        border-radius:22px;
        box-shadow:0 14px 32px rgba(0,4,53,0.14);
        padding:26px 22px 22px;
        box-sizing:border-box;
        text-align:center;
    }
    .journal-pkg-card h3 { margin:0 0 8px; color:#000435; font-size:22px; }
    .journal-pkg-review { margin:0 0 14px; color:#1c5fb8; font-weight:700; }
    .journal-pkg-line { margin:0 0 6px; color:#374151; font-size:14px; }
    .journal-pkg-total { margin:12px 0 16px; color:#000435; font-size:20px; font-weight:700; }
    .journal-pkg-card a {
        display:inline-block;
        background:#000435;
        color:#fff;
        text-decoration:none;
        padding:9px 18px;
        border-radius:999px;
    }
</style>
<div class="journal-pkg-shell">
    <h2>{{ $packageHeading }}</h2>
    <p class="journal-pkg-intro">{{ $packageIntro }}</p>
    <div class="journal-pkg-grid">
        @forelse($publishingPackages as $package)
            <article class="journal-pkg-card">
                <h3>{{ $package->name }}</h3>
                <p class="journal-pkg-review">Target Review {{ $package->targetReviewLabel() }}</p>
                <p class="journal-pkg-line">Submission fee: {{ $package->currencyCode() }} {{ number_format((float) $package->processing_fee, 2) }}</p>
                <p class="journal-pkg-line">Processing fee: {{ $package->currencyCode() }} {{ number_format((float) $package->publishing_fee, 2) }}</p>
                <p class="journal-pkg-total">{{ $package->feeLabel() }}</p>
                <a href="{{ $chooseUrl }}">{{ $canChoosePackage ? 'Submit manuscript' : 'Register to submit' }}</a>
            </article>
        @empty
            <p class="journal-pkg-intro">Publishing packages will appear here soon.</p>
        @endforelse
    </div>
</div>
