@php
    $selectedIds = array_map('intval', $selectedIds ?? []);
    $selectedRoles = is_array($selectedRoles ?? null) ? $selectedRoles : [];
    $pickerId = $pickerId ?? ('speaker-slot-' . uniqid());
    $speakerTypes = \App\Models\EventAgendaSession::SPEAKER_TYPES;
@endphp
@if(($speakerChoices ?? collect())->isNotEmpty())
    <div class="speaker-slot-picker" data-picker="{{ $pickerId }}">
        <input type="text" class="form-control input-sm speaker-slot-filter" placeholder="Type to find speaker" style="margin-bottom:8px;max-width:320px;">
        <div class="speaker-slot-grid">
            @foreach($speakerChoices as $sp)
                @php
                    $isSelected = in_array((int) $sp->id, $selectedIds, true);
                    $role = \App\Models\EventAgendaSession::normalizeSpeakerType($selectedRoles[$sp->id] ?? $selectedRoles[(string) $sp->id] ?? 'speaker');
                @endphp
                <div class="speaker-slot-card speaker-slot-option" data-name="{{ strtolower($sp->name . ' ' . $sp->job_title . ' ' . $sp->organisation) }}">
                    <div class="speaker-slot-photo">
                        @if($sp->photoUrl())
                            <img src="{{ $sp->photoUrl() }}" alt="{{ $sp->name }}">
                        @else
                            <div class="speaker-slot-fallback">{{ mb_strtoupper(mb_substr($sp->name, 0, 1)) }}</div>
                        @endif
                    </div>
                    <label class="speaker-slot-type-label">Speaker type</label>
                    <select name="speaker_types[{{ $sp->id }}]" class="form-control input-sm js-type-find" data-placeholder="Type to find speaker type">
                        @foreach($speakerTypes as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}" @selected($role === $typeKey)>{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    <label class="speaker-slot-name">
                        <input type="checkbox" name="speaker_ids[]" value="{{ $sp->id }}" {{ $isSelected ? 'checked' : '' }}>
                        {{ $sp->name }}
                    </label>
                    @if($sp->job_title || $sp->organisation)
                        <div class="speaker-slot-meta">{{ trim(($sp->job_title ? $sp->job_title : '') . ($sp->organisation ? (($sp->job_title ? ', ' : '') . $sp->organisation) : '')) }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@else
    <p class="text-muted" style="margin:0;">Add speakers in <a href="{{ route('admin.events.speaker-library.index') }}">Events Hub → Speakers</a>, then choose them here.</p>
@endif
