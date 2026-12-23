@extends('layouts.app')
@section('title', 'Membership checkout')
@section('content')
@include('events.portal._nav')
<div class="container mx-auto px-4 pb-16 max-w-xl" style="padding-top:24px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">Membership checkout</h1>
    <p class="text-gray-600 mb-6">{{ $type->name }} · 1 year validity</p>

    <div class="border border-gray-200 bg-white p-5 mb-6">
        <p class="mb-1"><strong>Membership:</strong> {{ $type->name }}</p>
        <p class="text-2xl font-bold text-[#000435] mb-0">{{ $feeLabel }}</p>
    </div>

    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('events.membership.checkout.pay', $type->id) }}">
        @csrf
        @if(!empty($stripeReady))
            <button class="w-full bg-[#000435] text-white py-3">Pay with card (Stripe)</button>
        @else
            <p class="text-red-700 mb-0">Card checkout is unavailable right now. Please contact the events team.</p>
        @endif
    </form>
    <p class="text-sm mt-4"><a href="{{ route('events.membership') }}" class="text-[#1c5fb8] underline">Back to membership</a></p>
</div>
@endsection
