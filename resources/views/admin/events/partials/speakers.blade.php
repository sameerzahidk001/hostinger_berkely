<div class="ibox" id="speakers">
    <div class="ibox-title">
        <h5>Speakers</h5>
        <a href="#add-speaker" class="btn btn-primary btn-xs pull-right">+ Add</a>
    </div>
    <div class="ibox-content">
        <div id="add-speaker" style="margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #eee;">
            <h4>+ Add speaker</h4>
            <form method="POST" action="{{ route('admin.events.speakers.store', $event->id) }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-4 form-group"><label>Name *</label><input name="name" class="form-control" required></div>
                    <div class="col-md-4 form-group"><label>Job title</label><input name="job_title" class="form-control"></div>
                    <div class="col-md-4 form-group"><label>Organisation</label><input name="organisation" class="form-control"></div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group"><label>Linked Event User ID</label><input type="number" name="user_id" class="form-control" placeholder="Optional"></div>
                    <div class="col-md-4 form-group"><label>Credentials / education</label><input name="credentials" class="form-control" placeholder="MBA, FCCA…"></div>
                    <div class="col-md-4 form-group"><label>Featured role</label><input name="featured_role" class="form-control" placeholder="host / guest_of_honour"></div>
                </div>
                <div class="form-group">
                    <label>Bio / affiliations</label>
                    <textarea name="bio" class="form-control text-editor" rows="6" placeholder="Write the speaker bio in paragraphs or bullet points."></textarea>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Photo upload</label>
                        <input type="file" name="photo_file" class="form-control" accept="image/*">
                        <input name="photo" class="form-control" placeholder="Or images/events/speakers/name.jpg" style="margin-top:6px;">
                    </div>
                    <div class="col-md-3 form-group"><label>LinkedIn</label><input name="linkedin_url" class="form-control"></div>
                    <div class="col-md-3 form-group"><label>Instagram</label><input name="instagram_url" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>Sort</label><input type="number" name="sort_order" class="form-control" value="0"></div>
                </div>
                <label><input type="checkbox" name="is_public" value="1" checked> Show on public page</label>
                <label style="margin-left:12px;"><input type="checkbox" name="is_featured" value="1"> Featured (host / guest of honour)</label>
                <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Add speaker</button></div>
            </form>
        </div>

        @forelse($event->speakers as $speaker)
            <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                <form method="POST" action="{{ route('admin.events.speakers.update', [$event->id, $speaker->id]) }}" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="row">
                        <div class="col-md-4 form-group"><label>Name</label><input name="name" class="form-control" required value="{{ $speaker->name }}"></div>
                        <div class="col-md-4 form-group"><label>Job title</label><input name="job_title" class="form-control" value="{{ $speaker->job_title }}"></div>
                        <div class="col-md-4 form-group"><label>Organisation</label><input name="organisation" class="form-control" value="{{ $speaker->organisation }}"></div>
                    </div>
                    <div class="form-group">
                        <label>Linked Event User ID</label>
                        <input type="number" name="user_id" class="form-control" value="{{ $speaker->user_id }}" placeholder="Optional">
                        @if($speaker->user_id)
                            <p class="help-block" style="margin:4px 0 0;"><a href="{{ route('events.speakers.show', $speaker->user_id) }}" target="_blank">Open public profile</a></p>
                        @endif
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group"><label>Credentials</label><input name="credentials" class="form-control" value="{{ $speaker->credentials }}"></div>
                        <div class="col-md-6 form-group"><label>Featured role</label><input name="featured_role" class="form-control" value="{{ $speaker->featured_role }}"></div>
                    </div>
                    <div class="form-group">
                        <label>Bio / affiliations</label>
                        <textarea name="bio" class="form-control text-editor" rows="6">{!! $speaker->bio !!}</textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>Photo upload</label>
                            <input type="file" name="photo_file" class="form-control" accept="image/*">
                            <input name="photo" class="form-control" value="{{ $speaker->photo }}" placeholder="Or photo path" style="margin-top:6px;">
                            @if($speaker->photoUrl())
                                <img src="{{ $speaker->photoUrl() }}" alt="" style="max-height:72px;margin-top:6px;object-fit:cover;">
                            @endif
                        </div>
                        <div class="col-md-3 form-group"><label>LinkedIn</label><input name="linkedin_url" class="form-control" value="{{ $speaker->linkedin_url }}"></div>
                        <div class="col-md-3 form-group"><label>Instagram</label><input name="instagram_url" class="form-control" value="{{ $speaker->instagram_url }}"></div>
                        <div class="col-md-2 form-group"><label>Sort</label><input type="number" name="sort_order" class="form-control" value="{{ $speaker->sort_order }}"></div>
                    </div>
                    <label><input type="checkbox" name="is_public" value="1" {{ $speaker->is_public ? 'checked' : '' }}> Show on public page</label>
                    <label style="margin-left:12px;"><input type="checkbox" name="is_featured" value="1" {{ $speaker->is_featured ? 'checked' : '' }}> Featured</label>
                    <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Save</button></div>
                </form>
                <form method="POST" action="{{ route('admin.events.speakers.destroy', [$event->id, $speaker->id]) }}" style="margin-top:6px;" onsubmit="return confirm('Remove speaker?');">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-xs">Delete</button>
                </form>
            </div>
        @empty
            <p class="text-muted">No speakers yet.</p>
        @endforelse
    </div>
</div>
