@extends('admin.layout.app')
@section('title', 'Membership types')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Membership types</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.index') }}">Events</a></li>
            <li class="active"><strong>Membership types</strong></li>
        </ol>
    </div>
    <div class="col-lg-4" style="text-align:right;padding-top:18px;">
        <a href="{{ route('admin.events.membership-types.create') }}" class="btn btn-primary btn-sm">+ Add</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('fail'))<div class="alert alert-danger">{{ session('fail') }}</div>@endif
    <div class="ibox">
        <div class="ibox-title"><h5>Types</h5></div>
        <div class="ibox-content">
            <p class="text-muted">New event members start as the default type, usually Standard Member, until they are given a paid membership type.</p>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Badge</th>
                        <th>Ticket type</th>
                        <th>Card background</th>
                        <th>Features</th>
                        <th>Yearly fee</th>
                        <th>Paid</th>
                        <th>Default</th>
                        <th>Status</th>
                        <th>Sort</th>
                        <th style="width:160px;"></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row->id }}</td>
                            <td>{{ $row->name }}</td>
                            <td>
                                @php $badgeUrl = method_exists($row, 'badgeUrl') ? $row->badgeUrl() : null; @endphp
                                @if($badgeUrl)
                                    <img src="{{ $badgeUrl }}" alt="" style="max-height:36px;max-width:36px;object-fit:contain;">
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ \Illuminate\Support\Facades\Schema::hasColumn('event_membership_types', 'ticket_type_id') ? (optional($row->ticketType)->name ?: '—') : '—' }}</td>
                            <td>
                                @php $cardBgUrl = method_exists($row, 'cardBackgroundUrl') ? $row->cardBackgroundUrl() : null; @endphp
                                @if($cardBgUrl)
                                    <img src="{{ $cardBgUrl }}" alt="" style="max-height:36px;max-width:64px;object-fit:cover;">
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $row->features ? \Illuminate\Support\Str::limit(trim(strip_tags($row->features)), 120) : '—' }}</td>
                            <td>{{ \App\Services\EventMembershipService::feeLabel($row) }}</td>
                            <td>{{ $row->is_paid ? 'Yes' : 'No' }}</td>
                            <td>{{ $row->is_default ? 'Yes' : 'No' }}</td>
                            <td>{{ $row->is_active ? 'Active' : 'Hidden' }}</td>
                            <td>{{ $row->sort_order }}</td>
                            <td>
                                <a href="{{ route('admin.events.membership-types.edit', $row->id) }}" class="btn btn-primary btn-xs">Edit</a>
                                @if(! $row->is_default && $row->slug !== 'standard-member')
                                    <form method="POST" action="{{ route('admin.events.membership-types.destroy', $row->id) }}" onsubmit="return confirm('Delete this membership type?');" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-xs">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="12" class="text-center text-muted">No membership types.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="ibox">
        <div class="ibox-title"><h5>Member assignment</h5></div>
        <div class="ibox-content">
            <form method="GET" class="form-inline" style="margin-bottom:12px;">
                <input type="search" name="q" class="form-control" placeholder="Search member" value="{{ $search }}" style="min-width:220px;">
                <button class="btn btn-primary btn-sm" style="margin-left:8px;">Search</button>
            </form>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Member</th>
                        <th>Membership number</th>
                        <th>Membership type</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($members as $member)
                        <tr>
                            <td>{{ $member->id }}</td>
                            <td>{{ $member->name }}<br><small>{{ $member->email }}</small></td>
                            <td>{{ $member->eventMembershipNumber() }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.events.membership-types.assign', $member->id) }}" class="form-inline">
                                    @csrf
                                    <select name="membership_type" class="form-control input-sm js-type-find" onchange="this.form.submit()">
                                        @foreach($rows->where('is_active', true) as $type)
                                            <option value="{{ $type->slug }}" @selected($member->eventMembershipTypeSlug() === $type->slug)>{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">No event members.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                {{ $members->links() }}
            </div>
        </div>
    </div>
</div>
@include('admin.partials.type-find-selects')
@endsection
