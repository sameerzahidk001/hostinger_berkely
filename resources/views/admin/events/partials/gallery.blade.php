@php
    $gallerySections = $event->gallerySections ?? collect();
    $unsectionedItems = ($event->galleryItems ?? collect())->filter(fn ($item) => empty($item->section_id));
    $speakerChoices = $speakerChoices ?? collect();
    $memberChoices = $memberChoices ?? collect();
@endphp
<div class="ibox" id="gallery">
    <div class="ibox-title"><h5>Gallery</h5></div>
    <div class="ibox-content">
        <p class="text-muted">Add as many sections as you need. Each heading shows 4 items in a row on the public page. Tick <strong>Show Gallery</strong> in Public page, then save the event.</p>

        <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:16px;background:#fafafa;">
            <h4 style="margin-top:0;">Add a section</h4>
            <form method="POST" action="{{ route('admin.events.gallery.sections.store', $event->id) }}">
                @csrf
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Heading</label>
                        <input name="heading" class="form-control" required placeholder="Testimonial, Media Release, Speakers">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Section type</label>
                        <select name="section_type" class="form-control js-type-find" data-placeholder="Type to find section type">
                            <option value="media">Picture / video items</option>
                            <option value="photos">Pictures gallery</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Pictures gallery style</label>
                        <select name="display_style" class="form-control js-type-find" data-placeholder="Type to find gallery style">
                            @foreach(\App\Models\EventGallerySection::STYLES as $styleKey => $styleLabel)
                                <option value="{{ $styleKey }}">{{ $styleLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <label><input type="checkbox" name="is_public" value="1" checked> Public</label>
                <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Add section</button></div>
            </form>
        </div>

        @forelse($gallerySections as $section)
            <div style="border:1px solid #dfe3e8;padding:14px;margin-bottom:18px;">
                <form method="POST" action="{{ route('admin.events.gallery.sections.update', [$event->id, $section->id]) }}">
                    @csrf @method('PUT')
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Heading</label>
                            <input name="heading" class="form-control" value="{{ $section->heading }}" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Section type</label>
                            <select name="section_type" class="form-control js-type-find">
                                <option value="media" @selected($section->section_type === 'media')>Picture / video items</option>
                                <option value="photos" @selected($section->section_type === 'photos')>Pictures gallery</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Pictures gallery style</label>
                            <select name="display_style" class="form-control js-type-find">
                                @foreach(\App\Models\EventGallerySection::STYLES as $styleKey => $styleLabel)
                                    <option value="{{ $styleKey }}" @selected($section->styleKey() === $styleKey)>{{ $styleLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Order</label>
                            <input type="number" name="sort_order" class="form-control" value="{{ $section->sort_order }}" min="0">
                        </div>
                    </div>
                    <label><input type="checkbox" name="is_public" value="1" {{ $section->is_public ? 'checked' : '' }}> Public</label>
                    <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Save section</button></div>
                </form>
                <form method="POST" action="{{ route('admin.events.gallery.sections.destroy', [$event->id, $section->id]) }}" onsubmit="return confirm('Remove this section and its items?');" style="margin-top:6px;">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-xs">Delete section</button>
                </form>

                <hr>
                @if($section->isPhotos())
                    <h5>Add pictures</h5>
                    <p class="text-muted">Upload pictures, or paste Zoho Drive links, one URL per line.</p>
                    <form method="POST" action="{{ route('admin.events.gallery.store', $event->id) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="section_id" value="{{ $section->id }}">
                        <input type="hidden" name="media_type" value="image">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Upload pictures</label>
                                <input type="file" name="photo_files[]" class="form-control" accept="image/*" multiple>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Zoho Drive URLs</label>
                                <textarea name="source_urls" class="form-control" rows="3" placeholder="https://workdrive.zoho.com/..."></textarea>
                            </div>
                        </div>
                        <button class="btn btn-primary btn-sm">Add pictures</button>
                    </form>
                    <div class="row" style="margin-top:14px;">
                        @forelse($section->items as $item)
                            <div class="col-md-3" style="margin-bottom:12px;">
                                <div style="border:1px solid #e7eaec;padding:8px;">
                                    @if($item->thumbUrl())
                                        <img src="{{ $item->thumbUrl() }}" alt="{{ $item->title }}" style="width:100%;height:110px;object-fit:cover;display:block;margin-bottom:8px;">
                                    @endif
                                    <form method="POST" action="{{ route('admin.events.gallery.update', [$event->id, $item->id]) }}" enctype="multipart/form-data">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="section_id" value="{{ $section->id }}">
                                        <div class="form-group"><label>Title</label><input name="title" class="form-control input-sm" value="{{ $item->title }}"></div>
                                        <div class="form-group"><label>Zoho Drive URL</label><input name="source_url" class="form-control input-sm" value="{{ $item->file_path ? '' : $item->source_url }}"></div>
                                        <div class="form-group"><label>Replace upload</label><input type="file" name="media_file" class="form-control input-sm" accept="image/*"></div>
                                        <div class="form-group"><label>Order</label><input type="number" name="sort_order" class="form-control input-sm" value="{{ $item->sort_order }}" min="0"></div>
                                        <label><input type="checkbox" name="is_public" value="1" {{ $item->is_public ? 'checked' : '' }}> Public</label>
                                        <div style="margin-top:6px;"><button class="btn btn-primary btn-xs">Save</button></div>
                                    </form>
                                    <form method="POST" action="{{ route('admin.events.gallery.destroy', [$event->id, $item->id]) }}" onsubmit="return confirm('Remove this picture?');" style="margin-top:6px;">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-xs">Delete</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="col-md-12"><p class="text-muted mb-0">No pictures in this section yet.</p></div>
                        @endforelse
                    </div>
                @else
                    <h5>Add picture or video</h5>
                    <form method="POST" action="{{ route('admin.events.gallery.store', $event->id) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="section_id" value="{{ $section->id }}">
                        <div class="row">
                            <div class="col-md-3 form-group">
                                <label>Picture / Video</label>
                                <select name="media_type" class="form-control js-type-find">
                                    <option value="video">Video</option>
                                    <option value="image">Picture</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Upload file</label>
                                <input type="file" name="media_file" class="form-control" accept="image/*,video/mp4,video/webm,video/quicktime">
                            </div>
                            <div class="col-md-5 form-group">
                                <label>Or Zoho Drive / YouTube URL</label>
                                <input name="source_url" class="form-control" placeholder="https://workdrive.zoho.com/... or YouTube">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>Title</label>
                                <input name="title" class="form-control" placeholder="Welcome Speech">
                            </div>
                            <div class="col-md-5 form-group">
                                <label>Member or speaker (optional)</label>
                                <select name="person" class="form-control js-type-find" data-placeholder="Type to find member or speaker">
                                    <option value="">None</option>
                                    @if($speakerChoices->isNotEmpty())
                                        <optgroup label="Speakers">
                                            @foreach($speakerChoices as $speaker)
                                                <option value="speaker:{{ $speaker->id }}">{{ $speaker->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                    @if($memberChoices->isNotEmpty())
                                        <optgroup label="Members">
                                            @foreach($memberChoices as $member)
                                                <option value="member:{{ $member->id }}">{{ $member->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Thumbnail URL</label>
                                <input name="thumbnail_url" class="form-control" placeholder="Optional">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control text-editor" rows="4"></textarea>
                        </div>
                        <label><input type="checkbox" name="is_public" value="1" checked> Public</label>
                        <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Add item</button></div>
                    </form>

                    @forelse($section->items as $item)
                        <div style="border:1px solid #e7eaec;padding:12px;margin-top:12px;">
                            <form method="POST" action="{{ route('admin.events.gallery.update', [$event->id, $item->id]) }}" enctype="multipart/form-data">
                                @csrf @method('PUT')
                                <input type="hidden" name="section_id" value="{{ $section->id }}">
                                <div class="row">
                                    <div class="col-md-3 form-group">
                                        <label>Picture / Video</label>
                                        <select name="media_type" class="form-control js-type-find">
                                            <option value="video" @selected($item->media_type === 'video')>Video</option>
                                            <option value="image" @selected($item->media_type === 'image')>Picture</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Replace upload</label>
                                        <input type="file" name="media_file" class="form-control" accept="image/*,video/mp4,video/webm,video/quicktime">
                                    </div>
                                    <div class="col-md-5 form-group">
                                        <label>Zoho Drive / YouTube URL</label>
                                        <input name="source_url" class="form-control" value="{{ $item->file_path ? '' : $item->source_url }}">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4 form-group">
                                        <label>Title</label>
                                        <input name="title" class="form-control" value="{{ $item->title }}">
                                    </div>
                                    <div class="col-md-5 form-group">
                                        <label>Member or speaker (optional)</label>
                                        <select name="person" class="form-control js-type-find" data-placeholder="Type to find member or speaker">
                                            <option value="">None</option>
                                            @if($speakerChoices->isNotEmpty())
                                                <optgroup label="Speakers">
                                                    @foreach($speakerChoices as $speaker)
                                                        <option value="speaker:{{ $speaker->id }}" @selected($item->personValue() === 'speaker:'.$speaker->id)>{{ $speaker->name }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                            @if($memberChoices->isNotEmpty())
                                                <optgroup label="Members">
                                                    @foreach($memberChoices as $member)
                                                        <option value="member:{{ $member->id }}" @selected($item->personValue() === 'member:'.$member->id)>{{ $member->name }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                        </select>
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label>Thumbnail URL</label>
                                        <input name="thumbnail_url" class="form-control" value="{{ $item->thumbnail_url }}">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea name="description" class="form-control text-editor" rows="4">{{ $item->description ?: $item->caption }}</textarea>
                                </div>
                                <label><input type="checkbox" name="is_public" value="1" {{ $item->is_public ? 'checked' : '' }}> Public</label>
                                <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Save item</button></div>
                            </form>
                            <form method="POST" action="{{ route('admin.events.gallery.destroy', [$event->id, $item->id]) }}" onsubmit="return confirm('Remove this item?');" style="margin-top:6px;">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-xs">Delete</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-muted" style="margin-top:12px;">No items in this section yet.</p>
                    @endforelse
                @endif
            </div>
        @empty
            <p class="text-muted">No gallery sections yet. Add a heading first, then add pictures or videos under it.</p>
        @endforelse

        @if($unsectionedItems->isNotEmpty())
            <hr>
            <h4>Existing gallery items</h4>
            <p class="text-muted">These items were added before sections. They still show on the public page. You can move each one into a section.</p>
            @foreach($unsectionedItems as $item)
                <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                    <form method="POST" action="{{ route('admin.events.gallery.update', [$event->id, $item->id]) }}" enctype="multipart/form-data">
                        @csrf @method('PUT')
                        <div class="row">
                            <div class="col-md-3 form-group">
                                <label>Move to section</label>
                                <select name="section_id" class="form-control js-type-find" data-placeholder="Type to find section">
                                    <option value="">Keep without a section</option>
                                    @foreach($gallerySections as $section)
                                        <option value="{{ $section->id }}">{{ $section->heading }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2 form-group">
                                <label>Picture / Video</label>
                                <select name="media_type" class="form-control js-type-find">
                                    <option value="image" @selected($item->media_type === 'image')>Picture</option>
                                    <option value="video" @selected($item->media_type === 'video')>Video</option>
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Zoho Drive / YouTube URL</label>
                                <input name="source_url" class="form-control" value="{{ $item->source_url }}">
                            </div>
                            <div class="col-md-3 form-group">
                                <label>Title</label>
                                <input name="title" class="form-control" value="{{ $item->title }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control text-editor" rows="3">{{ $item->description ?: $item->caption }}</textarea>
                        </div>
                        <label><input type="checkbox" name="is_public" value="1" {{ $item->is_public ? 'checked' : '' }}> Public</label>
                        <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Save item</button></div>
                    </form>
                    <form method="POST" action="{{ route('admin.events.gallery.destroy', [$event->id, $item->id]) }}" onsubmit="return confirm('Remove?');" style="margin-top:6px;">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-xs">Delete</button>
                    </form>
                </div>
            @endforeach
        @endif
    </div>
</div>
