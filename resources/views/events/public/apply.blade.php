@extends('layouts.app')
@section('title', $typeLabel . ' — ' . $event->title)
@section('content')
@auth
    @include('events.portal._nav')
@endauth
<div class="container mx-auto px-4 {{ auth()->check() ? 'pt-8' : 'pt-[100px]' }} pb-16" style="max-width:860px;">
    <div class="border border-gray-200 bg-white p-6 mb-6">
        <p class="text-sm uppercase tracking-wide text-crimson font-semibold mb-2">{{ $typeLabel }}</p>
        <h1 class="text-3xl font-bold text-[#000435] mb-3">{{ $event->title }}</h1>
        <p class="text-gray-700 mb-1"><strong>Type:</strong> {{ $event->eventTypeLabel() }}</p>
        <p class="text-gray-700 mb-1"><strong>Date:</strong> {{ $event->listingDateLabel() }}</p>
        <p class="text-gray-700 {{ $event->isPhysical() ? 'mb-1' : 'mb-4' }}"><strong>Time:</strong> {{ $event->listingTimeLabel() }}</p>
        @if($event->isPhysical())
            <p class="text-gray-700 mb-4"><strong>Venue:</strong> {{ $event->venueDisplayLabel() !== '' ? $event->venueDisplayLabel() : $event->locationLabel() }}</p>
        @endif

        @if(! in_array($type, ['sponsor', 'exhibit'], true))
            <div class="border border-[#000435]/10 bg-[#f7f8fc] p-4">
                <div class="text-sm text-gray-600">Registration fee</div>
                <div class="text-2xl font-bold text-[#000435]">{{ $feeLabel ?? 'Free' }}</div>
                @if(($fee['amount'] ?? 0) <= 0)
                    <p class="text-sm text-gray-500 mb-0 mt-1">Free registration. Confirmation email will show {{ strtoupper($fee['currency'] ?? 'AED') }} 0.00.</p>
                @else
                    <p class="text-sm text-gray-500 mb-0 mt-1">Payment is completed after you register.</p>
                @endif
            </div>
        @endif
    </div>

    @if(session('status'))
        <div class="mb-4 p-3 bg-blue-50 border border-blue-200 text-blue-900">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">
            <ul class="mb-0 pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @if($existing && in_array($existing->status, ['pending', 'approved'], true) && $existing->isPaidOrFree())
        <div class="border border-gray-200 bg-white p-5">
            <p class="mb-2">Your registration status: <strong>{{ ucfirst($existing->status) }}</strong></p>
            <p class="text-sm text-gray-600">Fee: {{ $existing->feeLabel() }} · Payment: {{ ucfirst($existing->payment_status) }}</p>
            <a href="{{ route('events.dashboard') }}" class="text-[#1c5fb8] underline text-sm">Back to dashboard</a>
        </div>
    @elseif(! $applicationsOpen)
        <div class="border border-amber-200 bg-amber-50 p-5 text-amber-900">Applications are closed for this event.</div>
    @else
        <form method="POST" action="{{ route('events.apply.store', [$event->slug, $type]) }}" class="border border-gray-200 bg-white p-5">
            @csrf
            @if(in_array($type, ['sponsor', 'exhibit'], true))
                <div class="mb-4">
                    <label class="block text-sm mb-2">Choose package *</label>
                    @forelse($packages as $pkg)
                        <label class="flex gap-3 border p-3 mb-2 cursor-pointer">
                            <input type="radio" name="event_package_id" value="{{ $pkg->id }}" required @checked((string) old('event_package_id') === (string) $pkg->id)>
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
                <button class="bg-[#000435] text-white px-5 py-2" @disabled(($packages ?? collect())->isEmpty())>Register</button>
            @else
                <button class="bg-[#000435] text-white px-5 py-2">Register</button>
            @endif
            <a href="{{ route('events.show', $event->slug) }}" class="ml-3 text-sm text-[#1c5fb8] underline">Cancel</a>
        </form>
    @endif
</div>
@endsection
