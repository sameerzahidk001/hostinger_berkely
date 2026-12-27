@extends('admin.layout.app')
@section('title', 'Event registrations')
@section('content')
@php
    $tab = $tab ?? 'registrations';
    $sort = $sort ?? 'registered';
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
    $exportQuery = array_filter([
        'event_id' => $eventId,
        'type' => $type,
        'payment' => $payment,
        'q' => $search,
        'sort' => $sort,
        'dir' => $dir,
    ], fn ($value) => $value !== null && $value !== '');
    $exportExcelUrl = route('admin.events.registrations.export', $exportQuery + ['format' => 'excel']);
    $exportPdfUrl = route('admin.events.registrations.export', $exportQuery + ['format' => 'pdf']);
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

    <ul class="nav nav-tabs" style="margin-bottom:16px;">
        <li class="{{ $tab === 'registrations' ? 'active' : '' }}"><a href="{{ route('admin.events.registrations') }}">Registrations</a></li>
        <li class="{{ $tab === 'events' ? 'active' : '' }}"><a href="{{ route('admin.events.registrations', ['tab' => 'events']) }}">All events</a></li>
    </ul>

    @if($tab === 'events')
        @php
            $whenFilter = $whenFilter ?? '';
            $kindFilter = $kindFilter ?? '';
            $statusFilter = $statusFilter ?? '';
        @endphp
        <div class="ibox">
            <div class="ibox-title"><h5>Filters</h5></div>
            <div class="ibox-content">
                <form method="GET" action="{{ route('admin.events.registrations') }}" class="form-inline">
                    <input type="hidden" name="tab" value="events">
                    <input type="search" name="q" class="form-control" placeholder="Search ID, date, event, city, country, status, counts" value="{{ $search }}" style="min-width:320px;">
                    <select name="when" class="form-control js-type-find" style="margin-left:8px;">
                        <option value="">Past or upcoming</option>
                        <option value="upcoming" @selected($whenFilter === 'upcoming')>Upcoming</option>
                        <option value="past" @selected($whenFilter === 'past')>Past</option>
                    </select>
                    <select name="kind" class="form-control js-type-find" style="margin-left:8px;">
                        <option value="">Physical or online</option>
                        <option value="physical" @selected($kindFilter === 'physical')>Physical</option>
                        <option value="online" @selected($kindFilter === 'online')>Online</option>
                    </select>
                    <select name="status" class="form-control js-type-find" style="margin-left:8px;">
                        <option value="">Active / draft</option>
                        <option value="published" @selected($statusFilter === 'published')>Active</option>
                        <option value="draft" @selected($statusFilter === 'draft')>Draft</option>
                        <option value="archived" @selected($statusFilter === 'archived')>Archived</option>
                    </select>
                    <button class="btn btn-primary btn-sm" style="margin-left:8px;">Search</button>
                    @if($search !== '' || $whenFilter !== '' || $kindFilter !== '' || $statusFilter !== '')
                        <a href="{{ route('admin.events.registrations', ['tab' => 'events']) }}" class="btn btn-white btn-sm" style="margin-left:8px;">Clear</a>
                    @endif
                </form>
            </div>
        </div>
        <div class="ibox">
            <div class="ibox-title"><h5>All events</h5></div>
            <div class="ibox-content table-responsive">
                <table class="table table-bordered table-condensed">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Event date</th>
                        <th>Event</th>
                        <th>Past or upcoming</th>
                        <th>Physical or online</th>
                        <th>City, country</th>
                        <th>Active / draft</th>
                        <th>Attend</th><th>Speak</th><th>Sponsor</th><th>Exhibit</th><th>Award</th>
                        <th>Paid</th><th>Unpaid</th><th>Free</th>
                        <th>Ticket issued</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($perEvent as $ev)
                        <tr>
                            <td>{{ $ev->id }}</td>
                            <td>{{ $ev->listingDateLabel() }}</td>
                            <td><a href="{{ route('admin.events.registrations', ['event_id' => $ev->id]) }}">{{ $ev->title }}</a></td>
                            <td>{{ $ev->pastOrUpcomingLabel() }}</td>
                            <td>{{ $ev->eventTypeLabel() }}</td>
                            <td>{{ $ev->cityCountryLabel() }}</td>
                            <td>{{ $ev->adminStatusLabel() }}</td>
                            <td>{{ $ev->attend_count }}</td>
                            <td>{{ $ev->speak_count }}</td>
                            <td>{{ $ev->sponsor_count }}</td>
                            <td>{{ $ev->exhibit_count }}</td>
                            <td>{{ $ev->award_count }}</td>
                            <td>{{ $ev->paid_count }}</td>
                            <td>{{ $ev->unpaid_count }}</td>
                            <td>{{ $ev->free_count }}</td>
                            <td>{{ (int) ($ev->ticket_issued_count ?? 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="16" class="text-center text-muted">No events match this search.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="ibox">
            <div class="ibox-title"><h5>Filters</h5></div>
            <div class="ibox-content">
                <form method="GET" class="form-inline">
                    <input type="search" name="q" class="form-control" placeholder="Search name, phone, email, member type, payment, ticket type, ticket ID" value="{{ $search }}" style="min-width:320px;">
                    <select name="event_id" class="form-control js-type-find" style="margin-left:8px;">
                        <option value="">All events</option>
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}" @selected((string)$eventId === (string)$ev->id)>{{ $ev->title }}</option>
                        @endforeach
                    </select>
                    <select name="type" class="form-control js-type-find" style="margin-left:8px;">
                        <option value="">All types</option>
                        @foreach(\App\Models\EventApplication::TYPES as $t)
                            <option value="{{ $t }}" @selected($type===$t)>{{ \App\Models\EventApplication::typeLabel($t) }}</option>
                        @endforeach
                    </select>
                    <select name="payment" class="form-control js-type-find" style="margin-left:8px;">
                        <option value="">All payments</option>
                        @foreach(\App\Models\EventApplication::PAYMENT_STATUSES as $p)
                            <option value="{{ $p }}" @selected($payment===$p)>{{ ucfirst($p) }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <input type="hidden" name="dir" value="{{ $dir }}">
                    <button class="btn btn-primary btn-sm" style="margin-left:8px;">Search</button>
                    <a href="{{ $exportExcelUrl }}" class="btn btn-primary btn-sm" style="margin-left:8px;">Export Excel</a>
                    <a href="{{ $exportPdfUrl }}" class="btn btn-primary btn-sm" style="margin-left:8px;">Export PDF</a>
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
            <div class="ibox-title"><h5>Registration list</h5></div>
            <div class="ibox-content">
                <p class="text-muted">Ticket process: a member registers, payment is free or paid, admin approves the registration, then a ticket code and QR pass can be issued. The member opens the ticket from My Events or My Registrations.</p>
                <form method="GET" class="form-inline" style="margin-bottom:12px;">
                    <input type="search" name="q" class="form-control" placeholder="Search name, phone, email, member type, payment, ticket type, ticket ID" value="{{ $search }}" style="min-width:320px;">
                    @if($eventId)<input type="hidden" name="event_id" value="{{ $eventId }}">@endif
                    @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
                    @if($payment)<input type="hidden" name="payment" value="{{ $payment }}">@endif
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <input type="hidden" name="dir" value="{{ $dir }}">
                    <button class="btn btn-primary btn-sm" style="margin-left:8px;">Search</button>
                    @if($search !== '')
                        <a href="{{ route('admin.events.registrations', array_filter(['event_id' => $eventId, 'type' => $type, 'payment' => $payment], fn ($value) => $value !== null && $value !== '')) }}" class="btn btn-white btn-sm" style="margin-left:8px;">Clear</a>
                    @endif
                    <a href="{{ $exportExcelUrl }}" class="btn btn-primary btn-sm" style="margin-left:8px;">Export Excel</a>
                    <a href="{{ $exportPdfUrl }}" class="btn btn-primary btn-sm" style="margin-left:8px;">Export PDF</a>
                </form>
                <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                    <tr>
                        <th><a href="{{ $sortUrl('id') }}">ID</a></th>
                        <th><a href="{{ $sortUrl('registered') }}">Registration date time</a></th>
                        <th><a href="{{ $sortUrl('event') }}">Event</a></th>
                        <th><a href="{{ $sortUrl('member') }}">Member Name</a></th>
                        <th><a href="{{ $sortUrl('phone') }}">Phone</a></th>
                        <th>Member type</th>
                        <th>Ticket type</th>
                        <th><a href="{{ $sortUrl('type') }}">Registration type</a></th>
                        <th><a href="{{ $sortUrl('fee') }}">Fee</a></th>
                        <th><a href="{{ $sortUrl('payment') }}">Payment</a></th>
                        <th><a href="{{ $sortUrl('status') }}">Status</a></th>
                        <th>Ticket issued</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($list as $row)
                        <tr>
                            <td>{{ $row->id }}</td>
                            <td>{{ $row->registeredAtLabel() }}</td>
                            <td>{{ optional($row->event)->title }}</td>
                            <td>{{ optional($row->user)->name }}<br><small>{{ optional($row->user)->email }}</small></td>
                            <td>{{ optional($row->user)->mobile_number ?: '—' }}</td>
                            <td>{{ $row->memberTypeLabel() }}</td>
                            <td>{{ $row->ticketTypeLabel() }}</td>
                            <td>{{ \App\Models\EventApplication::typeLabel($row->apply_as) }}</td>
                            <td>
                                {{ $row->feeLabel() }}
                                @if($row->apply_as === 'sponsor' && optional($row->package)->name)
                                    <br><small>{{ $row->package->name }}</small>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.events.registrations.payment', $row->id) }}" class="form-inline">
                                    @csrf @method('PUT')
                                    <select name="payment_status" class="form-control input-sm js-type-find" onchange="this.form.submit()">
                                        @foreach(\App\Models\EventApplication::PAYMENT_STATUSES as $p)
                                            <option value="{{ $p }}" @selected(($row->payment_status ?: 'pending')===$p)>{{ ucfirst($p) }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td>{{ $row->status === 'withdrawn' ? 'Withdrawn' : ucfirst($row->status) }}</td>
                            <td>
                                @php $ticketApp = $row->eventTicketApplication(); @endphp
                                @if($ticketApp && $ticketApp->hasTicket())
                                    <strong>Issued</strong><br>
                                    <code>{{ $ticketApp->ticket_code }}</code><br>
                                    <small>{{ $row->ticketIssuedAtLabel() }}</small><br>
                                    <small>{{ $row->ticketTypeLabel() }}</small><br>
                                    <a href="{{ $ticketApp->ticketVerifyUrl() }}" target="_blank" rel="noopener">Verify</a>
                                    <div style="margin-top:6px;">
                                        <a href="{{ route('admin.events.registrations.ticket-download', $row->id) }}" class="btn btn-xs btn-primary">Download ticket</a>
                                    </div>
                                    <form method="POST" action="{{ route('admin.events.registrations.ticket-resend', $row->id) }}" style="margin-top:6px;">
                                        @csrf
                                        <button class="btn btn-xs btn-primary">Resend ticket email</button>
                                    </form>
                                @elseif($row->canIssueTicket())
                                    <form method="POST" action="{{ route('admin.events.registrations.ticket', $row->id) }}">
                                        @csrf
                                        <button class="btn btn-xs btn-primary">Issue ticket</button>
                                    </form>
                                @elseif($row->status !== 'approved')
                                    <span class="text-muted">Not issued · waiting for approval</span>
                                @else
                                    <span class="text-muted">Not issued</span>
                                @endif
                            </td>
                            <td>
                                @if($row->status === 'pending')
                                    @php
                                        $approveTicketTypeId = method_exists($row, 'specialTicketTypeId') ? (int) $row->specialTicketTypeId() : 0;
                                        if ($approveTicketTypeId < 1 && method_exists($row, 'resolvedTicketType')) {
                                            $approveTicketTypeId = (int) optional($row->resolvedTicketType())->id;
                                        }
                                    @endphp
                                    <button type="button"
                                        class="btn btn-xs btn-primary js-approve-registration"
                                        style="margin-bottom:6px;"
                                        data-action="{{ route('admin.events.registrations.approve', $row->id) }}"
                                        data-member="{{ optional($row->user)->name ?: 'Member' }}"
                                        data-event="{{ optional($row->event)->title ?: 'Event' }}"
                                        data-ticket-type="{{ $row->ticketTypeLabel() }}"
                                        data-ticket-type-id="{{ $approveTicketTypeId }}">Approve</button>
                                @endif
                                @if(optional($row->event)->id)<a href="{{ route('admin.events.registrations', ['event_id' => $row->event->id]) }}">Open event</a>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="text-center text-muted">No registrations.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                {{ $list->links() }}
                </div>
            </div>
        </div>
    @endif
</div>

<div class="modal fade" id="approveTicketModal" tabindex="-1" role="dialog" aria-labelledby="approveTicketModalTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST" id="approveTicketForm">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="approveTicketModalTitle">Approve registration</h4>
                </div>
                <div class="modal-body">
                    <p style="margin-bottom:8px;"><strong>Member:</strong> <span id="approveTicketMember">—</span></p>
                    <p style="margin-bottom:12px;"><strong>Event:</strong> <span id="approveTicketEvent">—</span></p>
                    <p style="margin-bottom:8px;">This member’s ticket type to approve:</p>
                    <p style="margin-bottom:12px;"><strong id="approveTicketCurrent">—</strong></p>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="approveTicketTypeSelect">Ticket type</label>
                        <select name="ticket_type_id" id="approveTicketTypeSelect" class="form-control js-type-find">
                            <option value="">Keep current ticket type</option>
                            @foreach(($ticketTypes ?? []) as $ticketType)
                                <option value="{{ $ticketType->id }}">{{ $ticketType->name }}</option>
                            @endforeach
                        </select>
                        <p class="help-block" style="margin:8px 0 0;">Admin or content writer can change the ticket type before approving.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-white" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Approve</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    (function () {
        var buttons = document.querySelectorAll('.js-approve-registration');
        var form = document.getElementById('approveTicketForm');
        var memberEl = document.getElementById('approveTicketMember');
        var eventEl = document.getElementById('approveTicketEvent');
        var currentEl = document.getElementById('approveTicketCurrent');
        var selectEl = document.getElementById('approveTicketTypeSelect');
        if (!form || !buttons.length) {
            return;
        }
        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                form.setAttribute('action', button.getAttribute('data-action') || '');
                memberEl.textContent = button.getAttribute('data-member') || 'Member';
                eventEl.textContent = button.getAttribute('data-event') || 'Event';
                currentEl.textContent = button.getAttribute('data-ticket-type') || '—';
                var currentId = button.getAttribute('data-ticket-type-id') || '';
                selectEl.value = currentId;
                if (selectEl.value !== currentId) {
                    selectEl.value = '';
                }
                if (window.jQuery) {
                    window.jQuery(selectEl).val(selectEl.value).trigger('change');
                    window.jQuery('#approveTicketModal').modal('show');
                }
            });
        });
    })();
</script>
@include('admin.partials.type-find-selects')
@endsection
