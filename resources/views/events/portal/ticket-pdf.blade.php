@php
    $event = $application->event;
    $user = $application->user;
    $designation = trim((string) ($application->job_title ?: optional($user)->eventProfile('job_title', '')));
    $company = trim((string) ($application->organisation ?: optional($user)->eventProfile('organisation', '')));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Ticket {{ $application->ticket_code }}</title>
    <style>
        @page { margin: 8px; }
        body { font-family: DejaVu Sans, sans-serif; color: #000435; margin: 0; }
        .pass { border: 2px solid #c9a227; padding: 10px 10px 8px; text-align: center; height: 400px; }
        .badge { margin: 0 0 4px; }
        .badge img { height: 42px; width: auto; }
        .type { margin: 0 0 4px; font-size: 10px; font-weight: 700; letter-spacing: 0.04em; text-transform: uppercase; color: #000435; }
        .kicker { margin: 0 0 4px; color: #b91c1c; font-size: 9px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; }
        h1 { margin: 0 0 4px; font-size: 13px; line-height: 1.2; }
        p { margin: 0 0 2px; font-size: 10px; line-height: 1.25; color: #374151; }
        .name { margin: 6px 0 2px; font-size: 14px; font-weight: 700; color: #000435; }
        .qr { margin: 6px 0 4px; }
        .note { font-size: 9px; color: #6b7280; }
    </style>
</head>
<body>
    <div class="pass">
        @if(!empty($badgeSrc))
            <div class="badge">
                <img src="{{ $badgeSrc }}" alt="Ticket badge" height="42">
            </div>
        @endif
        <p class="type">Ticket type: {{ $ticketTypeName ?: '—' }}</p>
        <p class="kicker">Berkeley Events · Ticket pass</p>
        <h1>{{ optional($event)->title ?: 'Event' }}</h1>
        @if($event)
            <p>{{ $event->eventTypeLabel() }}</p>
            @if($event->isPhysical())
                @if(trim((string) ($event->venue ?? '')) !== '')
                    <p><strong>Venue:</strong> {{ $event->venue }}</p>
                @endif
                @if($event->cityCountryLabel() !== '—' && $event->cityCountryLabel() !== 'Online')
                    <p><strong>Location:</strong> {{ $event->cityCountryLabel() }}</p>
                @elseif($event->venueDisplayLabel() !== '')
                    <p><strong>Location:</strong> {{ $event->venueDisplayLabel() }}</p>
                @endif
            @endif
            <p>{{ $event->listingDateLabel() }} · {{ $event->listingTimeLabel() }}</p>
        @endif
        <p class="name">{{ optional($user)->name ?: '—' }}</p>
        @if($designation !== '')
            <p>{{ $designation }}</p>
        @endif
        @if($company !== '')
            <p>{{ $company }}</p>
        @endif
        <p><strong>Email:</strong> {{ optional($user)->email ?: '—' }}</p>
        <p><strong>Ticket code:</strong> {{ $application->ticket_code }}</p>
        @if($qrSrc)
            <div class="qr">
                <img src="{{ $qrSrc }}" alt="Ticket QR" width="108" height="108">
            </div>
        @endif
        <p class="note">{{ optional($event)->isPhysical() ? 'Show this QR at the entrance.' : 'Show this ticket pass for event joining.' }}</p>
    </div>
</body>
</html>
