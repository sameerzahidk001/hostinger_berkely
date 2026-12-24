@extends('layouts.app')
@section('title', 'My Events')
@section('content')
@include('events.portal._nav')
<div class="container mx-auto px-4 pb-16" style="padding-top:24px;max-width:1280px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">My Events</h1>
    <p class="text-gray-600 mb-6">Registered events for any participation.</p>

    @if(session('status') || session('success'))
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('status') ?: session('success') }}</div>
    @endif

    @if(!empty($hasRegistrations))
        <form method="GET" action="{{ route('events.my-events') }}" class="my-events-search" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end;margin:0 0 20px;padding:14px;background:#fff;border:1px solid #e5e7eb;border-radius:12px;">
            <label style="flex:1 1 220px;margin:0;">
                <span style="display:block;font-size:12px;font-weight:700;color:#000435;margin-bottom:4px;">Event name</span>
                <input type="search" name="q" value="{{ $search ?? '' }}" placeholder="Search by event name" style="width:100%;box-sizing:border-box;border:1px solid #d1d5db;border-radius:8px;padding:9px 12px;">
            </label>
            <label style="flex:0 1 180px;margin:0;">
                <span style="display:block;font-size:12px;font-weight:700;color:#000435;margin-bottom:4px;">Year</span>
                <select name="year" style="width:100%;box-sizing:border-box;border:1px solid #d1d5db;border-radius:8px;padding:9px 12px;background:#fff;">
                    <option value="" @selected(($year ?? '') === '' || ($year ?? '') === 'all')>All years</option>
                    <option value="this" @selected(($year ?? '') === 'this')>This year ({{ $currentYear ?? date('Y') }})</option>
                    <option value="next" @selected(($year ?? '') === 'next')>Next year</option>
                    <option value="last" @selected(($year ?? '') === 'last')>Last year ({{ ((int) ($currentYear ?? date('Y'))) - 1 }})</option>
                </select>
            </label>
            <label style="flex:0 1 160px;margin:0;">
                <span style="display:block;font-size:12px;font-weight:700;color:#000435;margin-bottom:4px;">Payment</span>
                <select name="payment" style="width:100%;box-sizing:border-box;border:1px solid #d1d5db;border-radius:8px;padding:9px 12px;background:#fff;">
                    <option value="">All payments</option>
                    <option value="paid" @selected(($payment ?? '') === 'paid')>Paid</option>
                    <option value="unpaid" @selected(($payment ?? '') === 'unpaid')>Unpaid</option>
                    <option value="free" @selected(($payment ?? '') === 'free')>Free</option>
                </select>
            </label>
            <label style="flex:0 1 150px;margin:0;">
                <span style="display:block;font-size:12px;font-weight:700;color:#000435;margin-bottom:4px;">From</span>
                <input type="date" name="from" value="{{ $from ?? '' }}" style="width:100%;box-sizing:border-box;border:1px solid #d1d5db;border-radius:8px;padding:9px 12px;">
            </label>
            <label style="flex:0 1 150px;margin:0;">
                <span style="display:block;font-size:12px;font-weight:700;color:#000435;margin-bottom:4px;">To</span>
                <input type="date" name="to" value="{{ $to ?? '' }}" style="width:100%;box-sizing:border-box;border:1px solid #d1d5db;border-radius:8px;padding:9px 12px;">
            </label>
            <button type="submit" style="background:#000435;color:#fff;border:0;border-radius:8px;padding:10px 16px;font-weight:700;cursor:pointer;">Search</button>
            @if(($search ?? '') !== '' || ($year ?? '') !== '' || ($payment ?? '') !== '' || ($from ?? '') !== '' || ($to ?? '') !== '')
                <a href="{{ route('events.my-events') }}" style="color:#1c5fb8;padding:10px 4px;">Clear</a>
            @endif
        </form>
    @endif

    @include('events.portal._registration-boxes', ['registrations' => $registrations, 'showWithdraw' => false, 'emptyMessage' => !empty($hasRegistrations) ? 'No registered events match this search.' : 'No registered events yet.'])
</div>
@endsection
