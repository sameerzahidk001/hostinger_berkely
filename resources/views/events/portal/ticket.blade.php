@extends('layouts.app')
@section('title', 'Event ticket')
@section('content')
@php
    $event = $application->event;
    $user = $application->user;
@endphp
@include('events.portal._nav')
<div class="container mx-auto px-4 pb-16 max-w-xl" style="padding-top:24px;">
    <div class="border border-gray-200 bg-white p-6 print:border-0" id="ticket-pass">
        <p class="text-xs uppercase tracking-wide text-crimson font-semibold mb-2">Berkeley Events · Ticket pass</p>
        <h1 class="text-2xl font-bold text-[#000435] mb-1">{{ $event->title ?? 'Event' }}</h1>
        @if($event)
            <p class="text-gray-600 mb-4">{{ $event->listingDateLabel() }} · {{ $event->listingTimeLabel() }}</p>
            @if($event->isPhysical() && $event->venueDisplayLabel() !== '')
                <p class="text-gray-700 mb-4"><strong>Venue:</strong> {{ $event->venueDisplayLabel() }}</p>
            @endif
        @endif
        <p class="mb-1"><strong>Name:</strong> {{ $user->name ?? '—' }}</p>
        <p class="mb-1"><strong>Email:</strong> {{ $user->email ?? '—' }}</p>
        <p class="mb-4"><strong>Ticket code:</strong> {{ $application->ticket_code }}</p>
        @if($qrUrl)
            <div class="flex justify-center my-6">
                <img src="{{ $qrUrl }}" alt="Ticket QR" width="220" height="220" class="border border-gray-200">
            </div>
        @endif
        <p class="text-sm text-gray-500 text-center mb-0">{{ optional($event)->isPhysical() ? 'Show this QR at the entrance.' : 'Show this ticket pass for event joining.' }}</p>
    </div>
    <div class="mt-4 flex flex-wrap gap-3 print:hidden">
        <button type="button" onclick="window.print()" class="bg-crimson text-white px-4 py-2 border-0 cursor-pointer">Print</button>
        <a href="{{ route('events.dashboard') }}" class="border border-crimson text-crimson px-4 py-2 no-underline">Back to dashboard</a>
        <form method="POST" action="{{ route('events.tickets.resend', $application->id) }}">
            @csrf
            <button class="bg-transparent border-0 text-[#1c5fb8] underline p-0 cursor-pointer">Email ticket again</button>
        </form>
    </div>
</div>
@endsection
