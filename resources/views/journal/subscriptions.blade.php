@extends('layouts.app')
@section('title', 'Journal subscriptions')
@section('content')
<div class="container mx-auto px-4 pb-16 max-w-5xl" style="padding-top:28px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-6">My subscriptions</h1>
    @if(session('status'))
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-6 p-3 bg-red-50 border border-red-200 text-red-800">{{ $errors->first() }}</div>
    @endif

    <div class="mb-10 overflow-x-auto">
        <table class="w-full text-sm" style="border-collapse:collapse;background:#fff;">
            <thead>
                <tr>
                    <th style="text-align:left;border:1px solid #e5e7eb;padding:10px 12px;background:#f8fafc;color:#000435;">Subscription</th>
                    <th style="text-align:left;border:1px solid #e5e7eb;padding:10px 12px;background:#f8fafc;color:#000435;">Activation date</th>
                    <th style="text-align:left;border:1px solid #e5e7eb;padding:10px 12px;background:#f8fafc;color:#000435;">Expiry Date</th>
                    <th style="text-align:left;border:1px solid #e5e7eb;padding:10px 12px;background:#f8fafc;color:#000435;">Paid Amount</th>
                    <th style="text-align:left;border:1px solid #e5e7eb;padding:10px 12px;background:#f8fafc;color:#000435;"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($current as $row)
                    @php
                        $isActive = method_exists($row, 'isActive') ? $row->isActive() : false;
                        $amount = $row->amount ?? null;
                        $currency = strtoupper(trim((string) ($row->currency ?: optional($row->type)->currency ?: 'GBP')));
                        $paidLabel = $amount === null || $amount === ''
                            ? '—'
                            : (((float) $amount) <= 0 ? 'Free' : ($currency . ' ' . number_format((float) $amount, 2)));
                    @endphp
                    <tr>
                        <td style="border:1px solid #e5e7eb;padding:10px 12px;">{{ optional($row->type)->name ?: 'Subscription' }}</td>
                        <td style="border:1px solid #e5e7eb;padding:10px 12px;">{{ optional($row->starts_at)->format('d M Y') ?: '—' }}</td>
                        <td style="border:1px solid #e5e7eb;padding:10px 12px;">{{ optional($row->ends_at)->format('d M Y') ?: '—' }}</td>
                        <td style="border:1px solid #e5e7eb;padding:10px 12px;">{{ $paidLabel }}</td>
                        <td style="border:1px solid #e5e7eb;padding:10px 12px;">
                            @if(! $isActive && $row->subscription_type_id)
                                <a href="{{ route('journal.subscriptions.checkout', $row->subscription_type_id) }}" style="display:inline-block;background:#000435;color:#fff;padding:6px 12px;text-decoration:none;">Renew</a>
                            @elseif($isActive)
                                <span style="color:#0f7a3a;font-weight:700;">Active</span>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="border:1px solid #e5e7eb;padding:12px;color:#6b7280;">No subscription history yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('journal.public._subscription-cards', ['cardConfig' => ['title' => 'Available annual subscriptions']])
</div>
@endsection
