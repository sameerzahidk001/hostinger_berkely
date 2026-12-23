@extends('layouts.app')
@section('title', 'My Events')
@section('content')
@include('events.portal._nav')
<div class="container mx-auto px-4 pb-16" style="padding-top:24px;max-width:1280px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">My Events</h1>
    <p class="text-gray-600 mb-8">Registered events for any participation.</p>

    @if(session('status') || session('success'))
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('status') ?: session('success') }}</div>
    @endif

    <ul class="list-none m-0 p-0 divide-y border border-gray-200 bg-white">
        @forelse($registrations as $app)
            <li class="p-4 flex flex-col sm:flex-row sm:justify-between gap-3">
                <div>
                    <div class="font-medium">{{ optional($app->event)->title ?: 'Event' }}</div>
                    <div class="text-sm text-gray-500">
                        {{ \App\Models\EventApplication::typeLabel($app->apply_as) }}
                        · {{ $app->status === 'withdrawn' ? 'Withdrawn' : ucfirst($app->status) }}
                        · {{ $app->feeLabel() }}
                        · {{ ucfirst($app->payment_status ?: 'pending') }}
                    </div>
                    @if($app->status !== 'withdrawn' && ($app->payment_status ?? '') === 'unpaid' && (float) $app->amount > 0)
                        <a href="{{ route('events.checkout.show', $app->id) }}" class="text-xs text-[#1c5fb8] underline">Pay now</a>
                    @endif
                </div>
                <div class="flex gap-3 items-center text-sm">
                    @if(optional($app->event)->slug)
                        <a href="{{ route('events.show', $app->event->slug) }}" class="text-[#1c5fb8] underline">Event</a>
                    @endif
                    @if($app->hasTicket() || $app->canIssueTicket())
                        <a href="{{ route('events.tickets.show', $app->id) }}" class="text-crimson underline">Ticket</a>
                    @endif
                </div>
            </li>
        @empty
            <li class="p-4 text-gray-500">No registered events yet.</li>
        @endforelse
    </ul>
</div>
@endsection
