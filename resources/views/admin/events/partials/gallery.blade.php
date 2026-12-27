@php
    $gallerySections = $event->gallerySections ?? collect();
    $unsectionedItems = ($event->galleryItems ?? collect())->filter(fn ($item) => empty($item->section_id));
    $speakerChoices = $speakerChoices ?? collect();
    $memberChoices = $memberChoices ?? collect();
    $nextSectionSequence = ((int) $gallerySections->max('sort_order')) + 1;
@endphp
<style>
.gallery-saved-grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; margin-top:14px; }
.gallery-saved-card { border:1px solid #e7eaec; padding:8px; background:#fff; }
.gallery-saved-card img, .gallery-saved-fallback { width:100%; height:110px; object-fit:cover; display:block; background:#eef2f7; margin-bottom:8px; }
.gallery-saved-fallback { line-height:110px; text-align:center; color:#000435; font-weight:700; }
.gallery-saved-title { font-weight:700; color:#000435; margin-bottom:4px; }
.gallery-saved-meta { font-size:12px; color:#676a6c; margin-bottom:8px; }
.gallery-edit-panel { display:none; margin-top:10px; padding:12px; border:1px solid #e7eaec; background:#fafafa; }
.gallery-edit-panel.is-open { display:block; }
@media (max-width: 991px) { .gallery-saved-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
@media (max-width: 575px) { .gallery-saved-grid { grid-template-columns:1fr; } }
</style>
<div class="ibox" id="gallery">
    <div class="ibox-title"><h5>11. Gallery</h5></div>
    <div class="ibox-content">
        <p class="text-muted">Add as many sections as you need. Each heading shows 4 items in a row on the public page. Tick <strong>Show Gallery</strong> in Public page, then save the event.</p>

        <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:16px;background:#fafafa;">
            <h4 style="margin-top:0;">Add a section</h4>
            <form method="POST" action="{{ route('admin.events.gallery.sections.store', $event->id) }}">
                @csrf
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Heading</label>
                        <input name="heading" class="form-control" required placeholder="Testimonial, Media Release, Speakers">
                    </div>
                    <div class="col-md-3 form-group">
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
                    <div class="col-md-2 form-group">
                        <label>Sequence</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ $nextSectionSequence }}" min="0">
                    </div>
                </div>
                <label><input type="checkbox" name="is_public" value="1" checked> Public</label>
                <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Add section</button></div>
            </form>
        </div>

        @forelse($gallerySections as $section)
            <div style="border:1px solid #dfe3e8;padding:14px;margin-bottom:18px;">
                <h4 style="margin-top:0;">Sequence {{ $section->sort_order }} · {{ $section->heading }}</h4>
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
                            <label>Sequence</label>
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
                @php $nextItemSequence = ((int) $section->items->max('sort_order')) + 1; @endphp
                @if($section->isPhotos())
                    <h5>Add pictures</h5>
                    <p class="text-muted">Upload pictures, or paste Zoho Drive links, one URL per line.</p>
                    <form method="POST" action="{{ route('admin.events.gallery.store', $event->id) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="section_id" value="{{ $section->id }}">
                        <input type="hidden" name="media_type" value="image">
                        <div class="row">
                            <div class="col-md-5 form-group">
                                <label>Upload pictures</label>
                                <input type="file" name="photo_files[]" class="form-control" accept="image/*" multiple>
                            </div>
                            <div class="col-md-5 form-group">
                                <label>Zoho Drive URLs</label>
                                <textarea name="source_urls" class="form-control" rows="3" placeholder="https://workdrive.zoho.com/..."></textarea>
                            </div>
                            <div class="col-md-2 form-group">
                                <label>Sequence</label>
                                <input type="number" name="sort_order" class="form-control" value="{{ $nextItemSequence }}" min="0">
                            </div>
                        </div>
                        <button class="btn btn-primary btn-sm">Add pictures</button>
                    </form>
                    <div class="gallery-saved-grid">
                        @forelse($section->items as $item)
                            <div class="gallery-saved-card">
                                @if($item->thumbUrl())
                                    <img src="{{ $item->thumbUrl() }}" alt="{{ $item->title }}">
                                @else
                                    <div class="gallery-saved-fallback">Picture</div>
                                @endif
                                <div class="gallery-saved-title">{{ $item->title ?: 'Picture' }}</div>
                                <div class="gallery-saved-meta">Sequence {{ $item->sort_order }}</div>
                                <button type="button" class="btn btn-primary btn-xs js-gallery-edit" data-target="#gallery-edit-{{ $item->id }}">Edit</button>
                                <form method="POST" action="{{ route('admin.events.gallery.destroy', [$event->id, $item->id]) }}" onsubmit="return confirm('Remove this picture?');" style="display:inline;">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-xs">Delete</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-muted mb-0">No pictures in this section yet.</p>
                        @endforelse
                    </div>
                    @foreach($section->items as $item)
                        <div class="gallery-edit-panel" id="gallery-edit-{{ $item->id }}">
                            <form method="POST" action="{{ route('admin.events.gallery.update', [$event->id, $item->id]) }}" enctype="multipart/form-data">
                                @csrf @method('PUT')
                                <input type="hidden" name="section_id" value="{{ $section->id }}">
                                <div class="form-group"><label>Title</label><input name="title" class="form-control" value="{{ $item->title }}"></div>
                                <div class="form-group"><label>Zoho Drive URL</label><input name="source_url" class="form-control" value="{{ $item->file_path ? '' : $item->source_url }}"></div>
                                <div class="form-group"><label>Replace upload</label><input type="file" name="media_file" class="form-control" accept="image/*"></div>
                                <div class="form-group"><label>Sequence</label><input type="number" name="sort_order" class="form-control" value="{{ $item->sort_order }}" min="0"></div>
                                <label><input type="checkbox" name="is_public" value="1" {{ $item->is_public ? 'checked' : '' }}> Public</label>
                                <div style="margin-top:8px;">
                                    <button class="btn btn-primary btn-sm">Save</button>
                                    <button type="button" class="btn btn-white btn-sm js-gallery-edit" data-target="#gallery-edit-{{ $item->id }}">Close</button>
                                </div>
                            </form>
                        </div>
                    @endforeach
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
                            <div class="col-md-4 form-group">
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
                            <div class="col-md-4 form-group">
                                <label>Upload thumbnail</label>
                                <input type="file" name="thumbnail_file" class="form-control" accept="image/*">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>Or thumbnail URL</label>
                                <input name="thumbnail_url" class="form-control" placeholder="Optional">
                            </div>
                            <div class="col-md-2 form-group">
                                <label>Sequence</label>
                                <input type="number" name="sort_order" class="form-control" value="{{ $nextItemSequence }}" min="0">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control text-editor" rows="4"></textarea>
                        </div>
                        <label><input type="checkbox" name="is_public" value="1" checked> Public</label>
                        <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Add item</button></div>
                    </form>

                    <div class="gallery-saved-grid">
                        @forelse($section->items as $item)
                            <div class="gallery-saved-card">
                                @if($item->thumbUrl())
                                    <img src="{{ $item->thumbUrl() }}" alt="{{ $item->title }}">
                                @else
                                    <div class="gallery-saved-fallback">{{ $item->media_type === 'video' ? 'Video' : 'Picture' }}</div>
                                @endif
                                <div class="gallery-saved-title">{{ $item->title ?: ($item->media_type === 'video' ? 'Video' : 'Picture') }}</div>
                                <div class="gallery-saved-meta">Sequence {{ $item->sort_order }}</div>
                                @if($item->personName() !== '')
                                    <div class="gallery-saved-meta">{{ $item->personName() }}</div>
                                @endif
                                <button type="button" class="btn btn-primary btn-xs js-gallery-edit" data-target="#gallery-edit-{{ $item->id }}">Edit</button>
                                <form method="POST" action="{{ route('admin.events.gallery.destroy', [$event->id, $item->id]) }}" onsubmit="return confirm('Remove this item?');" style="display:inline;">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-xs">Delete</button>
                                </form>
                            </div>
                        @empty
                            <p class="text-muted mb-0">No items in this section yet.</p>
                        @endforelse
                    </div>
                    @foreach($section->items as $item)
                        <div class="gallery-edit-panel" id="gallery-edit-{{ $item->id }}">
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
                                    <div class="col-md-4 form-group">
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
                                    <div class="col-md-4 form-group">
                                        <label>Upload thumbnail</label>
                                        <input type="file" name="thumbnail_file" class="form-control" accept="image/*">
                                        @if($item->thumbUrl())
                                            <div style="margin-top:8px;">
                                                <img src="{{ $item->thumbUrl() }}" alt="" style="max-height:64px;max-width:120px;object-fit:cover;background:#f8f8f8;">
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4 form-group">
                                        <label>Or thumbnail URL</label>
                                        <input name="thumbnail_url" class="form-control" value="{{ preg_match('#^https?://#i', (string) $item->thumbnail_url) ? $item->thumbnail_url : '' }}">
                                    </div>
                                    <div class="col-md-2 form-group">
                                        <label>Sequence</label>
                                        <input type="number" name="sort_order" class="form-control" value="{{ $item->sort_order }}" min="0">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea name="description" class="form-control js-gallery-editor" rows="4">{{ $item->description ?: $item->caption }}</textarea>
                                </div>
                                <label><input type="checkbox" name="is_public" value="1" {{ $item->is_public ? 'checked' : '' }}> Public</label>
                                <div style="margin-top:8px;">
                                    <button class="btn btn-primary btn-sm">Save item</button>
                                    <button type="button" class="btn btn-white btn-sm js-gallery-edit" data-target="#gallery-edit-{{ $item->id }}">Close</button>
                                </div>
                            </form>
                        </div>
                    @endforeach
                @endif
            </div>
        @empty
            <p class="text-muted">No gallery sections yet. Add a heading first, then add pictures or videos under it.</p>
        @endforelse

        @if($unsectionedItems->isNotEmpty())
            <hr>
            <h4>Existing gallery items</h4>
            <p class="text-muted">These items were added before sections. They still show on the public page. You can move each one into a section.</p>
            <div class="gallery-saved-grid">
                @foreach($unsectionedItems as $item)
                    <div class="gallery-saved-card">
                        @if($item->thumbUrl())
                            <img src="{{ $item->thumbUrl() }}" alt="{{ $item->title }}">
                        @else
                            <div class="gallery-saved-fallback">{{ $item->media_type === 'video' ? 'Video' : 'Picture' }}</div>
                        @endif
                        <div class="gallery-saved-title">{{ $item->title ?: ($item->media_type === 'video' ? 'Video' : 'Picture') }}</div>
                        <div class="gallery-saved-meta">Sequence {{ $item->sort_order }}</div>
                        <button type="button" class="btn btn-primary btn-xs js-gallery-edit" data-target="#gallery-edit-{{ $item->id }}">Edit</button>
                        <form method="POST" action="{{ route('admin.events.gallery.destroy', [$event->id, $item->id]) }}" onsubmit="return confirm('Remove?');" style="display:inline;">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-xs">Delete</button>
                        </form>
                    </div>
                @endforeach
            </div>
            @foreach($unsectionedItems as $item)
                <div class="gallery-edit-panel" id="gallery-edit-{{ $item->id }}">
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
                        <div class="row">
                            <div class="col-md-2 form-group">
                                <label>Sequence</label>
                                <input type="number" name="sort_order" class="form-control" value="{{ $item->sort_order }}" min="0">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control js-gallery-editor" rows="3">{{ $item->description ?: $item->caption }}</textarea>
                        </div>
                        <label><input type="checkbox" name="is_public" value="1" {{ $item->is_public ? 'checked' : '' }}> Public</label>
                        <div style="margin-top:8px;">
                            <button class="btn btn-primary btn-sm">Save item</button>
                            <button type="button" class="btn btn-white btn-sm js-gallery-edit" data-target="#gallery-edit-{{ $item->id }}">Close</button>
                        </div>
                    </form>
                </div>
            @endforeach
        @endif
    </div>
</div>
<script>
(function () {
    function initGalleryEditors(panel) {
        if (!window.ClassicEditor) return;
        panel.querySelectorAll('textarea.js-gallery-editor').forEach(function (editorElement) {
            if (editorElement.dataset.galleryEditorReady === '1') return;
            editorElement.dataset.galleryEditorReady = '1';
            ClassicEditor.create(editorElement, {
                link: {
                    addTargetToExternalLinks: true,
                    decorators: {
                        openInNewTab: {
                            mode: 'manual',
                            label: 'Open in a new tab',
                            attributes: {
                                target: '_blank',
                                rel: 'noopener noreferrer'
                            }
                        }
                    }
                },
                simpleUpload: {
                    uploadUrl: 'ckeditor-image-upload',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                }
            }).catch(function (error) {
                editorElement.dataset.galleryEditorReady = '';
                console.error(error);
            });
        });
    }

    document.querySelectorAll('.js-gallery-edit').forEach(function (button) {
        button.addEventListener('click', function () {
            var panel = document.querySelector(button.getAttribute('data-target'));
            if (!panel) return;
            var open = panel.classList.contains('is-open');
            document.querySelectorAll('.gallery-edit-panel.is-open').forEach(function (other) {
                other.classList.remove('is-open');
            });
            if (!open) {
                panel.classList.add('is-open');
                if (window.initTypeFindSelects) {
                    window.initTypeFindSelects(panel);
                }
                initGalleryEditors(panel);
                panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
    });
})();
</script>
