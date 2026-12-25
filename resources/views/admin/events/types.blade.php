@extends('admin.layout.app')
@section('title', 'Event types')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Event types</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.index') }}">Events</a></li>
            <li class="active"><strong>Event types</strong></li>
        </ol>
    </div>
    <div class="col-lg-4" style="text-align:right;padding-top:18px;">
        <a href="{{ route('admin.events.types.create') }}" class="btn btn-primary btn-sm">+ Add</a>
        <a href="{{ route('admin.events.index') }}" class="btn btn-white btn-sm">All events</a>
        <a href="{{ route('events.index') }}" class="btn btn-white btn-sm" target="_blank">Public cards</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    <div class="ibox">
        <div class="ibox-title"><h5>Event types</h5></div>
        <div class="ibox-content">
            <p class="text-muted">Add or edit types used on event forms, the public Type filter, and event cards.</p>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Location</th>
                        <th>Sort</th>
                        <th>Status</th>
                        <th style="width:160px;"></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row->id }}</td>
                            <td>
                                <a href="{{ route('admin.events.types.edit', $row->id) }}">{{ $row->name }}</a>
                                <div class="text-muted" style="font-size:12px;">Key: {{ $row->slug }}</div>
                            </td>
                            <td>{{ $row->location_mode === 'online' ? 'Online' : 'Venue' }}</td>
                            <td>{{ $row->sort_order }}</td>
                            <td>{{ $row->is_active ? 'Active' : 'Hidden' }}</td>
                            <td>
                                <a href="{{ route('admin.events.types.edit', $row->id) }}" class="btn btn-primary btn-xs">Edit</a>
                                <form method="POST" action="{{ route('admin.events.types.destroy', $row->id) }}" onsubmit="return confirm('Remove this event type?');" style="display:inline;">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-xs">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No event types yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
