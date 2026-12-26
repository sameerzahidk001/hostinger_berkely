@extends('layouts.app')
@section('title', 'Publishing package checkout')
@section('content')
@php
    $quotes = $quotes ?? [];
    $showEmbed = ! empty($clientSecret) && ! empty($publishableKey);
    $days = method_exists($package, 'targetReviewLabel') ? $package->targetReviewLabel() : ((int) ($package->publishing_days ?: 0) . ' days');
    $dueStage = $dueStage ?? (method_exists($row, 'duePaymentStage') ? $row->duePaymentStage() : 'submission');
    $dueName = $dueStage === 'processing' ? 'Processing fee' : 'Submission fee';
@endphp
<style>
    .journal-checkout-wrap { max-width: 1120px; margin: 0 auto; padding: 24px 16px 64px; box-sizing: border-box; }
    .journal-checkout-grid { display: grid; grid-template-columns: 1fr; gap: 20px; align-items: start; }
    @media (min-width: 900px) { .journal-checkout-grid { grid-template-columns: minmax(0, 1.05fr) minmax(320px, 0.95fr); } }
    .journal-checkout-left, .journal-checkout-right { background: #fff; border: 1px solid #e5e7eb; border-radius: 18px; box-shadow: 0 12px 28px rgba(0, 4, 53, 0.08); overflow: hidden; }
    .journal-checkout-left { padding: 24px 22px; }
    .journal-checkout-kicker { margin: 0 0 8px; color: #1c5fb8; font-size: 12px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; }
    .journal-checkout-left h1 { margin: 0 0 12px; color: #000435; font-size: 28px; line-height: 1.2; }
    .journal-checkout-listed { margin: 0 0 16px; color: #000435; font-size: 18px; font-weight: 700; }
    .journal-checkout-right-head { background: linear-gradient(135deg, #000435 0%, #1c2d6b 100%); color: #fff; padding: 22px 22px 18px; }
    .journal-checkout-right-head h2 { margin: 0 0 8px; font-size: 26px; line-height: 1.2; }
    .journal-checkout-right-head p { margin: 0; color: #f3e3a1; font-size: 14px; }
    .journal-checkout-right-body { padding: 22px; }
    .journal-checkout-amount { margin: 0 0 6px; color: #000435; font-size: 32px; font-weight: 800; line-height: 1.15; }
    .journal-checkout-validity { margin: 0 0 16px; color: #4b5563; font-size: 14px; }
    .journal-checkout-pay { display: block; width: 100%; margin: 0 0 10px; border: 0; border-radius: 10px; padding: 13px 16px; background: #000435; color: #fff; font-size: 15px; font-weight: 700; cursor: pointer; text-align: center; line-height: 1.35; }
    .journal-checkout-pay-line { display: inline-flex; flex-wrap: wrap; justify-content: center; align-items: baseline; gap: 0 6px; }
    .journal-checkout-pay-amount { white-space: nowrap; }
    .journal-checkout-back { display: inline-block; margin-top: 8px; color: #1c5fb8; font-size: 14px; }
    #stripe-embedded-checkout { min-height: 420px; }
</style>
<div class="journal-checkout-wrap">
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">{{ $errors->first() }}</div>
    @endif
    @if(!empty($checkoutError))
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">{{ $checkoutError }}</div>
    @endif

    <div class="journal-checkout-grid">
        <section class="journal-checkout-left">
            <p class="journal-checkout-kicker">{{ $dueName }}</p>
            <h1>{{ $package->name }}</h1>
            <p class="journal-checkout-listed">{{ $package->paceLabel() }} · Target Review {{ $days }}</p>
            <p class="mb-1"><strong>Research Title:</strong> {{ $row->title }}</p>
            <p class="mb-1"><strong>Manuscript ID:</strong> {{ $row->publicCode() }}</p>
            <p class="mb-1"><strong>Submission fee:</strong> {{ method_exists($row, 'feePayLabel') ? $row->feePayLabel('submission') : ($package->currencyCode() . ' ' . number_format((float) $package->processing_fee, 2)) }}</p>
            <p class="mb-1"><strong>Processing fee:</strong> {{ method_exists($row, 'feePayLabel') ? $row->feePayLabel('processing') : ($package->currencyCode() . ' ' . number_format((float) $package->publishing_fee, 2)) }}</p>
            <p class="mb-0"><strong>Due now:</strong> {{ $feeLabel }}</p>
            @if($package->description)
                <div class="mt-4">{!! function_exists('journal_rich_html') ? journal_rich_html($package->description) : $package->description !!}</div>
            @endif
        </section>

        <section class="journal-checkout-right">
            <div class="journal-checkout-right-head">
                <h2>Checkout</h2>
                <p>{{ $dueName }} · {{ $package->name }}</p>
            </div>
            <div class="journal-checkout-right-body">
                <p class="journal-checkout-amount">
                    @if($showEmbed && !empty($quotes[$payCurrency]['label']))
                        {{ $quotes[$payCurrency]['label'] }}
                    @else
                        {{ $feeLabel }}
                    @endif
                </p>
                <p class="journal-checkout-validity">Payment status: {{ $row->paymentStatusLabel() }}</p>

                @if($showEmbed)
                    <div id="stripe-embedded-checkout"></div>
                    <a href="{{ route('journal.manuscripts.checkout', $row->id) }}" class="journal-checkout-back">Choose another currency</a>
                @elseif(!empty($stripeReady))
                    <form method="POST" action="{{ route('journal.manuscripts.checkout.pay', $row->id) }}">
                        @csrf
                        @foreach(\App\Models\Event::CURRENCIES as $code)
                            @php $quote = $quotes[$code] ?? ['available' => false, 'label' => $code]; @endphp
                            @if(!empty($quote['available']))
                            <button type="submit" name="pay_currency" value="{{ $code }}" class="journal-checkout-pay">
                                <span class="journal-checkout-pay-line">
                                    <span>I would like to pay in</span>
                                    <span class="journal-checkout-pay-amount">{{ $quote['label'] }}</span>
                                </span>
                            </button>
                            @endif
                        @endforeach
                    </form>
                @else
                    <p class="text-red-700 mb-0">Card checkout is unavailable right now. Please contact the journal office.</p>
                @endif

                <a href="{{ route('journal.manuscripts.show', $row->id) }}" class="journal-checkout-back">Back to manuscript</a>
            </div>
        </section>
    </div>
</div>
@endsection
@if($showEmbed)
@push('script')
<script src="https://js.stripe.com/v3/"></script>
<script>
(function () {
    var stripe = Stripe(@json($publishableKey));
    stripe.initEmbeddedCheckout({ clientSecret: @json($clientSecret) }).then(function (checkout) {
        checkout.mount('#stripe-embedded-checkout');
    }).catch(function (err) {
        alert((err && err.message) ? err.message : 'Stripe could not be loaded.');
    });
})();
</script>
@endpush
@endif
