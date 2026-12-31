@extends('admin.layout.app')
@section('title', $mode === 'edit' ? 'Edit event template' : 'New event template')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $mode === 'edit' ? 'Edit' : 'Create' }} event certificate template</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.certificates.templates') }}">Templates</a></li>
            <li class="active"><strong>{{ $mode === 'edit' ? 'Edit' : 'New' }}</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    <div class="ibox"><div class="ibox-content">
        <form method="POST"
              action="{{ $mode === 'edit' ? route('admin.events.certificates.update-template', $template->id) : route('admin.events.certificates.store-template') }}"
              enctype="multipart/form-data">
            @csrf
            @if($mode === 'edit') @method('PUT') @endif
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Name *</label>
                    <input name="name" class="form-control" required value="{{ old('name', $template->name) }}">
                </div>
                <div class="col-md-3 form-group">
                    <label>Certificate type</label>
                    <input name="cert_type" class="form-control" list="event-cert-types" value="{{ old('cert_type', $template->cert_type) }}" placeholder="Attendance">
                    <datalist id="event-cert-types">
                        <option value="Attendance"></option>
                        <option value="CPD"></option>
                        <option value="Speaker"></option>
                        <option value="Award"></option>
                        <option value="Sponsor"></option>
                    </datalist>
                </div>
                <div class="col-md-3 form-group">
                    <label>Orientation</label>
                    <select name="orientation" class="form-control js-type-find">
                        <option value="portrait" @selected(old('orientation', $template->orientation ?: 'portrait')==='portrait')>Portrait</option>
                        <option value="landscape" @selected(old('orientation', $template->orientation)==='landscape')>Landscape</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Heading</label>
                <input name="heading_line" class="form-control" value="{{ old('heading_line', $template->heading_line) }}">
            </div>
            <div class="form-group">
                <label>This is to certify</label>
                <input name="certify_line" class="form-control" value="{{ old('certify_line', $template->certifyText()) }}" maxlength="255">
            </div>
            <div class="form-group">
                <label>Body text</label>
                <textarea name="body_text" class="form-control" rows="3">{{ old('body_text', $template->body_text) }}</textarea>
            </div>
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Organisation name</label>
                    <input name="school_name" class="form-control" value="{{ old('school_name', $template->school_name) }}">
                </div>
                <div class="col-md-3 form-group" style="padding-top:28px;">
                    <label><input type="checkbox" name="is_active" value="1" {{ old('is_active', $template->is_active ? 1 : 0) ? 'checked' : '' }}> Active</label>
                </div>
            </div>
            @php
                $defaultDuration = old('default_total_hours', $template->default_total_hours ?: '');
                $defaultParts = function_exists('certificate_duration_parts') ? certificate_duration_parts($defaultDuration) : ['hours' => $defaultDuration, 'minutes' => '0'];
            @endphp
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Default Total Hours</label>
                    <div style="display:flex;gap:8px;">
                        <input type="number" min="0" step="1" class="form-control js-cert-hour-part" value="{{ $defaultParts['hours'] }}" placeholder="Hours">
                        <input type="number" min="0" max="59" step="1" class="form-control js-cert-minute-part" value="{{ $defaultParts['minutes'] !== '' ? $defaultParts['minutes'] : '0' }}" placeholder="Minutes">
                    </div>
                    <input type="hidden" name="default_total_hours" class="js-cert-total-hours" value="{{ $defaultDuration }}">
                </div>
                <div class="col-md-4 form-group">
                    <label>Default CPD Credits</label>
                    <input type="text" name="default_cpd_hours" class="form-control js-cert-cpd-credits" value="{{ old('default_cpd_hours', $template->default_cpd_hours) }}" placeholder="e.g. 30">
                </div>
                <div class="col-md-4 form-group">
                    <label>Default CPE Credits</label>
                    <input type="text" name="default_cpe_credits" class="form-control js-cert-cpe-credits" value="{{ old('default_cpe_credits', $template->default_cpe_credits) }}" placeholder="e.g. 36">
                </div>
            </div>
            <div class="row">
                <div class="col-md-3 form-group"><label>Primary colour</label><input name="primary_color" class="form-control" value="{{ old('primary_color', $template->primary_color) }}"></div>
                <div class="col-md-3 form-group"><label>Accent colour</label><input name="accent_color" class="form-control" value="{{ old('accent_color', $template->accent_color) }}"></div>
                <div class="col-md-3 form-group"><label>Left signer</label><input name="signer_left_name" class="form-control" value="{{ old('signer_left_name', $template->signer_left_name) }}"></div>
                <div class="col-md-3 form-group"><label>Left title</label><input name="signer_left_title" class="form-control" value="{{ old('signer_left_title', $template->signer_left_title) }}"></div>
            </div>
            <div class="row">
                <div class="col-md-3 form-group"><label>Right signer</label><input name="signer_right_name" class="form-control" value="{{ old('signer_right_name', $template->signer_right_name) }}"></div>
                <div class="col-md-3 form-group"><label>Right title</label><input name="signer_right_title" class="form-control" value="{{ old('signer_right_title', $template->signer_right_title) }}"></div>
                <div class="col-md-6 form-group"><label>Footer org line</label><input name="footer_org_line" class="form-control" value="{{ old('footer_org_line', $template->footer_org_line) }}"></div>
            </div>
            <div class="row">
                <div class="col-md-4 form-group"><label>Background image</label><input type="file" name="background_image" class="form-control" accept="image/*"></div>
                <div class="col-md-4 form-group"><label>Logo</label><input type="file" name="logo_image" class="form-control" accept="image/*"></div>
                <div class="col-md-4 form-group"><label>Seal</label><input type="file" name="seal_image" class="form-control" accept="image/*"></div>
            </div>
            <button class="btn btn-primary">{{ $mode === 'edit' ? 'Save' : 'Create' }}</button>
            <a href="{{ route('admin.events.certificates.templates') }}" class="btn btn-white">Cancel</a>
        </form>
    </div></div>
</div>
@include('admin.partials.type-find-selects')
@include('admin.certificates.partials.credit-script')
@endsection
