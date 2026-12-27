@php
    \App\Models\EventLivestream::ensureTable();
    $livestreams = $event->livestreams ?? collect();
@endphp
<div class="ibox" id="livestreams">
    <div class="ibox-title">
        <h5>10. Livestream Gallery</h5>
        <span class="pull-right text-muted">Online conferences — YouTube / LinkedIn / Facebook</span>
    </div>
    <div class="ibox-content">
        <p class="text-muted">
            Add a livestream or replay as a link or as embedded code. The public <strong>Livestream Gallery</strong> tab appears for
            <strong>online conferences</strong> when at least one public item is saved.
            The video plays in a large centered player.
        </p>

        <div style="margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #eee;">
            <h4>+ Add livestream</h4>
            <form method="POST" action="{{ route('admin.events.livestreams.store', $event->id) }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-2 form-group">
                        <label>Platform *</label>
                        <select name="platform" class="form-control js-type-find" required>
                            @foreach(\App\Models\EventLivestream::PLATFORMS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Title</label>
                        <input name="title" class="form-control" placeholder="Opening keynote live">
                    </div>
                    <div class="col-md-5 form-group">
                        <label>Link</label>
                        <input name="source_url" class="form-control" placeholder="https://youtube.com/watch?v=…">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Sort</label>
                        <input type="number" name="sort_order" class="form-control" value="0" min="0">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12 form-group">
                        <label>Embedded code</label>
                        <textarea name="embed_code" class="form-control" rows="3" placeholder="Paste iframe embed code if you have it. Use a link or embedded code."></textarea>
                        <p class="help-block">Add either a link or embedded code. If both are added, the embedded code is used for playback.</p>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Upload thumbnail</label>
                        <input type="file" name="thumbnail_file" class="form-control" accept="image/*">
                    </div>
                    <div class="col-md-5 form-group">
                        <label>Or thumbnail URL (optional)</label>
                        <input name="thumbnail_url" class="form-control" placeholder="Leave blank for YouTube auto thumbnail">
                    </div>
                    <div class="col-md-3 form-group" style="padding-top:28px;">
                        <label><input type="checkbox" name="is_public" value="1" checked> Public</label>
                        <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Add livestream</button></div>
                    </div>
                </div>
            </form>
        </div>

        @forelse($livestreams as $item)
            <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                <form method="POST" action="{{ route('admin.events.livestreams.update', [$event->id, $item->id]) }}" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="row">
                        <div class="col-md-2 form-group">
                            <label>Platform</label>
                            <select name="platform" class="form-control js-type-find" required>
                                @foreach(\App\Models\EventLivestream::PLATFORMS as $value => $label)
                                    <option value="{{ $value }}" @selected($item->platform === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Title</label>
                            <input name="title" class="form-control" value="{{ $item->title }}">
                        </div>
                        <div class="col-md-5 form-group">
                            <label>Link</label>
                            <input name="source_url" class="form-control" value="{{ $item->source_url }}">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Sort</label>
                            <input type="number" name="sort_order" class="form-control" value="{{ $item->sort_order }}" min="0">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 form-group">
                            <label>Embedded code</label>
                            <textarea name="embed_code" class="form-control" rows="3">{{ method_exists($item, 'embedCode') ? $item->embedCode() : '' }}</textarea>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Upload thumbnail</label>
                            <input type="file" name="thumbnail_file" class="form-control" accept="image/*">
                            @if($item->resolvedThumbnailUrl())
                                <div style="margin-top:8px;">
                                    <img src="{{ $item->resolvedThumbnailUrl() }}" alt="" style="max-height:64px;max-width:120px;object-fit:cover;background:#f8f8f8;">
                                </div>
                            @endif
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Or thumbnail URL</label>
                            <input name="thumbnail_url" class="form-control" value="{{ preg_match('#^https?://#i', (string) $item->thumbnail_url) ? $item->thumbnail_url : '' }}">
                        </div>
                        <div class="col-md-2 form-group" style="padding-top:28px;">
                            <label><input type="checkbox" name="is_public" value="1" {{ $item->is_public ? 'checked' : '' }}> Public</label>
                        </div>
                        <div class="col-md-2 form-group" style="padding-top:28px;">
                            <button class="btn btn-primary btn-sm">Save</button>
                        </div>
                    </div>
                </form>
                <form method="POST" action="{{ route('admin.events.livestreams.destroy', [$event->id, $item->id]) }}" onsubmit="return confirm('Remove this livestream?');" style="margin-top:6px;">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-xs">Delete</button>
                </form>
            </div>
        @empty
            <p class="text-muted mb-0">No livestreams yet.</p>
        @endforelse
    </div>
</div>
