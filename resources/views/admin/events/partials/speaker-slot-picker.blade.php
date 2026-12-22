@php
    $selectedIds = array_map('intval', $selectedIds ?? []);
    $pickerId = $pickerId ?? ('speaker-slot-' . uniqid());
@endphp
@if(($speakerChoices ?? collect())->isNotEmpty())
    <div class="speaker-slot-picker" data-picker="{{ $pickerId }}">
        <input type="text" class="form-control input-sm speaker-slot-filter" placeholder="Filter speakers" style="margin-bottom:8px;max-width:320px;">
        <div style="max-height:180px;overflow:auto;border:1px solid #e7eaec;padding:8px;">
            @foreach($speakerChoices as $sp)
                <label class="speaker-slot-option" data-name="{{ strtolower($sp->name . ' ' . $sp->job_title . ' ' . $sp->organisation) }}" style="display:block;margin:0 0 4px;font-weight:normal;">
                    <input type="checkbox" name="speaker_ids[]" value="{{ $sp->id }}"
                        {{ in_array((int) $sp->id, $selectedIds, true) ? 'checked' : '' }}>
                    {{ $sp->name }}
                    @if($sp->job_title || $sp->organisation)
                        <span class="text-muted"> — {{ trim(($sp->job_title ? $sp->job_title : '') . ($sp->organisation ? (($sp->job_title ? ', ' : '') . $sp->organisation) : '')) }}</span>
                    @endif
                </label>
            @endforeach
        </div>
    </div>
@else
    <p class="text-muted" style="margin:0;">Add speakers in <a href="{{ route('admin.events.speaker-library.index') }}">Events Hub → Speakers</a>, then choose them here.</p>
@endif
