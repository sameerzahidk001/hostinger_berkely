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
        padding: 22px 20px 20px;
        display: flex;
        flex-direction: column;
        min-height: 100%;
        border-radius: 18px;
        box-shadow: 0 10px 24px rgba(0, 4, 53, 0.08);
        overflow: hidden;
    }
    .events-membership-upgrade-card h3 {
        margin: 0 0 10px;
        color: #000435;
        font-size: 26px;
        line-height: 1.2;
        font-weight: 700;
    }
    .events-membership-upgrade-card .fee {
        color: #000435;
        font-weight: 700;
        margin-bottom: 12px;
        font-size: 16px;
    }
    .events-membership-upgrade-card .features { flex: 1; margin-bottom: 16px; }
    .events-membership-upgrade-card.is-standard {
        border-color: #2f6fbf;
        background: linear-gradient(165deg, #eaf3ff 0%, #8eb6ea 55%, #3d7cc4 100%);
        color: #000435;
    }
    .events-membership-upgrade-card.is-standard h3,
    .events-membership-upgrade-card.is-standard .fee {
        color: #000435;
    }
    .events-membership-upgrade-card.is-silver {
        border-color: #8e99a6;
        background: linear-gradient(165deg, #f7f8fa 0%, #d5dbe3 58%, #c3cad3 100%);
        color: #24303a;
    }
    .events-membership-upgrade-card.is-silver h3,
    .events-membership-upgrade-card.is-silver .fee {
        color: #24303a;
    }
    .events-membership-upgrade-card.is-gold {
        border-color: #c9a227;
        background: linear-gradient(165deg, #fff8e4 0%, #f3d27a 55%, #e0b84a 100%);
        color: #3d2a08;
    }
    .events-membership-upgrade-card.is-gold h3,
    .events-membership-upgrade-card.is-gold .fee {
        color: #3d2a08;
    }
    .events-membership-upgrade-card.is-platinum {
        border-color: #d7dee8;
        background: linear-gradient(165deg, #4b5565 0%, #2a3140 52%, #171c26 100%);
        color: #f4f7fb;
        box-shadow: 0 12px 28px rgba(15, 20, 30, 0.28);
    }
    .events-membership-upgrade-card.is-platinum h3,
    .events-membership-upgrade-card.is-platinum .fee,
    .events-membership-upgrade-card.is-platinum .features,
    .events-membership-upgrade-card.is-platinum .features li {
        color: #f4f7fb;
    }
    .events-membership-upgrade-card.is-platinum .text-gray-500 {
        color: #d5dbe4 !important;
    }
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
        border-radius: 8px;
    }
    .events-membership-upgrade-card.is-gold button {
        background: #000435;
    }
    .events-membership-upgrade-card.is-platinum button {
        background: #d4b15a;
        color: #171c26;
        font-weight: 700;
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
            @php
                $typeToneKey = strtolower(trim(($type->slug ?? '') . ' ' . ($type->name ?? '')));
                $typeTone = 'default';
                if (str_contains($typeToneKey, 'platinum')) {
                    $typeTone = 'platinum';
                } elseif (str_contains($typeToneKey, 'gold')) {
                    $typeTone = 'gold';
                } elseif (str_contains($typeToneKey, 'silver')) {
                    $typeTone = 'silver';
                } elseif (str_contains($typeToneKey, 'standard')) {
                    $typeTone = 'standard';
                }
            @endphp
            <div class="events-membership-upgrade-card{{ $typeTone !== 'default' ? ' is-' . $typeTone : '' }}">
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
