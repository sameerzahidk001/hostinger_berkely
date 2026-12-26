@extends('admin.layout.app')
@section('title', 'Event testimonials')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Event testimonials</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.hub') }}">Events Hub</a></li>
            <li class="active"><strong>Testimonials</strong></li>
        </ol>
    </div>
    <div class="col-lg-4" style="padding-top:20px;text-align:right;">
        <a href="{{ route('admin.events.testimonials.create') }}" class="btn btn-primary btn-sm">Add testimonial</a>
        <a href="{{ route('events.testimonials') }}" target="_blank" class="btn btn-white btn-sm">Public page</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="ibox">
        <div class="ibox-content">
            <form method="GET" class="form-inline" style="margin-bottom:12px;">
                <select name="status" class="form-control js-type-find">
                    <option value="all" @selected($status === 'all')>All</option>
                    <option value="hide" @selected($status === 'hide')>Hidden</option>
                    <option value="show" @selected($status === 'show')>On website</option>
                </select>
                <button class="btn btn-primary btn-sm" style="margin-left:8px;">Filter</button>
            </form>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                    <tr><th>ID</th><th>Event</th><th>Member</th><th>Rating</th><th>Text</th><th>Status</th><th>Lock</th><th></th></tr>
                    </thead>
                    <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row->id }}</td>
                            <td>{{ optional($row->event)->title ?: '—' }}</td>
                            <td>{{ $row->name }}<br><small>{{ optional($row->user)->email }}</small></td>
                            <td>{{ $row->rating ?: '—' }}</td>
                            <td style="max-width:360px;white-space:pre-line;">{{ $row->text }}</td>
                            <td>{{ $row->status === 'show' ? 'On website' : 'Hidden' }}</td>
                            <td>{{ $row->is_locked ? 'Locked' : 'Open' }}</td>
                            <td>
                                <a href="{{ route('admin.events.testimonials.edit', $row->id) }}" class="btn btn-xs btn-white">Edit</a>
                                <form method="POST" action="{{ route('admin.events.testimonials.update', $row->id) }}" style="display:inline;">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="{{ $row->status === 'show' ? 'hide' : 'show' }}">
                                    <button class="btn btn-xs btn-primary">{{ $row->status === 'show' ? 'Hide' : 'Show on website' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.events.testimonials.update', $row->id) }}" style="display:inline;">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="is_locked" value="{{ $row->is_locked ? 0 : 1 }}">
                                    <button class="btn btn-xs btn-white">{{ $row->is_locked ? 'Unlock' : 'Lock' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.events.testimonials.destroy', $row->id) }}" style="display:inline;" onsubmit="return confirm('Delete testimonial?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-xs btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted">No testimonials.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                {{ $rows->links() }}
            </div>
        </div>
    </div>
</div>
@include('admin.partials.type-find-selects')
@endsection
