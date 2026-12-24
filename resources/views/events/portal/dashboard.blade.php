@extends('layouts.app')
@section('title', 'Events dashboard')
@section('content')
@include('events.portal._nav')
<style>
    .events-dash-top {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
        margin-bottom: 40px;
        align-items: stretch;
    }
    .events-dash-stats {
        display: grid;
        grid-template-columns: 1fr;
        gap: 12px;
    }
    .events-dash-stat {
        border: 1px solid #e5e7eb;
        background: #fff;
        padding: 14px 12px;
        min-width: 0;
        display: flex;
        align-items: baseline;
        gap: 6px;
        white-space: nowrap;
    }
    .events-dash-stat-num {
        font-size: 22px;
        font-weight: 700;
        color: #000435;
        line-height: 1.2;
    }
    .events-dash-stat-label {
        font-size: 13px;
        line-height: 1.3;
        color: #4b5563;
    }
    .events-dash-card {
        max-width: 540px;
        width: 100%;
        margin-left: 0;
    }
    @media (min-width: 640px) {
        .events-dash-stats {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 960px) {
        .events-dash-top {
            grid-template-columns: minmax(320px, 540px) minmax(0, 1fr);
        }
        .events-dash-stats {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (max-width: 959px) {
        .events-dash-stat {
            white-space: normal;
        }
    }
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
    <h1 class="text-3xl font-bold text-[#000435] mb-8">Events workspace</h1>

    @if(session('status') || session('success'))
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('status') ?: session('success') }}</div>
    @endif

    <div class="events-dash-top">
        <div class="events-dash-card">
            @include('events.portal._membership-card', ['user' => $user])
        </div>
        <div class="events-dash-stats">
            <div class="events-dash-stat">
                <span class="events-dash-stat-num">{{ (int) ($stats['attend'] ?? 0) }}</span>
                <span class="events-dash-stat-label">: Registered as attendee</span>
            </div>
            <div class="events-dash-stat">
                <span class="events-dash-stat-num">{{ (int) ($stats['speak'] ?? 0) }}</span>
                <span class="events-dash-stat-label">: Registered as speaker</span>
            </div>
            <div class="events-dash-stat">
                <span class="events-dash-stat-num">{{ (int) ($stats['sponsor'] ?? 0) }}</span>
                <span class="events-dash-stat-label">: Registered as sponsor</span>
            </div>
            <div class="events-dash-stat">
                <span class="events-dash-stat-num">{{ (int) ($stats['exhibit'] ?? 0) }}</span>
                <span class="events-dash-stat-label">: Registered as exhibitor</span>
            </div>
            <div class="events-dash-stat">
                <span class="events-dash-stat-num">{{ (int) ($stats['award'] ?? 0) }}</span>
                <span class="events-dash-stat-label">: Registered award nominations</span>
            </div>
        </div>
    </div>

    @if(($myApplications ?? collect())->isNotEmpty())
        <section class="mb-10">
            <h2 class="text-xl font-semibold text-[#000435] mb-4">My Registrations</h2>
            @include('events.portal._registration-boxes', ['registrations' => $myApplications, 'showWithdraw' => true])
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
