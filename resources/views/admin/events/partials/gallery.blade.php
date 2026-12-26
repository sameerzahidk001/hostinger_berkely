<div class="ibox" id="gallery">
    <div class="ibox-title"><h5>Gallery (Zoho WorkDrive links)</h5></div>
    <div class="ibox-content">
        <p class="text-muted">Add image or video URLs from Zoho WorkDrive (share links). Shown on the public event Gallery tab when “Show Gallery” is enabled.</p>
        <form method="POST" action="{{ route('admin.events.gallery.store', $event->id) }}">
            @csrf
            <div class="row">
                <div class="col-md-2 form-group">
                    <label>Type</label>
                    <select name="media_type" class="form-control js-type-find"><option value="image">Image</option><option value="video">Video</option></select>
                </div>
                <div class="col-md-3 form-group"><label>Title</label><input name="title" class="form-control"></div>
                <div class="col-md-5 form-group"><label>Source / WorkDrive URL *</label><input name="source_url" class="form-control" required placeholder="https://workdrive.zoho.com/..."></div>
                <div class="col-md-2 form-group"><label>Sort</label><input type="number" name="sort_order" class="form-control" value="0"></div>
            </div>
            <div class="row">
                <div class="col-md-4 form-group"><label>WorkDrive file ID</label><input name="workdrive_file_id" class="form-control"></div>
                <div class="col-md-4 form-group"><label>Thumbnail URL</label><input name="thumbnail_url" class="form-control"></div>
                <div class="col-md-4 form-group"><label>Caption</label><input name="caption" class="form-control"></div>
            </div>
            <label><input type="checkbox" name="is_public" value="1" checked> Public</label>
            <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Add gallery item</button></div>
        </form>
        <hr>
        @forelse(($event->galleryItems ?? collect()) as $item)
            <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                <form method="POST" action="{{ route('admin.events.gallery.update', [$event->id, $item->id]) }}">
                    @csrf @method('PUT')
                    <div class="row">
                        <div class="col-md-2 form-group">
                            <label>Type</label>
                            <select name="media_type" class="form-control js-type-find">
                                <option value="image" @selected($item->media_type==='image')>Image</option>
                                <option value="video" @selected($item->media_type==='video')>Video</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group"><label>Title</label><input name="title" class="form-control" value="{{ $item->title }}"></div>
                        <div class="col-md-5 form-group"><label>Source URL</label><input name="source_url" class="form-control" value="{{ $item->source_url }}" required></div>
                        <div class="col-md-2 form-group"><label>Sort</label><input type="number" name="sort_order" class="form-control" value="{{ $item->sort_order }}"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group"><label>WorkDrive file ID</label><input name="workdrive_file_id" class="form-control" value="{{ $item->workdrive_file_id }}"></div>
                        <div class="col-md-4 form-group"><label>Thumbnail</label><input name="thumbnail_url" class="form-control" value="{{ $item->thumbnail_url }}"></div>
                        <div class="col-md-4 form-group"><label>Caption</label><input name="caption" class="form-control" value="{{ $item->caption }}"></div>
                    </div>
                    <label><input type="checkbox" name="is_public" value="1" {{ $item->is_public ? 'checked' : '' }}> Public</label>
                    <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Save</button></div>
                </form>
                <form method="POST" action="{{ route('admin.events.gallery.destroy', [$event->id, $item->id]) }}" onsubmit="return confirm('Remove?');" style="margin-top:6px;">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-xs">Delete</button>
                </form>
            </div>
        @empty
            <p class="text-muted mb-0">No gallery items yet.</p>
        @endforelse
    </div>
</div>
