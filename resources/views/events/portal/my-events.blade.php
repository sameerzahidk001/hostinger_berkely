@extends('layouts.app')
@section('title', 'My Events')
@section('content')
@include('events.portal._nav')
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
    }
    .my-events-details {
        flex: 1 1 280px;
        min-width: 0;
    }
    .my-events-actions {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        justify-content: center;
        gap: 8px;
        flex: 0 0 auto;
    }
    .my-events-view {
        display: inline-block;
        background: #000435;
        color: #fff;
        text-decoration: none;
        padding: 8px 16px;
        white-space: nowrap;
    }
</style>
<div class="container mx-auto px-4 pb-16" style="padding-top:24px;max-width:1280px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">My Events</h1>
    <p class="text-gray-600 mb-8">Registered events for any participation.</p>

    @if(session('status') || session('success'))
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('status') ?: session('success') }}</div>
    @endif

    <div class="my-events-list">
        @forelse($registrations as $app)
            @php $event = $app->event; @endphp
            <article class="my-events-box">
                <div class="my-events-details">
                    <h2 class="text-xl font-semibold text-[#000435] mb-2">{{ optional($event)->title ?: 'Event' }}</h2>
                    @if($event)
                        <p class="text-sm text-gray-800 mb-1"><strong>Type:</strong> {{ $event->eventTypeLabel() }}</p>
                        @if($event->cpdCreditsLabel())
                            <p class="text-sm text-gray-800 mb-1"><strong>CPD:</strong> {{ $event->cpdCreditsLabel() }}</p>
                        @endif
                        <p class="text-sm text-gray-800 mb-1"><strong>Date:</strong> {{ $event->listingDateLabel() }}</p>
                        <p class="text-sm text-gray-800 mb-1"><strong>Time:</strong> {{ $event->listingTimeLabel() }}</p>
                        <p class="text-sm text-gray-800 mb-1"><strong>Venue:</strong> {{ $event->isPhysical() && $event->venueDisplayLabel() !== '' ? $event->venueDisplayLabel() : $event->locationLabel() }}</p>
                        <p class="text-sm text-gray-800 mb-1"><strong>Joining fee:</strong> {{ $event->attendFeeLabel() }}</p>
                    @endif
                    <p class="text-sm text-gray-800 mb-1"><strong>Participation:</strong> {{ \App\Models\EventApplication::typeLabel($app->apply_as) }}</p>
                    @if(optional($app->package)->name)
                        <p class="text-sm text-gray-800 mb-1"><strong>Package:</strong> {{ $app->package->name }}</p>
                    @endif
                    <p class="text-sm text-gray-800 mb-1"><strong>Status:</strong> {{ $app->status === 'withdrawn' ? 'Withdrawn' : ucfirst($app->status) }}</p>
                    <p class="text-sm text-gray-800 mb-1"><strong>Registration fee:</strong> {{ $app->feeLabel() }}</p>
                    <p class="text-sm text-gray-800 mb-1"><strong>Payment:</strong> {{ ucfirst($app->payment_status ?: 'pending') }}</p>
                    <p class="text-sm text-gray-800 mb-0"><strong>Registered:</strong> {{ $app->registeredAtLabel() }}</p>
                    @if($app->status !== 'withdrawn' && ($app->payment_status ?? '') === 'unpaid' && (float) $app->amount > 0)
                        <p class="mt-2 mb-0"><a href="{{ route('events.checkout.show', $app->id) }}" class="text-sm text-[#1c5fb8] underline">Pay now</a></p>
                    @endif
                </div>
                <div class="my-events-actions">
                    @if(optional($event)->slug)
                        <a href="{{ route('events.show', $event->slug) }}" class="my-events-view">View Event</a>
                    @endif
                    @if($app->hasTicket() || $app->canIssueTicket())
                        <a href="{{ route('events.tickets.show', $app->id) }}" class="text-crimson underline text-sm">Ticket</a>
                    @endif
                </div>
            </article>
        @empty
            <p class="text-gray-500">No registered events yet.</p>
        @endforelse
    </div>
</div>
@endsection
