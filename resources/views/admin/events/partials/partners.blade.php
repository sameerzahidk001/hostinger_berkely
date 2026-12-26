@php
    \App\Models\EventPartner::ensureTable();
    $partners = $event->partners ?? collect();
@endphp
<div class="ibox" id="partners">
    <div class="ibox-title">
        <h5>Overview / Sponsors / Exhibitors / Event by companies</h5>
        <span class="pull-right text-muted">Logo, name, link, short bio</span>
    </div>
    <div class="ibox-content">
        <p class="text-muted">
            Choose where each company appears: <strong>Overview</strong> (grouped by section label),
            <strong>Sponsors</strong> tab, <strong>Exhibitors</strong> tab, or <strong>Event by</strong> just above Contact.
            Desktop shows up to 4 logos per row.
        </p>

        <div style="margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #eee;">
            <h4>+ Add company</h4>
            <form method="POST" action="{{ route('admin.events.partners.store', $event->id) }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Show on *</label>
                        <select name="display_area" class="form-control" required>
                            @foreach(\App\Models\EventPartner::AREAS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Section label (Overview)</label>
                        <input type="text" name="section_label" class="form-control" placeholder="e.g. Sponsored by" autocomplete="off">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Company name</label>
                        <input name="company_name" class="form-control">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Website URL</label>
                        <input name="website_url" class="form-control" placeholder="https://">
                    </div>
                </div>
                <div class="form-group">
                    <label>Short bio</label>
                    <textarea name="bio" class="form-control" rows="3" maxlength="2000" placeholder="Brief company description shown under the logo"></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Logo upload *</label>
                        <input type="file" name="logo_file" class="form-control" accept="image/*" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Or logo path</label>
                        <input name="logo" class="form-control" placeholder="images/events/partners/logo.png">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Sort</label>
                        <input type="number" name="sort_order" class="form-control" value="0" min="0">
                    </div>
                </div>
                <button class="btn btn-primary btn-sm">Add company</button>
            </form>
        </div>

        @forelse($partners as $partner)
            <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                <form method="POST" action="{{ route('admin.events.partners.update', [$event->id, $partner->id]) }}" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>Show on</label>
                            <select name="display_area" class="form-control" required>
                                @foreach(\App\Models\EventPartner::AREAS as $value => $label)
                                    <option value="{{ $value }}" @selected($partner->displayArea() === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Section label</label>
                            <input type="text" name="section_label" class="form-control" value="{{ $partner->section_label }}" autocomplete="off">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Company name</label>
                            <input name="company_name" class="form-control" value="{{ $partner->company_name }}">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Website URL</label>
                            <input name="website_url" class="form-control" value="{{ $partner->website_url }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Short bio</label>
                        <textarea name="bio" class="form-control" rows="3" maxlength="2000">{{ $partner->bio }}</textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Replace logo{{ $partner->logoUrl() ? '' : ' *' }}</label>
                            <input type="file" name="logo_file" class="form-control" accept="image/*" @if(! $partner->logoUrl()) required @endif>
                            @if($partner->logoUrl())
                                <div style="margin-top:8px;">
                                    <img src="{{ $partner->logoUrl() }}" alt="" style="max-height:48px;max-width:140px;object-fit:contain;background:#f8f8f8;padding:4px;">
                                </div>
                            @endif
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Logo path</label>
                            <input name="logo" class="form-control" value="{{ $partner->logo }}">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Sort</label>
                            <input type="number" name="sort_order" class="form-control" value="{{ $partner->sort_order }}" min="0">
                        </div>
                        <div class="col-md-2 form-group" style="padding-top:24px;">
                            <button class="btn btn-primary btn-sm">Save</button>
                        </div>
                    </div>
                </form>
                <form method="POST" action="{{ route('admin.events.partners.destroy', [$event->id, $partner->id]) }}" onsubmit="return confirm('Remove this company?');" style="margin-top:6px;">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-xs">Delete</button>
                </form>
            </div>
        @empty
            <p class="text-muted mb-0">No companies yet.</p>
        @endforelse
    </div>
</div>
