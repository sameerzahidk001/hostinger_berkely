@extends('admin.layout.app')
@section('title', 'Issued event certificates')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Issued event certificates</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.hub') }}">Events Hub</a></li>
            <li class="active"><strong>Certificates</strong></li>
        </ol>
    </div>
    <div class="col-lg-4" style="padding-top:20px;text-align:right;">
        <a href="{{ route('admin.events.certificates.verify-logs') }}" class="btn btn-white btn-sm">Verify log</a>
        <a href="{{ route('admin.events.certificates.create') }}" class="btn btn-primary btn-sm">Issue certificate</a>
        <a href="{{ route('admin.events.certificates.templates') }}" class="btn btn-white btn-sm">Templates</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('fail'))<div class="alert alert-danger">{{ session('fail') }}</div>@endif
    <div class="ibox"><div class="ibox-content">
        <form method="GET" class="form-inline" style="margin-bottom:12px;">
            <select name="event_id" class="form-control js-type-find">
                <option value="">All events</option>
                @foreach(($events ?? []) as $event)
                    <option value="{{ $event->id }}" @selected((int) ($eventId ?? 0) === (int) $event->id)>{{ $event->title }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary btn-sm" style="margin-left:8px;">Filter</button>
        </form>
        <div class="table-responsive">
        <table class="table table-bordered">
            <thead>
            <tr><th>ID</th><th>Issued</th><th>Code</th><th>Recipient</th><th>Event</th><th>Type</th><th></th></tr>
            </thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td>{{ $row->id }}</td>
                    <td>{{ optional($row->issued_at)->format('d M Y') }}</td>
                    <td><code>{{ $row->certificate_code }}</code></td>
                    <td>{{ $row->recipient_name }}<br><small>{{ optional($row->user)->email }}</small></td>
                    <td>{{ $row->event_title }}</td>
                    <td>{{ $row->cert_type }}</td>
                    <td>
                        <a href="{{ route('admin.events.certificates.edit', $row->id) }}" class="btn btn-xs btn-white">Edit</a>
                        <a href="{{ route('admin.events.certificates.preview', $row->id) }}" target="_blank" rel="noopener" class="btn btn-xs btn-white">Preview</a>
                        <form method="POST" action="{{ route('admin.events.certificates.email', $row->id) }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn btn-xs btn-primary">Email</button>
                        </form>
                        <a href="{{ route('admin.events.certificates.download', $row->id) }}" class="btn btn-xs btn-white">PDF</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">No certificates issued yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $rows->links() }}
        </div>
    </div></div>
</div>
@include('admin.partials.type-find-selects')
@endsection
