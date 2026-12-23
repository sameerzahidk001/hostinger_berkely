@php
    $registrations = $registrations ?? collect();
    $showWithdraw = $showWithdraw ?? false;
@endphp
<style>
    .my-events-list {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    .my-events-box {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 16px;
        border: 2px solid #c9a227;
        background: #fff;
        padding: 16px;
        border-radius: 16px;
        overflow: hidden;
    }
    .my-events-details {
        flex: 1 1 280px;
        min-width: 0;
    }
    .my-events-fields {
        display: grid;
        grid-template-columns: 1fr;
        gap: 4px 24px;
    }
    @media (min-width: 640px) {
        .my-events-fields {
            grid-template-columns: 1fr 1fr;
        }
    }
    .my-events-actions {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        justify-content: center;
        gap: 8px;
        flex: 0 0 auto;
    }
    .my-events-view,
    .my-events-ticket,
    .my-events-venue {
        display: inline-block;
        background: #000435;
        color: #fff;
        text-decoration: none;
        padding: 8px 16px;
        white-space: nowrap;
        text-align: center;
    }
    .my-events-ticket,
    .my-events-venue,
    .my-events-waiting {
        background: #fff;
        color: #000435;
        border: 1px solid #000435;
    }
    .my-events-waiting {
        color: #6b7280;
        border-color: #d1d5db;
        cursor: default;
    }
</style>
<div class="my-events-list">
    @forelse($registrations as $app)
        @php $event = $app->event; @endphp
        <article class="my-events-box">
            <div class="my-events-details">
                <h2 class="text-xl font-semibold text-[#000435] mb-2">{{ optional($event)->title ?: 'Event' }}</h2>
                <div class="my-events-fields">
                    @if($event)
                        <p class="text-sm text-gray-800 mb-1"><strong>Type:</strong> {{ $event->eventTypeLabel() }}</p>
                        @if($event->cpdCreditsLabel())
                            <p class="text-sm text-gray-800 mb-1"><strong>CPD:</strong> {{ $event->cpdCreditsLabel() }}</p>
                        @endif
                        <p class="text-sm text-gray-800 mb-1"><strong>Date:</strong> {{ $event->listingDateLabel() }}</p>
                        <p class="text-sm text-gray-800 mb-1"><strong>Time:</strong> {{ $event->listingTimeLabel() }}</p>
                        @if($event->isPhysical())
                            <p class="text-sm text-gray-800 mb-1"><strong>Venue:</strong> {{ $event->venueDisplayLabel() !== '' ? $event->venueDisplayLabel() : $event->locationLabel() }}</p>
                        @endif
                        <p class="text-sm text-gray-800 mb-1"><strong>Attendee Joining Fee:</strong> {{ $event->attendFeeLabel() }}</p>
                    @endif
                    <p class="text-sm text-gray-800 mb-1"><strong>Participation:</strong> {{ \App\Models\EventApplication::typeLabel($app->apply_as) }}</p>
                    @if(optional($app->package)->name)
                        <p class="text-sm text-gray-800 mb-1"><strong>Package:</strong> {{ $app->package->name }}</p>
                    @endif
                    <p class="text-sm text-gray-800 mb-1"><strong>Status:</strong> {{ $app->status === 'withdrawn' ? 'Withdrawn' : ucfirst($app->status) }}</p>
                    <p class="text-sm text-gray-800 mb-1"><strong>Registration fee:</strong> {{ $app->feeLabel() }}</p>
                    <p class="text-sm text-gray-800 mb-1"><strong>Payment:</strong> {{ ucfirst($app->payment_status ?: 'pending') }}</p>
                    <p class="text-sm text-gray-800 mb-0"><strong>Registered:</strong> {{ $app->registeredAtLabel() }}</p>
                </div>
                @if($app->status !== 'withdrawn' && ($app->payment_status ?? '') === 'unpaid' && (float) $app->amount > 0)
                    <p class="mt-2 mb-0"><a href="{{ route('events.checkout.show', $app->id) }}" class="text-sm text-[#1c5fb8] underline">Pay now</a></p>
                @endif
            </div>
            <div class="my-events-actions">
                @if(optional($event)->slug)
                    <a href="{{ route('events.show', $event->slug) }}" class="my-events-view">View Event</a>
                @endif
                @if($app->status === 'approved' && ($app->hasTicket() || $app->canIssueTicket()))
                    <a href="{{ route('events.tickets.show', $app->id) }}" class="my-events-ticket">Ticket</a>
                @elseif($app->status === 'pending')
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
        <p class="text-gray-500">No registered events yet.</p>
    @endforelse
</div>
