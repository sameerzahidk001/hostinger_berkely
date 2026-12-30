@php
    $totalHours = old('total_hours', $totalHours ?? '');
    $cpdCredits = old('cpd_hours', $cpdCredits ?? '');
    $cpeCredits = old('cpe_credits', $cpeCredits ?? '');
    $creditsRequired = $creditsRequired ?? false;
    $durationParts = function_exists('certificate_duration_parts')
        ? certificate_duration_parts($totalHours)
        : ['hours' => $totalHours, 'minutes' => ''];
    $storedDuration = function_exists('certificate_format_duration') && $totalHours !== ''
        ? certificate_format_duration($totalHours)
        : $totalHours;
@endphp
<div class="col-md-4 form-group">
    <label>Total Hours{{ $creditsRequired ? ' *' : '' }}</label>
    <div style="display:flex;gap:8px;">
        <input type="number" min="0" step="1" class="form-control js-cert-hour-part" value="{{ old('total_hour_part', $durationParts['hours']) }}" placeholder="Hours" @if($creditsRequired) required @endif>
        <input type="number" min="0" max="59" step="1" class="form-control js-cert-minute-part" value="{{ old('total_minute_part', $durationParts['minutes'] !== '' ? $durationParts['minutes'] : '0') }}" placeholder="Minutes">
    </div>
    <input type="hidden" name="total_hours" class="js-cert-total-hours" value="{{ $storedDuration }}">
    <p class="help-block text-muted m-b-none">Enter hours and minutes. 1 CPD Credit = 60 minutes. 1 CPE Credit = 50 minutes.</p>
</div>
<div class="col-md-4 form-group">
    <label>CPD Credits{{ $creditsRequired ? ' *' : '' }}</label>
    <input type="text" name="cpd_hours" class="form-control js-cert-cpd-credits" value="{{ $cpdCredits }}" placeholder="e.g. 30" @if($creditsRequired) required @endif>
</div>
<div class="col-md-4 form-group">
    <label>CPE Credits{{ $creditsRequired ? ' *' : '' }}</label>
    <input type="text" name="cpe_credits" class="form-control js-cert-cpe-credits" value="{{ $cpeCredits }}" placeholder="e.g. 36" @if($creditsRequired) required @endif>
</div>
