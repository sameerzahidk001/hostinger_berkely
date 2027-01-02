@extends('admin.layout.app')
@section('title', 'Event speakers')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Speakers</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.home') }}">Home</a></li>
            <li><a href="{{ route('admin.events.hub') }}">Events Hub</a></li>
            <li class="active"><strong>Speakers</strong></li>
        </ol>
    </div>
    <div class="col-lg-4" style="text-align:right;padding-top:18px;">
        <a href="{{ route('admin.events.speaker-library.create') }}" class="btn btn-primary btn-sm">+ Add speaker</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="ibox">
        <div class="ibox-title"><h5>Speaker list</h5></div>
        <div class="ibox-content">
            <p class="text-muted">Add each speaker once. Open a row to edit that speaker. On an event, choose speakers for a time slot. Copying an event keeps this same speaker list.</p>
            <form method="GET" action="{{ route('admin.events.speaker-library.index') }}" class="form-inline" style="margin-bottom:12px;">
                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Search name, job title, organisation" style="min-width:280px;">
                <select name="photo" class="form-control" style="margin-left:6px;">
                    <option value="">All photos</option>
                    <option value="missing" @selected(!empty($missingPhoto))>No photo</option>
                </select>
                <button class="btn btn-white btn-sm">Search</button>
                @if($search !== '' || !empty($missingPhoto))
                    <a href="{{ route('admin.events.speaker-library.index') }}" class="btn btn-link btn-sm">Clear</a>
                @endif
            </form>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th style="width:64px;">Photo</th>
                            <th>Name</th>
                            <th>Job title</th>
                            <th>Organisation</th>
                            <th>Country</th>
                            <th style="min-width:520px;width:46%;">Assigned events</th>
                            <th>Public</th>
                            <th style="width:140px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($speakers as $speaker)
                            <tr>
                                <td>{{ $speaker->id }}</td>
                                <td>
                                    @if($speaker->photoUrl())
                                        <img src="{{ $speaker->photoUrl() }}" alt="" style="width:40px;height:48px;object-fit:cover;">
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('admin.events.speaker-library.edit', $speaker->id) }}">{{ $speaker->name }}</a>
                                </td>
                                <td>{{ $speaker->job_title }}</td>
                                <td>{{ $speaker->organisation }}</td>
                                <td>{{ trim((string) ($speaker->country ?? '')) !== '' ? $speaker->country : 'United Arab Emirates' }}</td>
                                <td style="min-width:520px;">
                                    @php $assignedEvents = $speaker->assigned_events ?? collect(); @endphp
                                    @forelse($assignedEvents as $assignedEvent)
                                        <div style="margin-bottom:4px;">
                                            {{ $loop->iteration }}.
                                            <a href="{{ route('admin.events.edit', $assignedEvent->id) }}">{{ $assignedEvent->title }}</a>
                                            @if($assignedEvent->slug)
                                                · <a href="{{ route('events.show', $assignedEvent->slug) }}" target="_blank" rel="noopener">View</a>
                                            @endif
                                        </div>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </td>
                                <td>{{ $speaker->is_public ? 'Yes' : 'No' }}</td>
                                <td>
                                    <a href="{{ route('admin.events.speaker-library.edit', $speaker->id) }}" class="btn btn-primary btn-xs">Edit</a>
                                    <form method="POST" action="{{ route('admin.events.speaker-library.destroy', $speaker->id) }}" style="display:inline;" onsubmit="return confirm('Remove speaker?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-xs">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-muted">No speakers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $speakers->links() }}
        </div>
    </div>
</div>
@endsection
