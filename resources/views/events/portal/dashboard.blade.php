@extends('layouts.app')
@section('title', 'Events dashboard')
@section('content')
@include('events.portal._nav')
<style>
    .events-four-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
    }
    @media (min-width: 640px) {
        .events-four-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 1024px) {
        .events-four-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
</style>
<div class="container mx-auto px-4 pb-16" style="padding-top:24px;max-width:1280px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">Events workspace</h1>
    <p class="text-gray-600 mb-8">
        {{ $user->name }}
        @if(!empty($roleLabels))
            <span class="text-sm text-gray-500">· {{ implode(', ', $roleLabels) }}</span>
        @endif
    </p>

    @if(session('status') || session('success'))
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('status') ?: session('success') }}</div>
    @endif

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-10">
        <div class="border border-gray-200 bg-white p-5">
            <div class="text-3xl font-bold text-[#000435]">{{ (int) ($stats['attend'] ?? 0) }}</div>
            <div class="text-sm text-gray-600 mt-1">Registered as attendee</div>
        </div>
        <div class="border border-gray-200 bg-white p-5">
            <div class="text-3xl font-bold text-[#000435]">{{ (int) ($stats['speak'] ?? 0) }}</div>
            <div class="text-sm text-gray-600 mt-1">Registered as speaker</div>
        </div>
        <div class="border border-gray-200 bg-white p-5">
            <div class="text-3xl font-bold text-[#000435]">{{ (int) ($stats['sponsor'] ?? 0) }}</div>
            <div class="text-sm text-gray-600 mt-1">Registered as sponsor</div>
        </div>
        <div class="border border-gray-200 bg-white p-5">
            <div class="text-3xl font-bold text-[#000435]">{{ (int) ($stats['exhibit'] ?? 0) }}</div>
            <div class="text-sm text-gray-600 mt-1">Registered as exhibitor</div>
        </div>
    </div>

    @if(($myApplications ?? collect())->isNotEmpty())
        <section class="mb-10">
            <h2 class="text-xl font-semibold text-[#000435] mb-4">My Registrations</h2>
            <ul class="list-none m-0 p-0 divide-y border border-gray-200 bg-white">
                @foreach($myApplications as $app)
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
                            @if($app->status === 'pending')
                                <form method="POST" action="{{ route('events.applications.withdraw', $app->id) }}" onsubmit="return confirm('Withdraw this registration?');">
                                    @csrf
                                    <button class="text-red-600 underline bg-transparent border-0 p-0 cursor-pointer">Withdraw</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if($mySpeakerSlots->isNotEmpty())
        <section class="mb-10">
            <h2 class="text-xl font-semibold text-[#000435] mb-4">My speaker appearances</h2>
            <ul class="list-none m-0 p-0 divide-y border border-gray-200 bg-white">
                @foreach($mySpeakerSlots as $slot)
                    <li class="p-4 flex justify-between gap-3">
                        <div>
                            <div class="font-medium">{{ optional($slot->event)->title ?: 'Event' }}</div>
                            <div class="text-sm text-gray-500">{{ $slot->job_title }} {{ $slot->organisation ? '· '.$slot->organisation : '' }}</div>
                        </div>
                        @if(optional($slot->event)->slug)
                            <a href="{{ route('events.show', $slot->event->slug) }}" class="text-[#1c5fb8] text-sm underline">View</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section>
        <h2 class="text-xl font-semibold text-[#000435] mb-4">Upcoming events</h2>
        <div class="events-four-grid">
            @forelse($upcoming as $event)
                @include('events.public._event-card', ['event' => $event])
            @empty
                <p class="text-gray-500">No upcoming published events.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
