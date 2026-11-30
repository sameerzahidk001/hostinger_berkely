@extends('admin.layout.app')
@section('title', 'Events Hub')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>Events Hub</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.home') }}">Home</a></li>
            <li><a href="{{ route('admin.events.index') }}">Events</a></li>
            <li class="active"><strong>Path branding</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    <div class="ibox">
        <div class="ibox-content">
            <p>
                Manage events, speakers, and agenda under
                <a href="{{ route('admin.events.index') }}">Events → All events</a>.
                Public listing: <a href="{{ url('/events') }}" target="_blank"><code>/events</code></a>.
            </p>
            @if($branding)
                <ul>
                    <li>Path prefix: <code>/{{ $branding->path_prefix }}</code></li>
                    <li>Menu group: <code>{{ $branding->menu_group ?: '—' }}</code></li>
                    <li>Status: {{ $branding->is_active ? 'Active' : 'Off' }}</li>
                </ul>
                <p>
                    <a class="btn btn-primary" href="{{ route('admin.path-branding.edit', $branding->id) }}">Edit Events branding</a>
                    <a class="btn btn-white" href="{{ route('admin.events.create') }}">Add event</a>
                </p>
            @else
                <div class="alert alert-warning">Events path branding not found yet. Open Path Branding and add prefix <code>events</code>.</div>
            @endif
        </div>
    </div>
</div>
@endsection
