@extends('admin.layout.app')
@section('title', 'Event registrations')
@section('content')
@php
    $sort = $sort ?? 'id';
    $dir = $dir ?? 'desc';
    $search = $search ?? '';
    $sortUrl = function (string $column) use ($eventId, $type, $payment, $search, $sort, $dir) {
        $nextDir = ($sort === $column && $dir === 'asc') ? 'desc' : 'asc';
        return route('admin.events.registrations', array_filter([
            'event_id' => $eventId,
            'type' => $type,
            'payment' => $payment,
            'q' => $search,
            'sort' => $column,
            'dir' => $nextDir,
        ], fn ($value) => $value !== null && $value !== ''));
    };
    $exportUrl = route('admin.events.registrations.export', array_filter([
        'event_id' => $eventId,
        'type' => $type,
        'payment' => $payment,
        'q' => $search,
        'sort' => $sort,
        'dir' => $dir,
    ], fn ($value) => $value !== null && $value !== ''));
@endphp
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Event registrations</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.index') }}">Events</a></li>
            <li class="active"><strong>Registrations</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('fail'))<div class="alert alert-danger">{{ session('fail') }}</div>@endif

    <div class="ibox">
        <div class="ibox-title"><h5>Filters</h5></div>
        <div class="ibox-content">
            <form method="GET" class="form-inline">
                <input type="search" name="q" class="form-control" placeholder="Search member, phone, event" value="{{ $search }}" style="min-width:220px;">
                <select name="event_id" class="form-control" style="margin-left:8px;">
                    <option value="">All events</option>
                    @foreach($events as $ev)
                        <option value="{{ $ev->id }}" @selected((string)$eventId === (string)$ev->id)>{{ $ev->title }}</option>
                    @endforeach
                </select>
                <select name="type" class="form-control" style="margin-left:8px;">
                    <option value="">All types</option>
                    @foreach(\App\Models\EventApplication::TYPES as $t)
                        <option value="{{ $t }}" @selected($type===$t)>{{ \App\Models\EventApplication::typeLabel($t) }}</option>
                    @endforeach
                </select>
                <select name="payment" class="form-control" style="margin-left:8px;">
                    <option value="">All payments</option>
                    @foreach(\App\Models\EventApplication::PAYMENT_STATUSES as $p)
                        <option value="{{ $p }}" @selected($payment===$p)>{{ ucfirst($p) }}</option>
                    @endforeach
                </select>
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="dir" value="{{ $dir }}">
                <button class="btn btn-primary btn-sm" style="margin-left:8px;">Search</button>
                <a href="{{ $exportUrl }}" class="btn btn-white btn-sm" style="margin-left:8px;">Export</a>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="ibox"><div class="ibox-title"><h5>By type</h5></div><div class="ibox-content">
                <ul class="list-unstyled mb-0">
                    @foreach(\App\Models\EventApplication::TYPES as $t)
                        <li>{{ \App\Models\EventApplication::typeLabel($t) }}: <strong>{{ (int) ($byType[$t] ?? 0) }}</strong></li>
                    @endforeach
                </ul>
            </div></div>
        </div>
        <div class="col-md-6">
            <div class="ibox"><div class="ibox-title"><h5>By payment</h5></div><div class="ibox-content">
                <ul class="list-unstyled mb-0">
                    @foreach(\App\Models\EventApplication::PAYMENT_STATUSES as $p)
                        <li>{{ ucfirst($p) }}: <strong>{{ (int) ($byPayment[$p] ?? 0) }}</strong></li>
                    @endforeach
                </ul>
            </div></div>
        </div>
    </div>

    <div class="ibox">
        <div class="ibox-title"><h5>Per event summary</h5></div>
        <div class="ibox-content table-responsive">
            <table class="table table-bordered table-condensed">
                <thead>
                <tr>
                    <th>Event</th><th>Attend</th><th>Speak</th><th>Sponsor</th><th>Exhibit</th><th>Award</th>
                    <th>Paid</th><th>Unpaid</th><th>Free</th>
                </tr>
                </thead>
                <tbody>
                @foreach($perEvent as $ev)
                    <tr>
                        <td><a href="{{ route('admin.events.registrations', ['event_id' => $ev->id]) }}">{{ $ev->title }}</a></td>
                        <td>{{ $ev->attend_count }}</td>
                        <td>{{ $ev->speak_count }}</td>
                        <td>{{ $ev->sponsor_count }}</td>
                        <td>{{ $ev->exhibit_count }}</td>
                        <td>{{ $ev->award_count }}</td>
                        <td>{{ $ev->paid_count }}</td>
                        <td>{{ $ev->unpaid_count }}</td>
                        <td>{{ $ev->free_count }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="ibox">
        <div class="ibox-title"><h5>Registration list</h5></div>
        <div class="ibox-content">
            <p class="text-muted">Ticket process: a member registers to attend, payment is free or paid, admin approves the registration, then a ticket code and QR pass are issued. The member opens the ticket from My Events or My Registrations. Sponsor, speaker, and exhibitor registrations do not use an attend ticket.</p>
            <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                <tr>
                    <th><a href="{{ $sortUrl('id') }}">ID</a></th>
                    <th><a href="{{ $sortUrl('event') }}">Event</a></th>
                    <th><a href="{{ $sortUrl('member') }}">Member Name</a></th>
                    <th><a href="{{ $sortUrl('phone') }}">Phone</a></th>
                    <th>Member type</th>
                    <th><a href="{{ $sortUrl('type') }}">Type</a></th>
                    <th><a href="{{ $sortUrl('fee') }}">Fee</a></th>
                    <th><a href="{{ $sortUrl('payment') }}">Payment</a></th>
                    <th><a href="{{ $sortUrl('status') }}">Status</a></th>
                    <th><a href="{{ $sortUrl('registered') }}">Registration date time</a></th>
                    <th>Ticket</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($list as $row)
                    <tr>
                        <td>{{ $row->id }}</td>
                        <td>{{ optional($row->event)->title }}</td>
                        <td>{{ optional($row->user)->name }}<br><small>{{ optional($row->user)->email }}</small></td>
                        <td>{{ optional($row->user)->mobile_number ?: '—' }}</td>
                        <td>{{ $row->memberTypeLabel() }}</td>
                        <td>{{ \App\Models\EventApplication::typeLabel($row->apply_as) }}
                            @if(optional($row->package)->name)<br><small>{{ $row->package->name }}</small>@endif
                        </td>
                        <td>{{ $row->feeLabel() }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.events.registrations.payment', $row->id) }}" class="form-inline">
                                @csrf @method('PUT')
                                <select name="payment_status" class="form-control input-sm" onchange="this.form.submit()">
                                    @foreach(\App\Models\EventApplication::PAYMENT_STATUSES as $p)
                                        <option value="{{ $p }}" @selected(($row->payment_status ?: 'pending')===$p)>{{ ucfirst($p) }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td>{{ $row->status === 'withdrawn' ? 'Withdrawn' : ucfirst($row->status) }}</td>
                        <td>{{ $row->registeredAtLabel() }}</td>
                        <td>
                            @if($row->hasTicket())
                                <code>{{ $row->ticket_code }}</code><br>
                                <a href="{{ $row->ticketVerifyUrl() }}" target="_blank" rel="noopener">Verify</a>
                            @elseif($row->canIssueTicket())
                                <form method="POST" action="{{ route('admin.events.registrations.ticket', $row->id) }}">
                                    @csrf
                                    <button class="btn btn-xs btn-primary">Issue ticket</button>
                                </form>
                            @elseif($row->apply_as !== 'attend')
                                <span class="text-muted">Not required</span>
                            @elseif($row->status !== 'approved')
                                <span class="text-muted">Waiting for approval</span>
                            @elseif(! $row->isPaidOrFree())
                                <span class="text-muted">Waiting for payment</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>@if(optional($row->event)->id)<a href="{{ route('admin.events.registrations', ['event_id' => $row->event->id]) }}">Open event</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="12" class="text-center text-muted">No registrations.</td></tr>
                @endforelse
                </tbody>
            </table>
            {{ $list->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
