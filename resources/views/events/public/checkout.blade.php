@extends('layouts.app')
@section('title', 'Checkout')
@section('content')
@auth
    @include('events.portal._nav')
@endauth
<div class="container mx-auto px-4 {{ auth()->check() ? 'pt-8' : 'pt-[100px]' }} pb-16 max-w-xl">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">Checkout</h1>
    <p class="text-gray-600 mb-6">{{ optional($event)->title }}@if($package) — {{ $package->name }}@else — {{ \App\Models\EventApplication::typeLabel($application->apply_as) }}@endif</p>

    <div class="border border-gray-200 bg-white p-5 mb-6">
        @if($event)
            <p class="mb-1"><strong>Event:</strong> {{ $event->title }}</p>
        @endif
        @if($package)
            <p class="mb-1"><strong>Package:</strong> {{ $package->name }}</p>
        @endif
        <p class="text-2xl font-bold text-[#000435] mb-0">{{ $application->feeLabel() }}</p>
        <p class="text-sm text-gray-500 mt-2 mb-0">Status: {{ ucfirst($application->payment_status) }}</p>
    </div>

    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('events.checkout.pay', $application->id) }}" class="space-y-3">
        @csrf
        @if(!empty($stripeReady))
            <button name="method" value="stripe" class="w-full bg-[#000435] text-white py-3">Pay with card (Stripe)</button>
        @endif
        <button name="confirm_unpaid" value="1" class="w-full border border-gray-300 py-3 bg-white">Save as unpaid — pay later / invoice</button>
    </form>
    <p class="text-sm mt-4"><a href="{{ route('events.dashboard') }}" class="text-[#1c5fb8] underline">Back to dashboard</a></p>
</div>
@endsection
