@extends('admin.layout.app')
@section('title', 'Event registrations')
@section('content')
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

    <div class="ibox">
        <div class="ibox-title"><h5>Filters</h5></div>
        <div class="ibox-content">
            <form method="GET" class="form-inline">
                <select name="event_id" class="form-control">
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
                <button class="btn btn-primary btn-sm" style="margin-left:8px;">Filter</button>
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
        <div class="ibox-content table-responsive">
            <table class="table table-bordered">
                <thead>
                <tr>
                    <th>ID</th><th>Event</th><th>Person</th><th>Type</th><th>Fee</th><th>Payment</th><th>Status</th><th>Ticket</th><th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($list as $row)
                    <tr>
                        <td>{{ $row->id }}</td>
                        <td>{{ optional($row->event)->title }}</td>
                        <td>{{ optional($row->user)->name }}<br><small>{{ optional($row->user)->email }}</small></td>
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
                        <td>{{ ucfirst($row->status) }}</td>
                        <td>
                            @if($row->hasTicket())
                                <code>{{ $row->ticket_code }}</code><br>
                                <a href="{{ $row->ticketVerifyUrl() }}" target="_blank" rel="noopener">Verify</a>
                            @elseif($row->canIssueTicket())
                                <form method="POST" action="{{ route('admin.events.registrations.ticket', $row->id) }}">
                                    @csrf
                                    <button class="btn btn-xs btn-primary">Issue ticket</button>
                                </form>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>@if(optional($row->event)->id)<a href="{{ route('admin.events.edit', $row->event->id) }}#applications">Open event</a>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted">No registrations.</td></tr>
                @endforelse
                </tbody>
            </table>
            {{ $list->links() }}
        </div>
    </div>
</div>
@endsection
