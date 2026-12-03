@extends('layouts.app')
@section('title', 'Ticket verification')
@section('content')
<div class="container mx-auto px-4 site-content-offset pb-16 max-w-lg">
    <h1 class="text-3xl font-bold text-crimson mb-4">Ticket verification</h1>
    <p class="text-sm text-gray-500 mb-4">Code: <strong>{{ $code }}</strong></p>
    @if($valid && $application)
        <div class="border border-green-300 bg-green-50 p-5 mb-4">
            <p class="text-green-800 font-semibold text-lg mb-2">Valid ticket</p>
            <p class="mb-1"><strong>Attendee:</strong> {{ optional($application->user)->name }}</p>
            <p class="mb-1"><strong>Email:</strong> {{ optional($application->user)->email }}</p>
            <p class="mb-1"><strong>Event:</strong> {{ optional($application->event)->title }}</p>
            <p class="mb-0"><strong>Payment:</strong> {{ ucfirst($application->payment_status) }}</p>
        </div>
    @else
        <div class="border border-red-300 bg-red-50 p-5 mb-4">
            <p class="text-red-800 font-semibold text-lg mb-0">Invalid or inactive ticket</p>
        </div>
    @endif
    <a href="{{ route('events.index') }}" class="text-[#1c5fb8] underline">← Events</a>
</div>
@endsection
