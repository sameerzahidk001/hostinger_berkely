@php
    $creditPrefix = $creditPrefix ?? '';
    $totalHours = old('total_hours', $totalHours ?? '');
    $cpdCredits = old('cpd_hours', $cpdCredits ?? '');
    $cpeCredits = old('cpe_credits', $cpeCredits ?? '');
    $creditsRequired = $creditsRequired ?? false;
@endphp
<div class="col-md-4 form-group">
    <label>Total Hours{{ $creditsRequired ? ' *' : '' }}</label>
    <input type="text" name="total_hours" class="form-control js-cert-total-hours" value="{{ $totalHours }}" placeholder="e.g. 30" @if($creditsRequired) required @endif>
    <p class="help-block text-muted m-b-none">1 CPD Credit = 60 minutes. 1 CPE Credit = 50 minutes.</p>
</div>
<div class="col-md-4 form-group">
    <label>CPD Credits{{ $creditsRequired ? ' *' : '' }}</label>
    <input type="text" name="cpd_hours" class="form-control js-cert-cpd-credits" value="{{ $cpdCredits }}" placeholder="e.g. 30" @if($creditsRequired) required @endif>
</div>
<div class="col-md-4 form-group">
    <label>CPE Credits{{ $creditsRequired ? ' *' : '' }}</label>
    <input type="text" name="cpe_credits" class="form-control js-cert-cpe-credits" value="{{ $cpeCredits }}" placeholder="e.g. 36" @if($creditsRequired) required @endif>
</div>
