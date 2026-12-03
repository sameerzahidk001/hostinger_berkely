@extends('layouts.app')
@section('title', 'Events dashboard')
@section('content')
<div class="container mx-auto px-4 site-content-offset pb-16 max-w-5xl">
    @include('events.portal._nav')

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

    <div class="grid md:grid-cols-3 gap-4 mb-10">
        <a href="{{ route('events.profile.edit') }}" class="border border-gray-200 bg-white p-5 no-underline hover:shadow-md">
            <h2 class="text-lg font-semibold text-[#000435] mb-2">Update profile</h2>
            <p class="text-sm text-gray-600 mb-0">Events professional profile — job title, organisation, bio, credentials, topics, LinkedIn.</p>
        </a>
        <a href="{{ route('events.speakers.show', $user->id) }}" target="_blank" class="border border-gray-200 bg-white p-5 no-underline hover:shadow-md">
            <h2 class="text-lg font-semibold text-[#000435] mb-2">Public profile</h2>
            <p class="text-sm text-gray-600 mb-0">Detailed public page for speakers / event participants.</p>
        </a>
        <a href="{{ route('events.index') }}" class="border border-gray-200 bg-white p-5 no-underline hover:shadow-md">
            <h2 class="text-lg font-semibold text-[#000435] mb-2">Browse events</h2>
            <p class="text-sm text-gray-600 mb-0">Upcoming and past events with speakers and agenda.</p>
        </a>
    </div>

    @if(($myApplications ?? collect())->isNotEmpty())
        <section class="mb-10">
            <h2 class="text-xl font-semibold text-[#000435] mb-4">My applications</h2>
            <ul class="list-none m-0 p-0 divide-y border border-gray-200 bg-white">
                @foreach($myApplications as $app)
                    <li class="p-4 flex flex-col sm:flex-row sm:justify-between gap-3">
                        <div>
                            <div class="font-medium">{{ optional($app->event)->title ?: 'Event' }}</div>
                            <div class="text-sm text-gray-500">
                                {{ \App\Models\EventApplication::typeLabel($app->apply_as) }}
                                · {{ ucfirst($app->status) }}
                                · {{ $app->feeLabel() }}
                                · {{ ucfirst($app->payment_status ?: 'pending') }}
                            </div>
                            @if(($app->payment_status ?? '') === 'unpaid' && (float) $app->amount > 0)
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
                                <form method="POST" action="{{ route('events.applications.withdraw', $app->id) }}" onsubmit="return confirm('Withdraw this application?');">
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
        <div class="grid md:grid-cols-2 gap-4">
            @forelse($upcoming as $event)
                <a href="{{ route('events.show', $event->slug) }}" class="border border-gray-200 bg-white p-4 no-underline hover:shadow-md">
                    <div class="font-semibold text-[#000435]">{{ $event->title }}</div>
                    <div class="text-xs text-gray-500 mt-1">{{ $event->eventTypeLabel() }}</div>
                    <div class="text-sm text-[#1c5fb8] mt-1">{{ $event->dateRangeLabel() }}</div>
                    <div class="text-xs text-gray-500 mt-1">{{ $event->locationLabel() }}</div>
                    @php $opts = $event->enabledApplyOptions(); @endphp
                    @if($opts !== [])
                        <div class="text-xs text-[#000435] mt-2">Apply: {{ collect($opts)->keys()->map(fn ($k) => \App\Models\EventApplication::typeLabel($k))->implode(' · ') }}</div>
                    @endif
                </a>
            @empty
                <p class="text-gray-500">No upcoming published events.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
