@extends('admin.layout.app')
@section('title', 'Ticket Types')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Ticket Types</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.index') }}">Events</a></li>
            <li class="active"><strong>Ticket Types</strong></li>
        </ol>
    </div>
    <div class="col-lg-4" style="text-align:right;padding-top:18px;">
        <a href="{{ route('admin.events.ticket-types.create') }}" class="btn btn-primary btn-sm">+ Add</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('fail'))<div class="alert alert-danger">{{ session('fail') }}</div>@endif
    <div class="ibox">
        <div class="ibox-title"><h5>Ticket Types</h5></div>
        <div class="ibox-content">
            <p class="text-muted">Create ticket types with a badge, then choose the ticket type on each membership type. Event tickets print at lanyard size, 4 × 6 inches.</p>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Ticket Type name</th>
                        <th>Badge</th>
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
                                    <img src="{{ $badgeUrl }}" alt="Ticket badge" style="height:48px;width:auto;max-width:96px;object-fit:contain;">
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.events.ticket-types.edit', $row->id) }}" class="btn btn-primary btn-xs">Edit</a>
                                <form method="POST" action="{{ route('admin.events.ticket-types.destroy', $row->id) }}" onsubmit="return confirm('Delete this ticket type?');" style="display:inline;">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-xs">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">No ticket types yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
