@extends('admin.layout.app')
@section('title', 'Edit event certificate')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>Edit event certificate</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.certificates.index') }}">Certificates</a></li>
            <li class="active"><strong>{{ $cert->certificate_code }}</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="ibox"><div class="ibox-content">
        <form method="POST" action="{{ route('admin.events.certificates.update', $cert->id) }}">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Certification ID</label>
                    <input class="form-control" value="{{ $cert->certificate_code }}" readonly>
                </div>
                <div class="col-md-4 form-group">
                    <label>Member ID</label>
                    <input class="form-control" value="{{ $cert->memberId() ?: '—' }}" readonly>
                </div>
                <div class="col-md-4 form-group">
                    <label>Awarded date</label>
                    <input type="date" name="completion_date" class="form-control" value="{{ old('completion_date', optional($cert->completion_date)->format('Y-m-d')) }}">
                </div>
            </div>
            <div class="form-group">
                <label>Recipient name *</label>
                <input name="recipient_name" class="form-control" required value="{{ old('recipient_name', $cert->recipient_name) }}">
            </div>
            <div class="form-group">
                <label>Award title</label>
                <input name="award_title" class="form-control" maxlength="255" value="{{ old('award_title', $cert->award_title) }}">
            </div>
            <div class="form-group">
                <label>Text above event name</label>
                <input name="award_line" class="form-control" maxlength="255" value="{{ old('award_line', $cert->award_line) }}" placeholder="e.g. at">
            </div>
            <div class="form-group">
                <label>Event name *</label>
                <input name="event_title" class="form-control" required value="{{ old('event_title', $cert->event_title) }}">
            </div>
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Certificate type</label>
                    <input name="cert_type" class="form-control" value="{{ old('cert_type', $cert->cert_type) }}">
                </div>
                <div class="col-md-6 form-group">
                    <label>Template *</label>
                    <select name="template_id" class="form-control js-type-find" required>
                        @foreach($templates as $template)
                            <option value="{{ $template->id }}" @selected((string) old('template_id', $cert->template_id) === (string) $template->id)>{{ $template->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button class="btn btn-primary">Save</button>
            <a href="{{ route('admin.events.certificates.preview', $cert->id) }}" target="_blank" rel="noopener" class="btn btn-white">Preview</a>
            <a href="{{ route('admin.events.certificates.index') }}" class="btn btn-white">Cancel</a>
        </form>
    </div></div>
</div>
@include('admin.partials.type-find-selects')
@endsection
