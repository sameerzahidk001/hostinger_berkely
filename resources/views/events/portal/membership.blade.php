@extends('layouts.app')
@section('title', 'Membership')
@section('content')
@include('events.portal._nav')
<style>
    .events-membership-top {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
        margin-bottom: 28px;
        align-items: stretch;
    }
    @media (min-width: 960px) {
        .events-membership-top {
            grid-template-columns: minmax(320px, 540px) minmax(0, 1fr);
        }
    }
    .events-membership-features {
        border: 1px solid #e5e7eb;
        background: #fff;
        padding: 20px 22px;
    }
    .events-membership-features h2 {
        margin: 0 0 12px;
        color: #000435;
        font-size: 20px;
    }
    .events-membership-features ul,
    .events-membership-upgrade-card .features ul {
        list-style: disc outside;
        margin: 0;
        padding-left: 20px;
    }
    .events-membership-features ol,
    .events-membership-upgrade-card .features ol {
        list-style: decimal outside;
        margin: 0;
        padding-left: 20px;
    }
    .events-membership-features li,
    .events-membership-upgrade-card .features li {
        display: list-item;
        margin: 0 0 4px;
    }
    .events-membership-upgrade-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
        margin: 16px 0 28px;
    }
    @media (min-width: 768px) {
        .events-membership-upgrade-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    .events-membership-upgrade-card {
        border: 1px solid #c9a227;
        background: #fff;
        padding: 18px;
        display: flex;
        flex-direction: column;
        min-height: 100%;
    }
    .events-membership-upgrade-card h3 {
        margin: 0 0 8px;
        color: #000435;
        font-size: 18px;
    }
    .events-membership-upgrade-card .fee {
        color: #000435;
        font-weight: 700;
        margin-bottom: 10px;
    }
    .events-membership-upgrade-card .features { flex: 1; margin-bottom: 14px; }
    .events-membership-upgrade-card button,
    .events-membership-table button,
    .events-membership-table a.events-membership-renew {
        background: #000435;
        color: #fff;
        border: 0;
        padding: 8px 14px;
        cursor: pointer;
        display: inline-block;
        text-decoration: none;
    }
    .events-membership-table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
    }
    .events-membership-table th,
    .events-membership-table td {
        border: 1px solid #e5e7eb;
        padding: 10px 12px;
        text-align: left;
    }
</style>
<div class="container mx-auto px-4 pb-16" style="padding-top:24px;max-width:1280px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">Membership</h1>
    <p class="text-gray-600 mb-6">{{ $user->name }} · {{ $user->eventMembershipNumber() }}</p>

    @if(session('success'))
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-6 p-3 bg-red-50 border border-red-200 text-red-800">{{ $errors->first() }}</div>
    @endif

    <div class="events-membership-top">
        @include('events.portal._membership-card', ['user' => $user])
        <div class="events-membership-features">
            <h2>{{ optional($current)->name ?: 'Standard Member' }} Benefits</h2>
            @if(optional($current)->features)
                <div>{!! $current->features !!}</div>
            @else
                <p class="text-gray-500 mb-0">Benefits for this membership will appear here.</p>
            @endif
        </div>
    </div>

    <h2 class="text-xl font-semibold text-[#000435] mb-3">Membership History</h2>
    <div class="table-responsive" style="margin-bottom:28px;">
        <table class="events-membership-table">
            <thead>
                <tr>
                    <th>Membership</th>
                    <th>Membership started</th>
                    <th>Expiry date</th>
                    <th>Upgrade</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ optional($current)->name ?: 'Standard Member' }}</td>
                    <td>{{ $startedLabel }}</td>
                    <td>{{ $expiryLabel }}</td>
                    <td>
                        @if($current && ($needsRenewal || $current->is_paid))
                            <form method="POST" action="{{ route('events.membership.upgrade', $current->id) }}">
                                @csrf
                                <button type="submit">Renew</button>
                            </form>
                        @elseif($others->isNotEmpty())
                            <a href="#upgrade" class="events-membership-renew">Upgrade</a>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <h2 id="upgrade" class="text-xl font-semibold text-[#000435] mb-2">Would you like to upgrade your membership and more CPD credits and enjoy all our events?</h2>
    <div class="events-membership-upgrade-grid">
        @forelse($others as $type)
            <div class="events-membership-upgrade-card">
                <h3>{{ $type->name }}</h3>
                <div class="fee">{{ \App\Services\EventMembershipService::feeLabel($type) }} / year</div>
                <div class="features">
                    @if($type->features)
                        {!! $type->features !!}
                    @else
                        <p class="text-gray-500 mb-0">Benefits will appear here.</p>
                    @endif
                </div>
                <form method="POST" action="{{ route('events.membership.upgrade', $type->id) }}">
                    @csrf
                    <button type="submit">Upgrade</button>
                </form>
            </div>
        @empty
            <p class="text-gray-500">No other membership types are available yet.</p>
        @endforelse
    </div>
</div>
@endsection
