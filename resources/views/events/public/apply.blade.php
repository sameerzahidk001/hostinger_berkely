@extends('layouts.app')
@section('title', $typeLabel . ' — ' . $event->title)
@section('content')
@auth
    @include('events.portal._nav')
@endauth
@php
    $isPackageApply = in_array($type, ['sponsor', 'exhibit'], true);
    $feeAmount = (float) ($fee['amount'] ?? 0);
    $isFree = ! $isPackageApply && $feeAmount <= 0;
    $selectedPackageId = (string) old('event_package_id', '');
    $selectedPackage = $isPackageApply
        ? collect($packages ?? [])->first(function ($pkg) use ($selectedPackageId) {
            return (string) $pkg->id === $selectedPackageId;
        })
        : null;
    $selectedPackageLabel = $selectedPackage ? $selectedPackage->feeLabel() : 'Select a package';
    $selectedPackageName = $selectedPackage ? $selectedPackage->name : 'Choose a package to see the amount';
@endphp
<style>
    .events-apply-wrap {
        max-width: 1120px;
        margin: 0 auto;
        padding: {{ auth()->check() ? '24px' : '100px' }} 16px 64px;
        box-sizing: border-box;
    }
    .events-apply-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
        align-items: start;
    }
    @media (min-width: 900px) {
        .events-apply-grid {
            grid-template-columns: minmax(0, 1.05fr) minmax(320px, 0.95fr);
        }
    }
    .events-apply-left,
    .events-apply-right {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 18px;
        box-shadow: 0 12px 28px rgba(0, 4, 53, 0.08);
        overflow: hidden;
    }
    .events-apply-left { padding: 24px 22px; }
    .events-apply-kicker {
        margin: 0 0 8px;
        color: #800000;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
    .events-apply-left h1 {
        margin: 0 0 14px;
        color: #000435;
        font-size: 28px;
        line-height: 1.2;
    }
    .events-apply-meta {
        margin: 0 0 8px;
        color: #374151;
        font-size: 15px;
        line-height: 1.45;
    }
    .events-apply-meta strong { color: #000435; }
    .events-apply-right-head {
        background: linear-gradient(135deg, #000435 0%, #1c2d6b 100%);
        color: #fff;
        padding: 22px 22px 18px;
    }
    .events-apply-right-head h2 {
        margin: 0 0 8px;
        font-size: 26px;
        line-height: 1.2;
    }
    .events-apply-right-head p {
        margin: 0;
        color: #f3e3a1;
        font-size: 14px;
    }
    .events-apply-right-body { padding: 22px; }
    .events-apply-amount {
        margin: 0 0 6px;
        color: #000435;
        font-size: 32px;
        font-weight: 800;
        line-height: 1.15;
    }
    .events-apply-note {
        margin: 0 0 16px;
        color: #4b5563;
        font-size: 14px;
        line-height: 1.45;
    }
    .events-apply-packages {
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px solid #e5e7eb;
    }
    .events-apply-packages h2 {
        margin: 0 0 10px;
        color: #000435;
        font-size: 16px;
    }
    .events-apply-package {
        display: flex;
        gap: 12px;
        border: 1px solid #d1d5db;
        border-radius: 12px;
        padding: 12px;
        margin: 0 0 10px;
        cursor: pointer;
    }
    .events-apply-package.is-selected {
        border-color: #000435;
        background: #f7f8fc;
    }
    .events-apply-package strong { color: #000435; }
    .events-apply-pay {
        display: inline-block;
        border: 0;
        border-radius: 10px;
        padding: 13px 22px;
        background: #000435;
        color: #fff;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
    }
    .events-apply-pay[disabled] {
        opacity: 0.55;
        cursor: not-allowed;
    }
    .events-apply-cancel {
        display: inline-block;
        margin-left: 12px;
        color: #1c5fb8;
        font-size: 14px;
    }
</style>
<div class="events-apply-wrap">
    @if(session('status'))
        <div class="mb-4 p-3 bg-blue-50 border border-blue-200 text-blue-900">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">
            <ul class="mb-0 pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @php
        $alreadyRegistered = $existing && in_array($existing->status, ['pending', 'approved'], true);
        $canApply = ! $alreadyRegistered && $applicationsOpen;
    @endphp
    @if($canApply)
        <form method="POST" action="{{ route('events.apply.store', [$event->slug, $type]) }}" id="events-apply-form">
            @csrf
            @if($type === 'special' && !empty($specialTicketId))
                <input type="hidden" name="ticket_type_id" value="{{ $specialTicketId }}">
            @endif
    @endif
    <div class="events-apply-grid">
        <section class="events-apply-left">
            <p class="events-apply-kicker">{{ $typeLabel }}</p>
            <h1>{{ $event->title }}</h1>
            <p class="events-apply-meta"><strong>Type:</strong> {{ $event->eventTypeLabel() }}</p>
            <p class="events-apply-meta"><strong>Date:</strong> {{ $event->listingDateLabel() }}</p>
            <p class="events-apply-meta"><strong>Time:</strong> {{ $event->listingTimeLabel() }}</p>
            @if(method_exists($event, 'participantsLabel') && $event->participantsLabel())
                <p class="events-apply-meta"><strong>Participants:</strong> {{ $event->participantsCount() }}</p>
            @endif
            @if($event->isPhysical())
                <p class="events-apply-meta"><strong>Venue:</strong> {{ $event->venueDisplayLabel() !== '' ? $event->venueDisplayLabel() : $event->locationLabel() }}</p>
            @endif

            @if($canApply && $isPackageApply)
                <div class="events-apply-packages">
                    <h2>Choose package *</h2>
                    @forelse($packages as $pkg)
                        <label class="events-apply-package {{ (string) $selectedPackageId === (string) $pkg->id ? 'is-selected' : '' }}">
                            <input type="radio" name="event_package_id" value="{{ $pkg->id }}" required
                                data-package-name="{{ $pkg->name }}"
                                data-package-amount="{{ $pkg->feeLabel() }}"
                                @checked((string) $selectedPackageId === (string) $pkg->id)>
                            <span>
                                <strong>{{ $pkg->name }}</strong> — {{ $pkg->feeLabel() }}
                                @if($pkg->features)
                                    @include('events.public._package-features', ['features' => $pkg->features])
                                @endif
                            </span>
                        </label>
                    @empty
                        <p class="text-red-600 text-sm">No packages have been published for this option yet. Contact the event team.</p>
                    @endforelse
                </div>
            @endif
        </section>

        <section class="events-apply-right">
            <div class="events-apply-right-head">
                <h2>Payment details</h2>
                <p>{{ $typeLabel }} registration</p>
            </div>
            <div class="events-apply-right-body">
                @if(!empty($alreadyRegistered))
                    <p class="events-apply-amount">{{ $existing->feeLabel() }}</p>
                    <p class="events-apply-note">Already registered. Status: <strong>{{ ucfirst($existing->status) }}</strong>. Payment: {{ ucfirst($existing->payment_status) }}.</p>
                    <a href="{{ route('events.dashboard') }}" class="events-apply-cancel" style="margin-left:0;">Back to dashboard</a>
                @elseif(! $applicationsOpen)
                    <p class="events-apply-note" style="color:#92400e;">Registrations are closed for this event.</p>
                    <a href="{{ route('events.show', $event->slug) }}" class="events-apply-cancel" style="margin-left:0;">Back to event</a>
                @else
                    @if($isPackageApply)
                        <p class="events-apply-amount" id="events-apply-package-amount">{{ $selectedPackageLabel }}</p>
                        <p class="events-apply-note" id="events-apply-package-name">{{ $selectedPackageName }}</p>
                        <p class="events-apply-note">Payment is completed after you register.</p>
                        <button class="events-apply-pay" @disabled(($packages ?? collect())->isEmpty())>Register</button>
                    @else
                        <p class="events-apply-amount">{{ $feeLabel ?? 'Free' }}</p>
                        @if($isFree)
                            <p class="events-apply-note">Free registration. Confirmation email will show {{ strtoupper($fee['currency'] ?? 'AED') }} 0.00.</p>
                        @else
                            <p class="events-apply-note">Payment is completed after you register.</p>
                        @endif
                        <button class="events-apply-pay">Register</button>
                    @endif
                    <a href="{{ route('events.show', $event->slug) }}" class="events-apply-cancel">Cancel</a>
                @endif
            </div>
        </section>
    </div>
    @if($canApply)
        </form>
    @endif
</div>
@if($canApply && $isPackageApply)
<script>
(function () {
    var form = document.getElementById('events-apply-form');
    var amountEl = document.getElementById('events-apply-package-amount');
    var nameEl = document.getElementById('events-apply-package-name');
    if (!form || !amountEl || !nameEl) return;

    function syncPackageAmount() {
        var selected = form.querySelector('input[name="event_package_id"]:checked');
        form.querySelectorAll('.events-apply-package').forEach(function (label) {
            var input = label.querySelector('input[name="event_package_id"]');
            label.classList.toggle('is-selected', !!(input && input.checked));
        });
        if (!selected) {
            amountEl.textContent = 'Select a package';
            nameEl.textContent = 'Choose a package to see the amount';
            return;
        }
        amountEl.textContent = selected.getAttribute('data-package-amount') || '';
        nameEl.textContent = selected.getAttribute('data-package-name') || '';
    }

    form.querySelectorAll('input[name="event_package_id"]').forEach(function (input) {
        input.addEventListener('change', syncPackageAmount);
    });
    syncPackageAmount();
})();
</script>
@endif
@endsection
