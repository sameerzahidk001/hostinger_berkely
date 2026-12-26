@extends('admin.layout.app')
@section('title', 'Events public profiles')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>Public profiles</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.home') }}">Home</a></li>
            <li><a href="{{ route('admin.events.hub') }}">Events Hub</a></li>
            <li class="active"><strong>Public profiles</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="ibox">
        <div class="ibox-title">
            <h5>Approve event user profiles for the public site</h5>
        </div>
        <div class="ibox-content">
            <p class="text-muted">
                Event users can fill their profile anytime. It stays hidden on public pages until an admin or content writer approves it.
                Editing a profile after approval sends it back to <strong>pending</strong>.
            </p>
            <p>
                <a class="btn btn-sm {{ $filter === 'pending' ? 'btn-warning' : 'btn-white' }}" href="{{ route('admin.events.profiles.index', ['status' => 'pending']) }}">
                    Pending ({{ $counts['pending'] }})
                </a>
                <a class="btn btn-sm {{ $filter === 'approved' ? 'btn-primary' : 'btn-white' }}" href="{{ route('admin.events.profiles.index', ['status' => 'approved']) }}">
                    Approved ({{ $counts['approved'] }})
                </a>
                <a class="btn btn-sm {{ $filter === 'hidden' ? 'btn-default' : 'btn-white' }}" href="{{ route('admin.events.profiles.index', ['status' => 'hidden']) }}">
                    Hidden ({{ $counts['hidden'] }})
                </a>
                <a class="btn btn-sm {{ $filter === 'all' ? 'btn-primary' : 'btn-white' }}" href="{{ route('admin.events.profiles.index', ['status' => 'all']) }}">
                    All
                </a>
            </p>

            @forelse($users as $user)
                @php
                    $status = $user->public_profile_status ?? $user->eventPublicProfileStatus();
                    $roles = $user->roles->pluck('name')->map(fn ($n) => \App\Services\EventRoleService::label($n))->filter()->implode(', ');
                    $job = (string) $user->eventProfile('job_title', '');
                    $org = (string) $user->eventProfile('organisation', '');
                @endphp
                <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                    <div class="row">
                        <div class="col-md-7">
                            <strong>{{ $user->name }}</strong>
                            <div class="text-muted">{{ $user->email }}</div>
                            <div style="margin-top:6px;">
                                <span class="label label-{{ $status === 'approved' ? 'primary' : ($status === 'pending' ? 'warning' : 'default') }}">{{ ucfirst($status) }}</span>
                                @if($roles)
                                    <span class="label label-info">{{ $roles }}</span>
                                @endif
                            </div>
                            @if($job || $org)
                                <div class="text-muted" style="margin-top:4px;">{{ collect([$job, $org])->filter()->implode(' · ') }}</div>
                            @endif
                            @if(filled($user->short_description))
                                <p style="margin:8px 0 0;">{{ \Illuminate\Support\Str::limit(strip_tags($user->short_description), 180) }}</p>
                            @endif
                            <p style="margin:8px 0 0;">
                                <a href="{{ url('/events/speakers/' . $user->id) }}" target="_blank" rel="noopener">Preview public URL</a>
                                <span class="text-muted">(visitors only see it when approved)</span>
                            </p>
                            <p style="margin:4px 0 0;word-break:break-all;">
                                <a href="{{ url('/events/speakers/' . $user->id) }}">{{ url('/events/speakers/' . $user->id) }}</a>
                            </p>
                        </div>
                        <div class="col-md-5">
                            <form method="POST" action="{{ route('admin.events.profiles.update', $user->id) }}">
                                @csrf @method('PUT')
                                <div class="form-group">
                                    <label>Public visibility</label>
                                    <select name="public_status" class="form-control js-type-find">
                                        <option value="pending" @selected($status === 'pending')>Pending</option>
                                        <option value="approved" @selected($status === 'approved')>Approved (public)</option>
                                        <option value="hidden" @selected($status === 'hidden')>Hidden</option>
                                    </select>
                                </div>
                                <button class="btn btn-primary btn-sm">Update</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-muted mb-0">No event users in this filter.</p>
            @endforelse
        </div>
    </div>
</div>
@include('admin.partials.type-find-selects')
@endsection
