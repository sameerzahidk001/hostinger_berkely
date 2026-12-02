@php
    \App\Models\EventPartner::ensureTable();
    $partners = $event->partners ?? collect();
    $labelSuggestions = ['Event by', 'Hosted by', 'Sponsored by', 'Organised by', 'Supported by', 'In partnership with'];
@endphp
<div class="ibox" id="partners">
    <div class="ibox-title">
        <h5>Overview partners / credits</h5>
        <span class="pull-right text-muted">Shown under Overview on the public event page</span>
    </div>
    <div class="ibox-content">
        <p class="text-muted">
            Add flexible blocks such as <strong>Event by</strong>, <strong>Hosted by</strong>, <strong>Sponsored by</strong>, etc.
            Each item needs a logo, company name, and optional website link. Desktop shows up to 4 logos per row.
        </p>

        <div style="margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #eee;">
            <h4>+ Add partner</h4>
            <form method="POST" action="{{ route('admin.events.partners.store', $event->id) }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Section label *</label>
                        <input name="section_label" class="form-control" list="partner-section-labels" required placeholder="e.g. Sponsored by">
                        <datalist id="partner-section-labels">
                            @foreach($labelSuggestions as $label)
                                <option value="{{ $label }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Company name *</label>
                        <input name="company_name" class="form-control" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Website URL</label>
                        <input name="website_url" class="form-control" placeholder="https://">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Logo upload</label>
                        <input type="file" name="logo_file" class="form-control" accept="image/*">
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
                <button class="btn btn-primary btn-sm">Add partner</button>
            </form>
        </div>

        @forelse($partners as $partner)
            <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                <form method="POST" action="{{ route('admin.events.partners.update', [$event->id, $partner->id]) }}" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Section label</label>
                            <input name="section_label" class="form-control" required value="{{ $partner->section_label }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Company name</label>
                            <input name="company_name" class="form-control" required value="{{ $partner->company_name }}">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Website URL</label>
                            <input name="website_url" class="form-control" value="{{ $partner->website_url }}">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Replace logo</label>
                            <input type="file" name="logo_file" class="form-control" accept="image/*">
                            @if($partner->logoUrl())
                                <div style="margin-top:8px;">
                                    <img src="{{ $partner->logoUrl() }}" alt="" style="max-height:48px;max-width:140px;object-fit:contain;background:#f8f8f8;padding:4px;">
                                    <label class="checkbox-inline" style="display:block;margin-top:6px;">
                                        <input type="checkbox" name="remove_logo" value="1"> Remove logo
                                    </label>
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
                <form method="POST" action="{{ route('admin.events.partners.destroy', [$event->id, $partner->id]) }}" onsubmit="return confirm('Remove this partner?');" style="margin-top:6px;">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-xs">Delete</button>
                </form>
            </div>
        @empty
            <p class="text-muted mb-0">No overview partners yet.</p>
        @endforelse
    </div>
</div>
