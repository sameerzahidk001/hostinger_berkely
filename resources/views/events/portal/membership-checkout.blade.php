@extends('layouts.app')
@section('title', 'Membership checkout')
@section('content')
@include('events.portal._nav')
@php
    $badgeUrl = method_exists($type, 'badgeUrl') ? $type->badgeUrl() : null;
    $quotes = $quotes ?? [];
    $showEmbed = ! empty($clientSecret) && ! empty($publishableKey);
@endphp
<style>
    .events-checkout-wrap {
        max-width: 1120px;
        margin: 0 auto;
        padding: 24px 16px 64px;
        box-sizing: border-box;
    }
    .events-checkout-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
        align-items: start;
    }
    @media (min-width: 900px) {
        .events-checkout-grid {
            grid-template-columns: minmax(0, 1.05fr) minmax(320px, 0.95fr);
        }
    }
    .events-checkout-left,
    .events-checkout-right {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 18px;
        box-shadow: 0 12px 28px rgba(0, 4, 53, 0.08);
        overflow: hidden;
    }
    .events-checkout-left {
        padding: 24px 22px;
    }
    .events-checkout-kicker {
        margin: 0 0 8px;
        color: #800000;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
    .events-checkout-type {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 16px;
    }
    .events-checkout-type img {
        width: 64px;
        height: 64px;
        object-fit: contain;
    }
    .events-checkout-type h1 {
        margin: 0;
        color: #000435;
        font-size: 28px;
        line-height: 1.2;
    }
    .events-checkout-listed {
        margin: 0 0 16px;
        color: #000435;
        font-size: 18px;
        font-weight: 700;
    }
    .events-checkout-features h2 {
        margin: 0 0 10px;
        color: #000435;
        font-size: 18px;
    }
    .events-checkout-features ul,
    .events-checkout-features ol {
        margin: 0;
        padding-left: 20px;
    }
    .events-checkout-features ul { list-style: disc outside; }
    .events-checkout-features ol { list-style: decimal outside; }
    .events-checkout-features li {
        display: list-item;
        margin: 0 0 6px;
        line-height: 1.4;
        color: #374151;
    }
    .events-checkout-right-head {
        background: linear-gradient(135deg, #000435 0%, #1c2d6b 100%);
        color: #fff;
        padding: 22px 22px 18px;
    }
    .events-checkout-right-head h2 {
        margin: 0 0 8px;
        font-size: 26px;
        line-height: 1.2;
    }
    .events-checkout-right-head p {
        margin: 0;
        color: #f3e3a1;
        font-size: 14px;
    }
    .events-checkout-right-body {
        padding: 22px;
    }
    .events-checkout-amount {
        margin: 0 0 6px;
        color: #000435;
        font-size: 32px;
        font-weight: 800;
        line-height: 1.15;
    }
    .events-checkout-validity {
        margin: 0 0 16px;
        color: #4b5563;
        font-size: 14px;
    }
    .events-checkout-note {
        margin: 0 0 16px;
        padding: 10px 12px;
        background: #f7f4ea;
        border: 1px solid #e0c98a;
        border-radius: 10px;
        color: #000435;
        font-size: 13px;
        line-height: 1.45;
    }
    .events-checkout-pay {
        display: block;
        width: 100%;
        margin: 0 0 10px;
        border: 0;
        border-radius: 10px;
        padding: 13px 16px;
        background: #000435;
        color: #fff;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        text-align: center;
        line-height: 1.35;
    }
    .events-checkout-pay-line {
        display: inline-flex;
        flex-wrap: wrap;
        justify-content: center;
        align-items: baseline;
        gap: 0 6px;
    }
    .events-checkout-pay-amount {
        white-space: nowrap;
    }
    .events-checkout-pay.is-alt {
        background: #fff;
        color: #000435;
        border: 1px solid #000435;
    }
    .events-checkout-pay[disabled] {
        opacity: 0.55;
        cursor: not-allowed;
    }
    .events-checkout-back {
        display: inline-block;
        margin-top: 8px;
        color: #1c5fb8;
        font-size: 14px;
    }
    #stripe-embedded-checkout {
        min-height: 420px;
    }
</style>
<div class="events-checkout-wrap">
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">{{ $errors->first() }}</div>
    @endif
    @if(!empty($checkoutError))
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">{{ $checkoutError }}</div>
    @endif

    <div class="events-checkout-grid">
        <section class="events-checkout-left">
            <p class="events-checkout-kicker">Membership</p>
            <div class="events-checkout-type">
                @if($badgeUrl)
                    <img src="{{ $badgeUrl }}" alt="{{ $type->name }} badge">
                @endif
                <h1>{{ $type->name }}</h1>
            </div>
            <p class="events-checkout-listed">{{ $feeLabel }} / year</p>
            <div class="events-checkout-features">
                <h2>Features</h2>
                @if($type->features)
                    {!! $type->features !!}
                @else
                    <p class="text-gray-500 mb-0">Benefits for this membership will appear here.</p>
                @endif
            </div>
        </section>

        <section class="events-checkout-right">
            <div class="events-checkout-right-head">
                <h2>Checkout</h2>
                <p>{{ $type->name }} · 1 year validity</p>
            </div>
            <div class="events-checkout-right-body">
                <p class="events-checkout-amount">
                    @if($showEmbed && !empty($quotes[$payCurrency]['label']))
                        {{ $quotes[$payCurrency]['label'] }}
                    @else
                        {{ $feeLabel }}
                    @endif
                </p>
                <p class="events-checkout-validity">Validity: 1 year</p>

                @if($showEmbed)
                    <div id="stripe-embedded-checkout"></div>
                    <a href="{{ route('events.membership.checkout', $type->id) }}" class="events-checkout-back">Choose another currency</a>
                @elseif(!empty($stripeReady))
                    <form method="POST" action="{{ route('events.membership.checkout.pay', $type->id) }}">
                        @csrf
                        @foreach(\App\Models\Event::CURRENCIES as $code)
                            @php $quote = $quotes[$code] ?? ['available' => false, 'label' => $code]; @endphp
                            <button type="submit" name="pay_currency" value="{{ $code }}" class="events-checkout-pay" @disabled(empty($quote['available']))>
                                @if(!empty($quote['available']))
                                    <span class="events-checkout-pay-line">
                                        <span>I would like to pay in</span>
                                        <span class="events-checkout-pay-amount">{{ $quote['label'] }}</span>
                                    </span>
                                @else
                                    I would like to pay in {{ $code }} — not available yet
                                @endif
                            </button>
                        @endforeach
                    </form>
                @else
                    <p class="text-red-700 mb-0">Card checkout is unavailable right now. Please contact the events team.</p>
                @endif

                <a href="{{ route('events.membership') }}" class="events-checkout-back">Back to membership</a>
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
