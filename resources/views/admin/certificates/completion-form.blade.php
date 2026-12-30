@extends('admin.layout.app')
@section('title', 'Issue Certificate')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Issue Certificate</h2>
        <ol class="breadcrumb">
            <li><a href="{{ lms_portal_home() }}">Home</a></li>
            <li><a href="{{ route('admin.certificates.index') }}">Certificates</a></li>
            <li class="active"><strong>Issue Certificate</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if($errors->any())
        <div class="alert alert-danger"><ul class="m-b-none">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if($templates->isEmpty())
        <div class="alert alert-warning">
            No active certificate templates.
            <a href="{{ route('admin.certificates.templates.create') }}">Create a template</a> first.
        </div>
    @endif
    <div class="ibox">
        <div class="ibox-content">
            <form method="POST" action="{{ route('admin.certificates.completions.store') }}" id="markCompleteForm">
                @csrf
                <div class="row">
                    <div class="col-md-12 form-group">
                        <label>Issue for *</label>
                        <div>
                            <label class="radio-inline" style="margin-right:18px;">
                                <input type="radio" name="target_type" value="student" @checked(old('target_type', 'student') === 'student')> Single student
                            </label>
                            <label class="radio-inline">
                                <input type="radio" name="target_type" value="batch" @checked(old('target_type') === 'batch')> Whole batch
                            </label>
                        </div>
                    </div>

                    <div class="col-md-6 form-group js-target-student">
                        <label>Student *</label>
                        <select name="user_id" id="studentSelect" class="form-control js-search-select" data-placeholder="Type to find student">
                            <option value="">Select student</option>
                            @foreach($students as $student)
                                @php
                                    $label = $student->name ?: trim(($student->first_name ?? '').' '.($student->last_name ?? ''));
                                    if ($label === '') { $label = 'User #'.$student->id; }
                                    $sid = method_exists($student, 'studentIdValue') ? $student->studentIdValue() : ($student->student_id ?? $student->student_number ?? '');
                                    if ($sid) { $label .= ' — '.$sid; }
                                @endphp
                                <option value="{{ $student->id }}" @selected((string)old('user_id') === (string)$student->id)>
                                    {{ $label }} @if($student->email) ({{ $student->email }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 form-group js-target-student">
                        <label>Course *</label>
                        <div style="margin-bottom:8px;">
                            <label class="radio-inline" style="margin-right:18px;">
                                <input type="radio" name="course_mode" value="select" @checked(old('course_mode', 'select') === 'select')> Select course
                            </label>
                            <label class="radio-inline">
                                <input type="radio" name="course_mode" value="custom" @checked(old('course_mode') === 'custom')> Type course title
                            </label>
                        </div>
                        <div class="js-course-select">
                            <select name="course_id" class="form-control js-search-select" id="courseSelect" data-placeholder="Type to find course">
                                <option value="">Select course</option>
                                @foreach($courses as $course)
                                    <option value="{{ $course->id }}" @selected((string)old('course_id') === (string)$course->id)>{{ $course->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="js-course-custom" style="display:none;">
                            <input type="text" name="course_title" class="form-control" value="{{ old('course_title') }}" maxlength="500" placeholder="Type the course title to print on the certificate">
                        </div>
                    </div>

                    <div class="col-md-12 form-group js-target-batch" style="display:none;">
                        <label>Batch *</label>
                        <select name="batch_id" class="form-control js-search-select" id="batchSelect" data-placeholder="Type to find batch">
                            <option value="">Select batch</option>
                            @foreach($batches as $batch)
                                @php
                                    $bLabel = trim(($batch->code ? $batch->code.' — ' : '').($batch->name ?: 'Batch #'.$batch->id));
                                    if ($batch->course) { $bLabel .= ' ('.$batch->course->title.')'; }
                                @endphp
                                <option value="{{ $batch->id }}"
                                    data-course-id="{{ $batch->course_id }}"
                                    @selected((string)old('batch_id') === (string)$batch->id)>
                                    {{ $bLabel }}
                                </option>
                            @endforeach
                        </select>
                        <p class="help-block text-muted m-b-none">Every student currently on this batch roster will be marked complete for the batch course.</p>
                        <div style="margin-top:10px;">
                            <label>Certificate course title (optional)</label>
                            <input type="text" name="course_title" class="form-control js-batch-course-title" value="{{ old('target_type') === 'batch' ? old('course_title') : '' }}" maxlength="500" placeholder="Leave blank to use the batch course title">
                        </div>
                    </div>

                    <div class="col-md-6 form-group">
                        <label>Awarded / completion date</label>
                        <input type="date" name="completed_at" class="form-control" value="{{ old('completed_at', now()->toDateString()) }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Course subtitle (optional)</label>
                        <input type="text" name="course_subtitle" class="form-control" value="{{ old('course_subtitle') }}" placeholder="e.g. (CIA Challenge Exam Training)">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Programme duration</label>
                        <input type="text" name="programme_duration" class="form-control" value="{{ old('programme_duration') }}" placeholder="e.g. 6 Months">
                    </div>
                    @include('admin.certificates.partials.credit-fields', [
                        'totalHours' => old('total_hours'),
                        'cpdCredits' => old('cpd_hours'),
                        'cpeCredits' => old('cpe_credits'),
                        'creditsRequired' => true,
                    ])
                    <div class="col-md-12 form-group">
                        <label>Certificate template *</label>
                        <select name="template_id" id="templateSelect" class="form-control js-search-select" required @disabled($templates->isEmpty()) data-placeholder="Type to find template">
                            <option value="">Select template</option>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}"
                                    data-total-hours="{{ $tpl->default_total_hours ?: $tpl->default_cpd_hours }}"
                                    data-cpd-credits="{{ $tpl->default_cpd_hours }}"
                                    data-cpe-credits="{{ $tpl->default_cpe_credits }}"
                                    @selected((string)old('template_id', optional($templates->firstWhere('is_default', true))->id) === (string)$tpl->id)>
                                    {{ $tpl->name }}@if($tpl->is_default) (default)@endif
                                </option>
                            @endforeach
                        </select>
                        <p class="help-block m-b-none">
                            <a href="{{ route('admin.certificates.templates.index') }}" target="_blank" rel="noopener">Manage templates</a>
                        </p>
                    </div>
                    <div class="col-md-12 form-group">
                        <label>Notes (internal)</label>
                        <input type="text" name="notes" class="form-control" value="{{ old('notes') }}" maxlength="2000">
                    </div>

                    <div class="col-md-12 form-group">
                        <label class="checkbox-inline" style="display:block;margin-bottom:8px;">
                            <input type="checkbox" name="issue_now" value="1" @checked(old('issue_now', true))>
                            Issue certificate now (PDF + QR) using the selected template
                        </label>
                        <label class="checkbox-inline" style="display:block;">
                            <input type="checkbox" name="send_email" value="1" @checked(old('send_email', true))>
                            Email PDF to the student(s)
                        </label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" @disabled($templates->isEmpty())>Issue certificate</button>
                <a href="{{ route('admin.certificates.index') }}" class="btn btn-white">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
@push('style')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.select2-container { width: 100% !important; }
.select2-container .select2-selection--single { height: 34px; }
.select2-container .select2-selection--single .select2-selection__rendered { line-height: 32px; }
.select2-container .select2-selection--single .select2-selection__arrow { height: 32px; }
</style>
@endpush
@push('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(function () {
    function initSearchSelects() {
        $('.js-search-select').each(function () {
            var $el = $(this);
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.select2('destroy');
            }
            $el.select2({
                placeholder: $el.data('placeholder') || 'Type to find',
                allowClear: true,
                width: '100%'
            });
        });
    }

    function syncTarget() {
        var type = $('input[name="target_type"]:checked').val() || 'student';
        $('.js-target-student').toggle(type === 'student');
        $('.js-target-batch').toggle(type === 'batch');
        $('.js-target-student').find('input, select').prop('disabled', type !== 'student');
        $('.js-target-batch').find('input, select').prop('disabled', type !== 'batch');
        syncCourseMode();
        initSearchSelects();
    }

    function syncCourseMode() {
        var type = $('input[name="target_type"]:checked').val() || 'student';
        var mode = $('input[name="course_mode"]:checked').val() || 'select';
        var custom = type === 'student' && mode === 'custom';
        $('.js-course-select').toggle(!custom);
        $('.js-course-custom').toggle(custom);
        $('#courseSelect').prop('disabled', type !== 'student' || custom);
        $('.js-course-custom input').prop('disabled', !custom);
    }

    function applyTemplateDefaults() {
        var $opt = $('#templateSelect option:selected');
        var hours = $opt.data('total-hours') || '';
        var cpd = $opt.data('cpd-credits') || '';
        var cpe = $opt.data('cpe-credits') || '';
        var $hours = $('.js-cert-total-hours');
        var $cpd = $('.js-cert-cpd-credits');
        var $cpe = $('.js-cert-cpe-credits');
        if ($hours.val() === '' && hours !== '') $hours.val(hours);
        if ($cpd.val() === '' && cpd !== '') $cpd.val(cpd);
        if ($cpe.val() === '' && cpe !== '') $cpe.val(cpe);
        if ($hours.val() !== '' && ($cpd.val() === '' || $cpe.val() === '')) {
            var parsed = String($hours.val()).match(/-?\d+(?:\.\d+)?/);
            if (parsed) {
                var minutes = parseFloat(parsed[0]) * 60;
                if ($cpd.val() === '') $cpd.val(String(Math.round((minutes / 60) * 100) / 100));
                if ($cpe.val() === '') $cpe.val(String(Math.round((minutes / 50) * 100) / 100));
            }
        }
    }

    $('input[name="target_type"]').on('change', syncTarget);
    $('input[name="course_mode"]').on('change', syncCourseMode);
    $('#templateSelect').on('change', applyTemplateDefaults);
    syncTarget();
    if (!$('.js-cert-total-hours').val()) {
        applyTemplateDefaults();
    }
});
</script>
@include('admin.certificates.partials.credit-script')
@endpush
