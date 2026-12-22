@extends('admin.layout.app')
@section('title', 'Event speakers')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>Speakers</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.home') }}">Home</a></li>
            <li><a href="{{ route('admin.events.hub') }}">Events Hub</a></li>
            <li class="active"><strong>Speakers</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="ibox" id="add-speaker">
        <div class="ibox-title"><h5>Add speaker</h5></div>
        <div class="ibox-content">
            <p class="text-muted">Add each speaker once here. On an event, choose the speaker for a time slot.</p>
            <form method="POST" action="{{ route('admin.events.speaker-library.store') }}">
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
                    <label>Bio / affiliations (one per line for agenda bullets)</label>
                    <textarea name="bio" class="form-control" rows="4"></textarea>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group"><label>Photo path</label><input name="photo" class="form-control" placeholder="events/speakers/name.jpg"></div>
                    <div class="col-md-3 form-group"><label>LinkedIn</label><input name="linkedin_url" class="form-control"></div>
                    <div class="col-md-3 form-group"><label>Instagram</label><input name="instagram_url" class="form-control"></div>
                    <div class="col-md-2 form-group"><label>Sort</label><input type="number" name="sort_order" class="form-control" value="0"></div>
                </div>
                <label><input type="checkbox" name="is_public" value="1" checked> Show on public page</label>
                <label style="margin-left:12px;"><input type="checkbox" name="is_featured" value="1"> Featured (host / guest of honour)</label>
                <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Add speaker</button></div>
            </form>
        </div>
    </div>

    <div class="ibox">
        <div class="ibox-title"><h5>Speaker list</h5></div>
        <div class="ibox-content">
            @forelse($speakers as $speaker)
                <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                    @if($speaker->event_id)
                        <p class="text-muted" style="margin-top:0;">Already used on {{ optional($speaker->event)->title ?: 'an event' }}. You can still edit this speaker and choose them on that event’s time slots.</p>
                    @endif
                    <form method="POST" action="{{ route('admin.events.speaker-library.update', $speaker->id) }}">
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
                                <p class="help-block" style="margin:4px 0 0;"><a href="{{ url('/events/speakers/' . $speaker->user_id) }}" target="_blank" rel="noopener">Open public profile</a></p>
                            @endif
                        </div>
                        <div class="row">
                            <div class="col-md-6 form-group"><label>Credentials</label><input name="credentials" class="form-control" value="{{ $speaker->credentials }}"></div>
                            <div class="col-md-6 form-group"><label>Featured role</label><input name="featured_role" class="form-control" value="{{ $speaker->featured_role }}"></div>
                        </div>
                        <div class="form-group">
                            <label>Bio / affiliations (one per line for agenda bullets)</label>
                            <textarea name="bio" class="form-control" rows="4">{{ $speaker->bio }}</textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-3 form-group"><label>Photo path</label><input name="photo" class="form-control" value="{{ $speaker->photo }}"></div>
                            <div class="col-md-3 form-group"><label>LinkedIn</label><input name="linkedin_url" class="form-control" value="{{ $speaker->linkedin_url }}"></div>
                            <div class="col-md-3 form-group"><label>Instagram</label><input name="instagram_url" class="form-control" value="{{ $speaker->instagram_url }}"></div>
                            <div class="col-md-2 form-group"><label>Sort</label><input type="number" name="sort_order" class="form-control" value="{{ $speaker->sort_order }}"></div>
                        </div>
                        <label><input type="checkbox" name="is_public" value="1" {{ $speaker->is_public ? 'checked' : '' }}> Show on public page</label>
                        <label style="margin-left:12px;"><input type="checkbox" name="is_featured" value="1" {{ $speaker->is_featured ? 'checked' : '' }}> Featured</label>
                        <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Save</button></div>
                    </form>
                    <form method="POST" action="{{ route('admin.events.speaker-library.destroy', $speaker->id) }}" style="margin-top:6px;" onsubmit="return confirm('Remove speaker?');">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-xs">Delete</button>
                    </form>
                </div>
            @empty
                <p class="text-muted mb-0">No speakers yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
