@extends('layouts.app')
@section('title', 'Consulting payments')
@section('content')
<div class="container mx-auto px-4 site-content-offset pb-16 max-w-4xl">
    @include('consulting.portal._nav')

    <h1 class="text-3xl font-bold text-[#000435] mb-2">Payments</h1>
    <p class="text-gray-600 mb-6">Existing payments for {{ $user->name }}. A top-up on these payments will be added after confirmation.</p>

    @if($payments->isEmpty())
        <div class="border border-gray-200 bg-white p-5 text-gray-600">No payments on this account yet.</div>
    @else
        <div class="overflow-x-auto border border-gray-200 bg-white">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left">
                    <tr>
                        <th class="p-3">Date</th>
                        <th class="p-3">Amount</th>
                        <th class="p-3">Method</th>
                        <th class="p-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments as $payment)
                        <tr class="border-t border-gray-100">
                            <td class="p-3">{{ optional($payment->created_at)->format('d M Y') }}</td>
                            <td class="p-3">{{ $payment->currency ?? '' }} {{ number_format((float) ($payment->price ?? 0), 2) }}</td>
                            <td class="p-3">{{ $payment->payment_method ?: '—' }}</td>
                            <td class="p-3">{{ ucfirst((string) ($payment->status ?: 'recorded')) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
