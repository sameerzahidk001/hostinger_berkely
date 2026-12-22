<div class="ibox" id="agenda">
    <div class="ibox-title">
        <h5>Agenda</h5>
        <a href="#add-session" class="btn btn-primary btn-xs pull-right">+ Add</a>
    </div>
    <div class="ibox-content">
        <div id="add-session" style="margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #eee;">
            <h4>+ Add session</h4>
            <form method="POST" action="{{ route('admin.events.agenda.store', $event->id) }}">
                @csrf
                <div class="row">
                    <div class="col-md-3 form-group"><label>Day</label><input type="date" name="day_date" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>Start</label><input name="starts_at" class="form-control" placeholder="09:00"></div>
                    <div class="col-md-2 form-group"><label>End</label><input name="ends_at" class="form-control" placeholder="10:00"></div>
                    <div class="col-md-5 form-group"><label>Title *</label><input name="title" class="form-control" required></div>
                </div>
                <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                <div class="row">
                    <div class="col-md-4 form-group"><label>Room / track</label><input name="room" class="form-control" placeholder="Room"></div>
                    <div class="col-md-4 form-group"><label>Track</label><input name="track" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>Sort</label><input type="number" name="sort_order" class="form-control" value="0"></div>
                </div>
                <div class="form-group">
                    <label>Speakers for this time slot</label>
                    @if(($speakerChoices ?? collect())->isNotEmpty())
                        <div>
                            @foreach($speakerChoices as $sp)
                                <label class="checkbox-inline" style="margin-right:10px;">
                                    <input type="checkbox" name="speaker_ids[]" value="{{ $sp->id }}"> {{ $sp->name }}
                                </label>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted" style="margin:0;">Add speakers in <a href="{{ route('admin.events.speaker-library.index') }}">Events Hub → Speakers</a>, then choose them here.</p>
                    @endif
                </div>
                <button class="btn btn-primary btn-sm">Add session</button>
            </form>
        </div>

        @forelse($event->agendaSessions as $session)
            <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                <form method="POST" action="{{ route('admin.events.agenda.update', [$event->id, $session->id]) }}">
                    @csrf @method('PUT')
                    <div class="row">
                        <div class="col-md-3 form-group"><label>Day</label><input type="date" name="day_date" class="form-control" value="{{ optional($session->day_date)->format('Y-m-d') }}"></div>
                        <div class="col-md-2 form-group"><label>Start</label><input name="starts_at" class="form-control" value="{{ $session->starts_at }}"></div>
                        <div class="col-md-2 form-group"><label>End</label><input name="ends_at" class="form-control" value="{{ $session->ends_at }}"></div>
                        <div class="col-md-5 form-group"><label>Title</label><input name="title" class="form-control" required value="{{ $session->title }}"></div>
                    </div>
                    <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="2">{{ $session->description }}</textarea></div>
                    <div class="row">
                        <div class="col-md-4 form-group"><label>Room</label><input name="room" class="form-control" value="{{ $session->room }}"></div>
                        <div class="col-md-4 form-group"><label>Track</label><input name="track" class="form-control" value="{{ $session->track }}"></div>
                        <div class="col-md-2 form-group"><label>Sort</label><input type="number" name="sort_order" class="form-control" value="{{ $session->sort_order }}"></div>
                    </div>
                    <div class="form-group">
                        <label>Speakers for this time slot</label>
                        @if(($speakerChoices ?? collect())->isNotEmpty())
                            <div>
                                @foreach($speakerChoices as $sp)
                                    <label class="checkbox-inline" style="margin-right:10px;">
                                        <input type="checkbox" name="speaker_ids[]" value="{{ $sp->id }}"
                                            {{ in_array((int)$sp->id, array_map('intval', $session->speaker_ids ?? []), true) ? 'checked' : '' }}>
                                        {{ $sp->name }}
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted" style="margin:0;">Add speakers in <a href="{{ route('admin.events.speaker-library.index') }}">Events Hub → Speakers</a>, then choose them here.</p>
                        @endif
                    </div>
                    <button class="btn btn-primary btn-sm">Save</button>
                </form>
                <form method="POST" action="{{ route('admin.events.agenda.destroy', [$event->id, $session->id]) }}" style="margin-top:6px;" onsubmit="return confirm('Remove session?');">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-xs">Delete</button>
                </form>
            </div>
        @empty
            <p class="text-muted">No agenda sessions yet.</p>
        @endforelse
    </div>
</div>
