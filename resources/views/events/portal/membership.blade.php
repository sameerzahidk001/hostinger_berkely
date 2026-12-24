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
        margin: 0;
        line-height: 1.2;
    }
    .events-membership-upgrade-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
        margin: 16px 0 28px;
    }
    @media (min-width: 768px) {
        .events-membership-upgrade-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1100px) {
        .events-membership-upgrade-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    .events-membership-upgrade-card {
        position: relative;
        border: 1px solid #c9a227;
        background: #fff;
        padding: 22px 20px 20px;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        min-height: 100%;
        border-radius: 18px;
        box-shadow: 0 10px 24px rgba(0, 4, 53, 0.08);
        overflow: hidden;
    }
    .events-membership-upgrade-card h3 {
        margin: 0 56px 10px 0;
        color: #000435;
        font-size: 26px;
        line-height: 1.2;
        font-weight: 700;
    }
    .events-membership-upgrade-badge {
        position: absolute;
        top: 14px;
        right: 14px;
        width: 48px;
        height: 48px;
        object-fit: contain;
        display: block;
    }
    .events-membership-upgrade-card .is-current-label {
        display: inline-block;
        align-self: flex-start;
        background: #000435;
        color: #fff;
        padding: 8px 14px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 700;
    }
    .events-membership-upgrade-card form {
        align-self: flex-start;
    }
    .events-membership-upgrade-card.is-platinum .is-current-label {
        background: #d4b15a;
        color: #171c26;
    }
    .events-membership-upgrade-card .fee {
        color: #000435;
        font-weight: 700;
        margin-bottom: 12px;
        font-size: 16px;
    }
    .events-membership-upgrade-card .features { flex: 1; margin-bottom: 16px; width: 100%; }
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
    .events-membership-history {
        border: 1px solid #c9a227;
        border-radius: 16px;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 10px 24px rgba(0, 4, 53, 0.08);
        margin-bottom: 28px;
    }
    .events-membership-table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
    }
    .events-membership-table th,
    .events-membership-table td {
        border: 0;
        border-bottom: 1px solid #eef1f5;
        padding: 14px 16px;
        text-align: left;
        vertical-align: top;
    }
    .events-membership-table th {
        background: #000435;
        color: #fff;
        font-size: 13px;
        letter-spacing: 0.03em;
    }
    .events-membership-table td {
        color: #1f2937;
        font-size: 14px;
    }
    .events-membership-table tr:last-child td {
        border-bottom: 0;
    }
    .events-membership-pay-note {
        display: block;
        margin-top: 4px;
        color: #6b7280;
        font-size: 12px;
        line-height: 1.4;
    }
    .events-membership-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }
</style>
<div class="container mx-auto px-4 pb-16" style="padding-top:24px;max-width:1280px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-6">Membership</h1>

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
    <div class="events-membership-history table-responsive">
        <table class="events-membership-table">
            <thead>
                <tr>
                    <th>Membership</th>
                    <th>Payment</th>
                    <th>Membership started</th>
                    <th>Expiry date</th>
                    <th>Change</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($historyRows ?? []) as $historyIndex => $historyRow)
                    <tr>
                        <td>{{ $historyRow['type_name'] ?? 'Standard Member' }}</td>
                        <td>
                            {{ \App\Services\EventMembershipService::historyPaymentLabel($historyRow) }}
                            @if(!empty($historyRow['paid_at']) && (($historyRow['payment_status'] ?? '') === 'paid'))
                                <span class="events-membership-pay-note">Paid on {{ \App\Services\EventMembershipService::historyDateLabel($historyRow['paid_at']) }}</span>
                            @endif
                            @if(!empty($historyRow['reference']))
                                <span class="events-membership-pay-note">Payment ref: {{ $historyRow['reference'] }}</span>
                            @endif
                        </td>
                        <td>{{ \App\Services\EventMembershipService::historyDateLabel($historyRow['started_at'] ?? null) }}</td>
                        <td>{{ \App\Services\EventMembershipService::historyDateLabel($historyRow['expires_at'] ?? null, true) }}</td>
                        <td>
                            @if($historyIndex === 0)
                                <div class="events-membership-actions">
                                    @if($current && ($needsRenewal || $current->is_paid))
                                        <form method="POST" action="{{ route('events.membership.upgrade', $current->id) }}">
                                            @csrf
                                            <button type="submit">Renew</button>
                                        </form>
                                    @endif
                                    @if(($upgradeTypes ?? collect())->isNotEmpty())
                                        <a href="#upgrade" class="events-membership-renew">Upgrade</a>
                                    @endif
                                    @if(($downgradeTypes ?? collect())->isNotEmpty())
                                        <a href="#upgrade" class="events-membership-renew">Downgrade</a>
                                    @endif
                                    @if(($upgradeTypes ?? collect())->isEmpty() && ($downgradeTypes ?? collect())->isEmpty() && !($current && ($needsRenewal || $current->is_paid)))
                                        —
                                    @endif
                                </div>
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">No membership history yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 id="upgrade" class="text-xl font-semibold text-[#000435] mb-2">Upgrade Your Membership and Unlock More Benefits</h2>
    <p class="text-gray-600 mb-3">Earn more CPD credits, enjoy greater access to Berkeley Events, and expand your professional network through exclusive conferences, seminars and workshops.</p>
    <div class="events-membership-upgrade-grid">
        @forelse(($types ?? $otherTypes ?? collect()) as $type)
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
                $isCurrent = $current && (int) $type->id === (int) $current->id;
                $isDowngrade = $current && \App\Services\EventMembershipService::compareTypes($type, $current) < 0;
                $badgeUrl = method_exists($type, 'badgeUrl') ? $type->badgeUrl() : null;
            @endphp
            <div class="events-membership-upgrade-card{{ $typeTone !== 'default' ? ' is-' . $typeTone : '' }}">
                @if($badgeUrl)
                    <img src="{{ $badgeUrl }}" alt="{{ $type->name }} badge" class="events-membership-upgrade-badge">
                @endif
                <h3>{{ $type->name }}</h3>
                <div class="fee">{{ \App\Services\EventMembershipService::feeLabel($type) }} / year</div>
                <div class="features">
                    @if($type->features)
                        {!! $type->features !!}
                    @else
                        <p class="text-gray-500 mb-0">Benefits will appear here.</p>
                    @endif
                </div>
                @if($isCurrent)
                    <span class="is-current-label">Current</span>
                @else
                    <form method="POST" action="{{ route('events.membership.upgrade', $type->id) }}"@if($isDowngrade) class="events-membership-downgrade-form" data-type-name="{{ $type->name }}"@endif>
                        @csrf
                        <button type="submit">{{ $isDowngrade ? 'Downgrade' : 'Upgrade' }}</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-gray-500">No membership types are available yet.</p>
        @endforelse
    </div>
</div>
<div class="events-membership-lightbox" id="events-membership-downgrade-modal" hidden>
    <div class="events-membership-lightbox-dialog" role="dialog" aria-modal="true" aria-labelledby="events-membership-downgrade-title">
        <h2 id="events-membership-downgrade-title">Downgrade membership</h2>
        <p id="events-membership-downgrade-text">Downgrade this membership?</p>
        <div class="events-membership-lightbox-actions">
            <button type="button" id="events-membership-downgrade-ok">OK</button>
            <button type="button" id="events-membership-downgrade-cancel">Cancel</button>
        </div>
    </div>
</div>
<style>
    .events-membership-lightbox {
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.45);
        z-index: 90;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .events-membership-lightbox[hidden] { display: none; }
    .events-membership-lightbox-dialog {
        background: #fff;
        max-width: 420px;
        width: 100%;
        padding: 22px;
        border-radius: 16px;
        border-top: 4px solid #c9a227;
        box-shadow: 0 16px 40px rgba(0, 4, 53, 0.2);
    }
    .events-membership-lightbox-dialog h2 {
        margin: 0 0 10px;
        color: #000435;
        font-size: 20px;
    }
    .events-membership-lightbox-dialog p { margin: 0; color: #1f2937; }
    .events-membership-lightbox-actions {
        display: flex;
        gap: 10px;
        margin-top: 16px;
    }
    .events-membership-lightbox-actions button {
        background: #000435;
        color: #fff;
        border: 0;
        padding: 8px 16px;
        border-radius: 8px;
        cursor: pointer;
    }
    .events-membership-lightbox-actions button#events-membership-downgrade-cancel {
        background: #6b7280;
    }
</style>
<script>
    (function () {
        var modal = document.getElementById('events-membership-downgrade-modal');
        var text = document.getElementById('events-membership-downgrade-text');
        var okBtn = document.getElementById('events-membership-downgrade-ok');
        var cancelBtn = document.getElementById('events-membership-downgrade-cancel');
        var pendingForm = null;
        if (!modal || !okBtn || !cancelBtn) return;

        function closeModal() {
            modal.hidden = true;
            pendingForm = null;
        }

        document.querySelectorAll('.events-membership-downgrade-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.getAttribute('data-confirmed') === '1') return;
                event.preventDefault();
                pendingForm = form;
                var name = form.getAttribute('data-type-name') || 'this membership';
                if (text) text.textContent = 'Downgrade to ' + name + '?';
                modal.hidden = false;
            });
        });

        okBtn.addEventListener('click', function () {
            if (!pendingForm) return;
            pendingForm.setAttribute('data-confirmed', '1');
            pendingForm.submit();
        });
        cancelBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal();
        });
    })();
</script>
@endsection
