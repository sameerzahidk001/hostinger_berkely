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
        body { font-family: DejaVu Sans, sans-serif; color: #000435; margin: 24px; }
        .pass { border: 2px solid #c9a227; padding: 18px 16px; text-align: center; }
        .kicker { margin: 0 0 8px; color: #b91c1c; font-size: 12px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; }
        h1 { margin: 0 0 8px; font-size: 20px; line-height: 1.25; }
        p { margin: 0 0 4px; font-size: 13px; line-height: 1.35; color: #374151; }
        .name { margin: 12px 0 4px; font-size: 18px; font-weight: 700; color: #000435; }
        .qr { margin: 14px 0 8px; }
        .note { font-size: 12px; color: #6b7280; }
    </style>
</head>
<body>
    <div class="pass">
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
                <img src="{{ $qrSrc }}" alt="Ticket QR" width="180" height="180">
            </div>
        @endif
        <p class="note">{{ optional($event)->isPhysical() ? 'Show this QR at the entrance.' : 'Show this ticket pass for event joining.' }}</p>
    </div>
</body>
</html>
