@php
    $eventTz = $event->timezone ?: config('app.timezone');
    $eventStartDay = $event->starts_at ? $event->starts_at->copy()->timezone($eventTz)->format('Y-m-d') : '';
    $eventEndDay = $event->ends_at ? $event->ends_at->copy()->timezone($eventTz)->format('Y-m-d') : $eventStartDay;
    $eventMultiDay = $eventStartDay !== '' && $eventEndDay !== '' && $eventStartDay !== $eventEndDay;
    $sessions = $event->agendaSessions;
@endphp
<style>
.agenda-session-grid { width:100%; }
.agenda-session-grid th, .agenda-session-grid td { vertical-align:top; }
.agenda-speaker-mini-grid { display:flex; flex-wrap:wrap; gap:10px; }
.agenda-speaker-mini { width:108px; text-align:center; }
.agenda-speaker-mini img, .agenda-speaker-mini .agenda-speaker-mini-fallback {
    width:72px; height:86px; object-fit:cover; object-position:top; display:block; margin:0 auto 4px; background:#eef2f7;
}
.agenda-speaker-mini-fallback { line-height:86px; font-weight:700; color:#000435; }
.agenda-speaker-mini-type { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.03em; }
.agenda-speaker-mini-name { font-size:12px; line-height:1.3; }
.speaker-slot-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:12px; max-height:420px; overflow:auto; border:1px solid #e7eaec; padding:10px; }
.speaker-slot-card { border:1px solid #e7eaec; padding:8px; background:#fff; }
.speaker-slot-photo img, .speaker-slot-fallback { width:100%; height:120px; object-fit:cover; object-position:top; display:block; background:#eef2f7; }
.speaker-slot-fallback { line-height:120px; text-align:center; font-weight:700; color:#000435; }
.speaker-slot-type-label { display:block; margin:8px 0 4px; font-size:12px; }
.speaker-slot-name { display:block; margin:8px 0 0; font-weight:normal; }
.speaker-slot-meta { font-size:11px; color:#888; margin-top:2px; }
.agenda-edit-panel { display:none; margin-top:10px; padding:12px; border:1px solid #e7eaec; background:#fafafa; }
.agenda-edit-panel.is-open { display:block; }
</style>
<div class="ibox" id="agenda">
    <div class="ibox-title">
        <h5>9. Agenda</h5>
        <a href="#add-session" class="btn btn-primary btn-xs pull-right">+ Add</a>
    </div>
    <div class="ibox-content">
        <div id="add-session" style="margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #eee;">
            <h4>+ Add session</h4>
            <form method="POST" action="{{ route('admin.events.agenda.store', $event->id) }}">
                @csrf
                <div class="row">
                    @if($eventMultiDay)
                        <div class="col-md-3 form-group"><label>Day</label><input type="date" name="day_date" class="form-control" value="{{ $eventStartDay }}"></div>
                    @else
                        <input type="hidden" name="day_date" value="{{ $eventStartDay }}">
                    @endif
                    <div class="col-md-2 form-group"><label>Start</label><input name="starts_at" class="form-control" placeholder="09:00"></div>
                    <div class="col-md-2 form-group"><label>End</label><input name="ends_at" class="form-control" placeholder="10:00"></div>
                    <div class="{{ $eventMultiDay ? 'col-md-5' : 'col-md-8' }} form-group"><label>Topic *</label><input name="title" class="form-control" required></div>
                </div>
                <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                <div class="row">
                    <div class="col-md-6 form-group"><label>Room</label><input name="room" class="form-control" placeholder="Room"></div>
                    <div class="col-md-6 form-group"><label>Track</label><input name="track" class="form-control"></div>
                </div>
                <div class="form-group">
                    <label>Speakers for this time slot</label>
                    @include('admin.events.partials.speaker-slot-picker', ['selectedIds' => [], 'selectedRoles' => [], 'pickerId' => 'add-session-speakers'])
                </div>
                <button class="btn btn-primary btn-sm">Add session</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered agenda-session-grid">
                <thead>
                    <tr>
                        @if($eventMultiDay)<th>Day</th>@endif
                        <th>Time</th>
                        <th>Topic</th>
                        <th>Room / track</th>
                        <th>Speakers</th>
                        <th style="width:140px;"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($sessions as $session)
                    @php
                        $linked = $session->linkedSpeakers();
                        $placeBits = array_values(array_filter([trim((string) $session->room), trim((string) $session->track)]));
                    @endphp
                    <tr>
                        @if($eventMultiDay)
                            <td>{{ optional($session->day_date)->format('d M Y') ?: '—' }}</td>
                        @endif
                        <td>{{ $session->timeLabel() ?: 'TBC' }}</td>
                        <td>
                            <strong>{{ $session->title }}</strong>
                            @if(trim((string) $session->description) !== '')
                                <div class="text-muted" style="margin-top:4px;">{{ \Illuminate\Support\Str::limit(strip_tags((string) $session->description), 140) }}</div>
                            @endif
                        </td>
                        <td>{{ $placeBits !== [] ? implode(' · ', $placeBits) : '—' }}</td>
                        <td>
                            @if($linked->isNotEmpty())
                                <div class="agenda-speaker-mini-grid">
                                    @foreach($linked as $sp)
                                        <div class="agenda-speaker-mini">
                                            @if($sp->photoUrl())
                                                <img src="{{ $sp->photoUrl() }}" alt="{{ $sp->name }}">
                                            @else
                                                <div class="agenda-speaker-mini-fallback">{{ mb_strtoupper(mb_substr($sp->name, 0, 1)) }}</div>
                                            @endif
                                            <div class="agenda-speaker-mini-type">{{ $sp->agendaRoleLabel() }}</div>
                                            <div class="agenda-speaker-mini-name">{{ $sp->name }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-muted">No speakers</span>
                            @endif
                        </td>
                        <td>
                            <button type="button" class="btn btn-primary btn-xs js-agenda-edit" data-target="#agenda-edit-{{ $session->id }}">Edit</button>
                            <form method="POST" action="{{ route('admin.events.agenda.destroy', [$event->id, $session->id]) }}" style="display:inline;" onsubmit="return confirm('Remove session?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-xs">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="{{ $eventMultiDay ? 6 : 5 }}">
                            <div class="agenda-edit-panel" id="agenda-edit-{{ $session->id }}">
                                <form method="POST" action="{{ route('admin.events.agenda.update', [$event->id, $session->id]) }}">
                                    @csrf @method('PUT')
                                    <div class="row">
                                        @if($eventMultiDay)
                                            <div class="col-md-3 form-group"><label>Day</label><input type="date" name="day_date" class="form-control" value="{{ optional($session->day_date)->format('Y-m-d') ?: $eventStartDay }}"></div>
                                        @else
                                            <input type="hidden" name="day_date" value="{{ optional($session->day_date)->format('Y-m-d') ?: $eventStartDay }}">
                                        @endif
                                        <div class="col-md-2 form-group"><label>Start</label><input name="starts_at" class="form-control" value="{{ $session->starts_at }}"></div>
                                        <div class="col-md-2 form-group"><label>End</label><input name="ends_at" class="form-control" value="{{ $session->ends_at }}"></div>
                                        <div class="{{ $eventMultiDay ? 'col-md-5' : 'col-md-8' }} form-group"><label>Topic</label><input name="title" class="form-control" required value="{{ $session->title }}"></div>
                                    </div>
                                    <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2">{{ $session->description }}</textarea></div>
                                    <div class="row">
                                        <div class="col-md-6 form-group"><label>Room</label><input name="room" class="form-control" value="{{ $session->room }}"></div>
                                        <div class="col-md-6 form-group"><label>Track</label><input name="track" class="form-control" value="{{ $session->track }}"></div>
                                    </div>
                                    <div class="form-group">
                                        <label>Speakers for this time slot</label>
                                        @include('admin.events.partials.speaker-slot-picker', [
                                            'selectedIds' => $session->speakerIdList(),
                                            'selectedRoles' => $session->speakerRoleMap(),
                                            'pickerId' => 'edit-session-speakers-' . $session->id,
                                        ])
                                    </div>
                                    <button class="btn btn-primary btn-sm">Save</button>
                                    <button type="button" class="btn btn-white btn-sm js-agenda-edit" data-target="#agenda-edit-{{ $session->id }}">Close</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $eventMultiDay ? 6 : 5 }}" class="text-muted">No agenda sessions yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('.speaker-slot-picker').forEach(function (picker) {
    var filter = picker.querySelector('.speaker-slot-filter');
    if (!filter) return;
    filter.addEventListener('input', function () {
        var q = (filter.value || '').toLowerCase().trim();
        picker.querySelectorAll('.speaker-slot-option').forEach(function (row) {
            var name = row.getAttribute('data-name') || '';
            row.style.display = (!q || name.indexOf(q) !== -1) ? '' : 'none';
        });
    });
});
document.querySelectorAll('.js-agenda-edit').forEach(function (button) {
    button.addEventListener('click', function () {
        var panel = document.querySelector(button.getAttribute('data-target'));
        if (!panel) return;
        var open = panel.classList.contains('is-open');
        document.querySelectorAll('.agenda-edit-panel.is-open').forEach(function (other) {
            other.classList.remove('is-open');
        });
        if (!open) {
            panel.classList.add('is-open');
            if (window.initTypeFindSelects) {
                window.initTypeFindSelects(panel);
            }
            panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    });
});
</script>
