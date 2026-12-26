@php
    $registrations = $registrations ?? collect();
    $showWithdraw = $showWithdraw ?? false;
    $emptyMessage = $emptyMessage ?? 'No registered events yet.';
@endphp
<style>
    .my-events-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .my-events-box {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 16px;
        border: 2px solid #c9a227;
        background: #F5F3F1;
        padding: 16px;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 10px 24px rgba(0, 4, 53, 0.12);
    }
    .my-events-box.is-ticket {
        background: #e7f6ea;
        border-color: #7dbe88;
    }
    .my-events-box.is-waiting {
        background: #fff1dc;
        border-color: #e0a14a;
    }
    .my-events-box.is-unpaid {
        background: #fde8e8;
        border-color: #d98989;
    }
    .my-events-box h2 {
        margin: 0 0 6px;
        color: #000435;
        font-family: Georgia, "Times New Roman", serif;
        font-size: 22px;
        font-weight: 700;
        line-height: 1.2;
    }
    .my-events-details {
        flex: 1 1 280px;
        min-width: 0;
    }
    .my-events-fields {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1px 24px;
    }
    .my-events-fields p {
        margin: 0;
        line-height: 1.25;
    }
    .my-events-registered {
        grid-column: 1 / -1;
    }
    @media (min-width: 640px) {
        .my-events-fields {
            grid-template-columns: 1fr 1fr;
        }
    }
    .my-events-actions {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        justify-content: center;
        gap: 8px;
        flex: 0 0 176px;
        width: 176px;
    }
    .my-events-package-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px 24px;
    }
    @media (min-width: 640px) {
        .my-events-package-grid {
            grid-template-columns: 1fr 1fr;
        }
    }
    .my-events-features h3 {
        margin: 0 0 6px;
        color: #000435;
        font-size: 14px;
        font-weight: 700;
    }
    .my-events-view,
    .my-events-ticket,
    .my-events-venue,
    .my-events-pay,
    .my-events-waiting {
        display: inline-block;
        width: 100%;
        box-sizing: border-box;
        background: #000435;
        color: #fff;
        text-decoration: none;
        padding: 9px 12px;
        white-space: nowrap;
        text-align: center;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: 0.02em;
        box-shadow: 0 4px 10px rgba(0, 4, 53, 0.18);
    }
    .my-events-ticket,
    .my-events-venue,
    .my-events-pay {
        background: #fff;
        color: #000435;
        border: 1px solid #000435;
        box-shadow: none;
    }
    .my-events-pay {
        background: #000435;
        color: #fff;
        border: 0;
        box-shadow: 0 4px 10px rgba(0, 4, 53, 0.18);
    }
    .my-events-waiting {
        background: #fff;
        color: #6b7280;
        border: 1px solid #d1d5db;
        cursor: default;
        box-shadow: none;
        font-weight: 600;
    }
</style>
<div class="my-events-list">
    @php $ticketShownForEvent = []; @endphp
    @forelse($registrations as $app)
        @php
            $event = $app->event;
            $isPackageRegistration = in_array((string) $app->apply_as, ['sponsor', 'exhibit'], true);
            $needsPayment = $app->status !== 'withdrawn' && ($app->payment_status ?? '') === 'unpaid' && (float) $app->amount > 0;
            $packageFeatures = $isPackageRegistration ? trim((string) optional($app->package)->features) : '';
            $ticketApp = $app->status === 'approved' ? $app->eventTicketApplication() : null;
            $eventKey = (int) ($app->event_id ?: 0);
            $hasTicket = $app->status === 'approved' && ($ticketApp || $app->canIssueTicket()) && empty($ticketShownForEvent[$eventKey]);
            if ($hasTicket && $eventKey > 0) {
                $ticketShownForEvent[$eventKey] = true;
            }
            $isWaiting = $app->status === 'pending' && (! $isPackageRegistration || $app->isPaidOrFree());
            $cardTone = '';
            if (in_array((string) $app->status, ['withdrawn', 'rejected'], true)) {
                $cardTone = '';
            } elseif ($needsPayment) {
                $cardTone = 'is-unpaid';
            } elseif ($isWaiting) {
                $cardTone = 'is-waiting';
            } elseif ($hasTicket || ($app->status === 'approved' && $app->isPaidOrFree())) {
                $cardTone = 'is-ticket';
            }
        @endphp
        <article class="my-events-box {{ $cardTone }}">
            <div class="my-events-details">
                <h2>{{ optional($event)->title ?: 'Event' }}</h2>
                @if($isPackageRegistration)
                    <div class="my-events-package-grid">
                        <div class="my-events-fields" style="grid-template-columns:1fr;">
                            @if($event)
                                <p class="text-sm text-gray-800 mb-1"><strong>Type:</strong> {{ $event->eventTypeLabel() }}</p>
                                @if($event->cpdCreditsLabel())
                                    <p class="text-sm text-gray-800 mb-1"><strong>CPD:</strong> {{ $event->cpdCreditsLabel() }}</p>
                                @endif
                                <p class="text-sm text-gray-800 mb-1"><strong>Date:</strong> {{ $event->listingDateLabel() }}</p>
                                <p class="text-sm text-gray-800 mb-1"><strong>Time:</strong> {{ $event->listingTimeLabel() }}</p>
                                @if(method_exists($event, 'participantsLabel') && $event->participantsLabel())
                                    <p class="text-sm text-gray-800 mb-1"><strong>Participants:</strong> {{ $event->participantsCount() }}</p>
                                @endif
                                @if($event->isPhysical())
                                    <p class="text-sm text-gray-800 mb-1"><strong>Venue:</strong> {{ $event->venueDisplayLabel() !== '' ? $event->venueDisplayLabel() : $event->locationLabel() }}</p>
                                @endif
                            @endif
                            <p class="text-sm text-gray-800 mb-1"><strong>Participation:</strong> {{ \App\Models\EventApplication::typeLabel($app->apply_as) }}@if(method_exists($app, 'specialTicketTypeId') && $app->specialTicketTypeId() > 0 && $app->ticketTypeLabel() !== '—') — {{ $app->ticketTypeLabel() }}@endif</p>
                            @if(optional($app->package)->name)
                                <p class="text-sm text-gray-800 mb-1"><strong>Package:</strong> {{ $app->package->name }}</p>
                            @endif
                            <p class="text-sm text-gray-800 mb-1"><strong>Status:</strong> {{ $app->status === 'withdrawn' ? 'Withdrawn' : ucfirst($app->status) }}</p>
                            <p class="text-sm text-gray-800 mb-1"><strong>Registration fee:</strong> {{ $app->feeLabel() }}</p>
                            <p class="text-sm text-gray-800 mb-1"><strong>Payment:</strong> {{ ucfirst($app->payment_status ?: 'pending') }}</p>
                            <p class="text-sm text-gray-800 mb-0 my-events-registered"><strong>Registered:</strong> {{ $app->registeredAtLabel() }}</p>
                        </div>
                        <div class="my-events-features">
                            <h3>Features</h3>
                            @if($packageFeatures !== '')
                                @include('events.public._package-features', ['features' => $packageFeatures])
                            @else
                                <p class="text-sm text-gray-500 mb-0">Package features will appear here.</p>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="my-events-fields">
                        @if($event)
                            <p class="text-sm text-gray-800 mb-1"><strong>Type:</strong> {{ $event->eventTypeLabel() }}</p>
                            @if($event->cpdCreditsLabel())
                                <p class="text-sm text-gray-800 mb-1"><strong>CPD:</strong> {{ $event->cpdCreditsLabel() }}</p>
                            @endif
                            <p class="text-sm text-gray-800 mb-1"><strong>Date:</strong> {{ $event->listingDateLabel() }}</p>
                            <p class="text-sm text-gray-800 mb-1"><strong>Time:</strong> {{ $event->listingTimeLabel() }}</p>
                            @if(method_exists($event, 'participantsLabel') && $event->participantsLabel())
                                <p class="text-sm text-gray-800 mb-1"><strong>Participants:</strong> {{ $event->participantsCount() }}</p>
                            @endif
                            @if($event->isPhysical())
                                <p class="text-sm text-gray-800 mb-1"><strong>Venue:</strong> {{ $event->venueDisplayLabel() !== '' ? $event->venueDisplayLabel() : $event->locationLabel() }}</p>
                            @endif
                            @include('events.public._attend-fee', ['feeEvent' => $event])
                        @endif
                        <p class="text-sm text-gray-800 mb-1"><strong>Participation:</strong> {{ \App\Models\EventApplication::typeLabel($app->apply_as) }}@if(method_exists($app, 'specialTicketTypeId') && $app->specialTicketTypeId() > 0 && $app->ticketTypeLabel() !== '—') — {{ $app->ticketTypeLabel() }}@endif</p>
                        @if(optional($app->package)->name)
                            <p class="text-sm text-gray-800 mb-1"><strong>Package:</strong> {{ $app->package->name }}</p>
                        @endif
                        <p class="text-sm text-gray-800 mb-1"><strong>Status:</strong> {{ $app->status === 'withdrawn' ? 'Withdrawn' : ucfirst($app->status) }}</p>
                        <p class="text-sm text-gray-800 mb-1"><strong>Registration fee:</strong> {{ $app->feeLabel() }}</p>
                        <p class="text-sm text-gray-800 mb-1"><strong>Payment:</strong> {{ ucfirst($app->payment_status ?: 'pending') }}</p>
                        <p class="text-sm text-gray-800 mb-0 my-events-registered"><strong>Registered:</strong> {{ $app->registeredAtLabel() }}</p>
                    </div>
                    @if($needsPayment)
                        <p class="mt-2 mb-0"><a href="{{ route('events.checkout.show', $app->id) }}" class="text-sm text-[#1c5fb8] underline">Pay now</a></p>
                    @endif
                @endif
            </div>
            <div class="my-events-actions">
                @if(optional($event)->slug)
                    <a href="{{ route('events.show', $event->slug) }}" class="my-events-view">View Event</a>
                @endif
                @if($isPackageRegistration && $needsPayment)
                    <a href="{{ route('events.checkout.show', $app->id) }}" class="my-events-pay">Pay now</a>
                @endif
                @if($hasTicket)
                    <a href="{{ route('events.tickets.show', optional($ticketApp)->id ?: $app->id) }}" class="my-events-ticket" target="_blank" rel="noopener">Ticket</a>
                @endif
                @php
                    $eventCert = null;
                    if ($eventKey > 0 && class_exists(\App\Models\EventCertificate::class)) {
                        try {
                            \App\Models\EventCertificate::ensureTable();
                            $eventCert = \App\Models\EventCertificate::query()
                                ->where('user_id', auth()->id())
                                ->where('event_id', $eventKey)
                                ->orderByDesc('id')
                                ->first();
                        } catch (\Throwable $e) {
                            $eventCert = null;
                        }
                    }
                @endphp
                @if($eventCert)
                    <a href="{{ route('events.certificates.download', $eventCert->id) }}" class="my-events-ticket">Certificate</a>
                @endif
                @if(! $hasTicket && $isWaiting)
                    <span class="my-events-waiting">Waiting for approval</span>
                @endif
                @if($event && $event->isPhysical() && $event->venueMapLink())
                    <a href="{{ $event->venueMapLink() }}" class="my-events-venue" target="_blank" rel="noopener">Venue location</a>
                @endif
                @if($showWithdraw && $app->status === 'pending')
                    <form method="POST" action="{{ route('events.applications.withdraw', $app->id) }}" onsubmit="return confirm('Withdraw this registration?');">
                        @csrf
                        <button class="text-red-600 underline bg-transparent border-0 p-0 cursor-pointer text-sm">Withdraw</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <p class="text-gray-500">{{ $emptyMessage }}</p>
    @endforelse
</div>
