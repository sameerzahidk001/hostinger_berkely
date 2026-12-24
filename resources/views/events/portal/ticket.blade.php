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
        max-width: 36rem;
        margin: 0 auto;
        padding: 10px 12px 88px;
    }
    .event-ticket-pass {
        width: 4in;
        height: 6in;
        margin: 0 auto;
        box-sizing: border-box;
        border: 2px solid #c9a227;
        background: #fff;
        padding: 10px 12px 8px;
        text-align: center;
        overflow: hidden;
    }
    .event-ticket-badge {
        display: flex;
        justify-content: center;
        margin: 0 0 4px;
    }
    .event-ticket-badge img {
        width: auto;
        height: 52px;
        max-width: 140px;
        object-fit: contain;
    }
    .event-ticket-type {
        margin: 0 0 4px;
        color: #000435;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }
    .event-ticket-kicker {
        margin: 0 0 4px;
        color: #b91c1c;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }
    .event-ticket-title {
        margin: 0 0 4px;
        color: #000435;
        font-size: 14px;
        line-height: 1.2;
        font-weight: 700;
    }
    .event-ticket-meta,
    .event-ticket-line {
        margin: 0 0 2px;
        color: #374151;
        font-size: 11px;
        line-height: 1.25;
    }
    .event-ticket-name {
        margin: 6px 0 2px;
        color: #000435;
        font-size: 15px;
        font-weight: 700;
        line-height: 1.2;
    }
    .event-ticket-role,
    .event-ticket-company {
        margin: 0 0 2px;
        color: #4b5563;
        font-size: 11px;
        line-height: 1.25;
    }
    .event-ticket-qr {
        display: flex;
        justify-content: center;
        margin: 6px 0 4px;
    }
    .event-ticket-qr img {
        width: 118px;
        height: 118px;
    }
    .event-ticket-actions {
        display: flex;
        flex-wrap: nowrap;
        justify-content: center;
        align-items: center;
        gap: 8px;
        margin: 0 auto 12px;
        width: max-content;
        max-width: 100%;
    }
    .event-ticket-actions a,
    .event-ticket-actions button,
    .event-ticket-actions form {
        white-space: nowrap;
    }
    @media (max-width: 520px) {
        .event-ticket-wrap {
            max-width: 100%;
        }
        .event-ticket-pass {
            width: 100%;
            max-width: 4in;
            height: auto;
            min-height: 6in;
        }
        .event-ticket-actions {
            gap: 6px;
        }
        .event-ticket-actions a,
        .event-ticket-actions button {
            padding: 8px 10px;
            font-size: 12px;
        }
        .event-ticket-actions button {
            font-size: 12px;
        }
    }
</style>
<div class="event-ticket-wrap">
    <div class="event-ticket-actions print:hidden">
        <a href="{{ route('events.tickets.download', $application->id) }}" class="bg-crimson text-white px-4 py-2 no-underline">Print</a>
        <a href="{{ route('events.dashboard') }}" class="border border-crimson text-crimson px-4 py-2 no-underline">Back to dashboard</a>
        <form method="POST" action="{{ route('events.tickets.resend', $application->id) }}">
            @csrf
            <button class="bg-transparent border-0 text-[#1c5fb8] underline p-0 cursor-pointer">Email ticket again</button>
        </form>
    </div>
    <div class="event-ticket-pass" id="ticket-pass">
        @if(!empty($ticketBadgeUrl))
            <div class="event-ticket-badge">
                <img src="{{ $ticketBadgeUrl }}" alt="Ticket badge">
            </div>
        @endif
        <p class="event-ticket-type">Ticket type: {{ $ticketTypeName ?: '—' }}</p>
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
                <img src="{{ $qrUrl }}" alt="Ticket QR" width="118" height="118" style="border:1px solid #e5e7eb;">
            </div>
        @endif
        <p class="event-ticket-meta" style="margin:0;font-size:11px;color:#6b7280;">{{ optional($event)->isPhysical() ? 'Show this QR at the entrance.' : 'Show this ticket pass for event joining.' }}</p>
    </div>
</div>
@endsection
