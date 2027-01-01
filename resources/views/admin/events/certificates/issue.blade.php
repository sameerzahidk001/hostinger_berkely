@extends('admin.layout.app')
@section('title', 'Issue event certificate')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>Issue event certificate</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.certificates.index') }}">Certificates</a></li>
            <li class="active"><strong>Issue</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    <div class="ibox"><div class="ibox-content">
        <form method="GET" action="{{ route('admin.events.certificates.create') }}" class="form-inline" style="margin-bottom:16px;">
            <label style="margin-right:8px;">Event</label>
            <select name="event_id" class="form-control js-type-find" onchange="this.form.submit()">
                <option value="">All events</option>
                @foreach(($events ?? []) as $event)
                    <option value="{{ $event->id }}" @selected((int) ($eventId ?? 0) === (int) $event->id)>{{ $event->title }}</option>
                @endforeach
            </select>
        </form>
        @if($templates->isEmpty())
            <p class="text-muted">Create an <a href="{{ route('admin.events.certificates.create-template') }}">event certificate template</a> first.</p>
        @elseif($applications->isEmpty())
            <p class="text-muted">No eligible approved registrations found for this event.</p>
        @else
            <form method="POST" action="{{ route('admin.events.certificates.store') }}">
                @csrf
                <div class="form-group">
                    <label>Member *</label>
                    <select name="event_application_id" class="form-control js-type-find" required>
                        @foreach($applications as $app)
                            <option value="{{ $app->id }}">
                                {{ optional($app->user)->name }} · {{ \App\Models\EventApplication::typeLabel($app->apply_as) }} · {{ optional($app->event)->title }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Template *</label>
                    <select name="template_id" class="form-control js-type-find" required>
                        @foreach($templates as $t)
                            <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->cert_type ?: 'Attendance' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Override type (optional)</label>
                    <input name="cert_type" class="form-control" placeholder="Leave blank to use template type">
                </div>
                <div class="form-group">
                    <label>Award title</label>
                    <input name="award_title" class="form-control" value="{{ old('award_title') }}" maxlength="255">
                </div>
                <div class="form-group">
                    <label>Text above event name</label>
                    <input name="award_line" class="form-control" value="{{ old('award_line') }}" maxlength="255" placeholder="e.g. at">
                </div>
                <label><input type="checkbox" name="send_email" value="1" checked> Email recipient</label>
                <div style="margin-top:12px;">
                    <button class="btn btn-primary">Issue certificate</button>
                    <a href="{{ route('admin.events.certificates.index') }}" class="btn btn-white">Cancel</a>
                </div>
            </form>
        @endif
    </div></div>
</div>
@include('admin.partials.type-find-selects')
@endsection
