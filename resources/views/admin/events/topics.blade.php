@extends('admin.layout.app')
@section('title', 'Event topics')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Event topics</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.index') }}">Events</a></li>
            <li class="active"><strong>Topics</strong></li>
        </ol>
    </div>
    <div class="col-lg-4" style="text-align:right;padding-top:18px;">
        <a href="{{ route('admin.events.topics.create') }}" class="btn btn-primary btn-sm">+ Add</a>
        <a href="{{ route('admin.events.index') }}" class="btn btn-white btn-sm">All events</a>
        <a href="{{ route('events.index') }}" class="btn btn-white btn-sm" target="_blank">Public cards</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="ibox">
        <div class="ibox-title"><h5>Topics</h5></div>
        <div class="ibox-content">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Sort</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th style="width:160px;"></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row->id }}</td>
                            <td>
                                <a href="{{ route('admin.events.topics.edit', $row->id) }}">{{ $row->name }}</a>
                                <div class="text-muted" style="font-size:12px;">Slug: {{ $row->slug }} · <a href="{{ route('events.topics.show', $row->slug) }}" target="_blank">Public card</a></div>
                            </td>
                            <td>{{ $row->sort_order }}</td>
                            <td>{{ $row->description ?: '—' }}</td>
                            <td>{{ $row->is_active ? 'Active' : 'Hidden' }}</td>
                            <td>
                                <a href="{{ route('admin.events.topics.edit', $row->id) }}" class="btn btn-primary btn-xs">Edit</a>
                                <form method="POST" action="{{ route('admin.events.topics.destroy', $row->id) }}" onsubmit="return confirm('Remove this topic from all events?');" style="display:inline;">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-xs">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">No topics yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
