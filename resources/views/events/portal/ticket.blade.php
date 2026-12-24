@extends('layouts.app')
@section('title', 'Event ticket')
@section('content')
@php
    $event = $application->event;
    $user = $application->user;
    $designation = trim((string) ($application->job_title ?: optional($user)->eventProfile('job_title', '')));
    $company = trim((string) ($application->organisation ?: optional($user)->eventProfile('organisation', '')));
@endphp
@include('events.portal._nav')
<style>
    .event-ticket-wrap {
        max-width: 520px;
        margin: 0 auto;
        padding: 10px 12px 88px;
    }
    .event-ticket-pass {
        border: 2px solid #c9a227;
        background: #fff;
        padding: 12px 14px 10px;
        text-align: center;
    }
    .event-ticket-kicker {
        margin: 0 0 4px;
        color: #b91c1c;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }
    .event-ticket-title {
        margin: 0 0 4px;
        color: #000435;
        font-size: 16px;
        line-height: 1.2;
        font-weight: 700;
    }
    .event-ticket-meta,
    .event-ticket-line {
        margin: 0 0 2px;
        color: #374151;
        font-size: 13px;
        line-height: 1.3;
    }
    .event-ticket-name {
        margin: 8px 0 2px;
        color: #000435;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.2;
    }
    .event-ticket-role,
    .event-ticket-company {
        margin: 0 0 2px;
        color: #4b5563;
        font-size: 13px;
        line-height: 1.3;
    }
    .event-ticket-qr {
        display: flex;
        justify-content: center;
        margin: 8px 0 6px;
    }
    .event-ticket-qr img {
        width: 148px;
        height: 148px;
    }
    .event-ticket-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 8px;
        margin-top: 8px;
    }
    @media (min-width: 768px) {
        .event-ticket-wrap {
            padding-top: 14px;
            padding-bottom: 72px;
        }
        .event-ticket-title {
            font-size: 18px;
        }
        .event-ticket-qr img {
            width: 168px;
            height: 168px;
        }
    }
</style>
<div class="event-ticket-wrap">
    <div class="event-ticket-pass" id="ticket-pass">
        <p class="event-ticket-kicker">Berkeley Events · Ticket pass</p>
        <h1 class="event-ticket-title">{{ $event->title ?? 'Event' }}</h1>
        @if($event)
            <p class="event-ticket-meta">{{ $event->eventTypeLabel() }}</p>
            @if($event->isPhysical())
                @if(trim((string) ($event->venue ?? '')) !== '')
                    <p class="event-ticket-line"><strong>Venue:</strong> {{ $event->venue }}</p>
                @endif
                @if($event->cityCountryLabel() !== '—' && $event->cityCountryLabel() !== 'Online')
                    <p class="event-ticket-line"><strong>Location:</strong> {{ $event->cityCountryLabel() }}</p>
                @elseif($event->venueDisplayLabel() !== '')
                    <p class="event-ticket-line"><strong>Location:</strong> {{ $event->venueDisplayLabel() }}</p>
                @endif
            @endif
            <p class="event-ticket-meta">{{ $event->listingDateLabel() }} · {{ $event->listingTimeLabel() }}</p>
        @endif
        <p class="event-ticket-name">{{ $user->name ?? '—' }}</p>
        @if($designation !== '')
            <p class="event-ticket-role">{{ $designation }}</p>
        @endif
        @if($company !== '')
            <p class="event-ticket-company">{{ $company }}</p>
        @endif
        <p class="event-ticket-line"><strong>Email:</strong> {{ $user->email ?? '—' }}</p>
        <p class="event-ticket-line"><strong>Ticket code:</strong> {{ $application->ticket_code }}</p>
        @if($qrUrl)
            <div class="event-ticket-qr">
                <img src="{{ $qrUrl }}" alt="Ticket QR" width="168" height="168" style="border:1px solid #e5e7eb;">
            </div>
        @endif
        <p class="event-ticket-meta" style="margin:0;font-size:12px;color:#6b7280;">{{ optional($event)->isPhysical() ? 'Show this QR at the entrance.' : 'Show this ticket pass for event joining.' }}</p>
    </div>
    <div class="event-ticket-actions print:hidden">
        <a href="{{ route('events.tickets.download', $application->id) }}" class="bg-crimson text-white px-4 py-2 no-underline">Print</a>
        <a href="{{ route('events.dashboard') }}" class="border border-crimson text-crimson px-4 py-2 no-underline">Back to dashboard</a>
        <form method="POST" action="{{ route('events.tickets.resend', $application->id) }}">
            @csrf
            <button class="bg-transparent border-0 text-[#1c5fb8] underline p-0 cursor-pointer">Email ticket again</button>
        </form>
    </div>
</div>
@endsection
