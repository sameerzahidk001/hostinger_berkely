@php
    $templates = \App\Models\EventPackage::query()->where('is_template', true)->where('is_active', true)->orderBy('kind')->orderBy('name')->get();
    $packages = $event->packages ?? collect();
@endphp
<div class="ibox" id="packages">
    <div class="ibox-title"><h5>Sponsor &amp; exhibitor packages</h5></div>
    <div class="ibox-content">
        @if($templates->isNotEmpty())
            <form method="POST" action="{{ route('admin.events.packages.copy-library', $event->id) }}" class="form-inline" style="margin-bottom:16px;">
                @csrf
                <label style="margin-right:8px;">Copy template:</label>
                <select name="template_id" class="form-control input-sm" required>
                    @foreach($templates as $tpl)
                        <option value="{{ $tpl->id }}">{{ ucfirst($tpl->kind) }} — {{ $tpl->name }} ({{ $tpl->feeLabel() }})</option>
                    @endforeach
                </select>
                <button class="btn btn-white btn-sm" style="margin-left:8px;">Assign to this event</button>
                <a href="{{ route('admin.events.packages.index') }}" class="btn btn-link btn-sm">Manage templates</a>
            </form>
        @endif

        <h4>+ Add package</h4>
        <form method="POST" action="{{ route('admin.events.packages.store', $event->id) }}">
            @csrf
            <div class="row">
                <div class="col-md-2 form-group">
                    <label>Kind</label>
                    <select name="kind" class="form-control" required>
                        <option value="sponsor">Sponsorship</option>
                        <option value="exhibitor">Exhibitor</option>
                    </select>
                </div>
                <div class="col-md-3 form-group"><label>Name *</label><input name="name" class="form-control" required placeholder="Gold Sponsor"></div>
                <div class="col-md-2 form-group">
                    <label>Currency</label>
                    <select name="currency" class="form-control">
                        @foreach(\App\Models\Event::CURRENCIES as $cur)<option value="{{ $cur }}">{{ $cur }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group"><label>Amount</label><input type="number" step="0.01" min="0" name="amount" class="form-control" value="0"></div>
                <div class="col-md-2 form-group"><label>Sort</label><input type="number" name="sort_order" class="form-control" value="0"></div>
            </div>
            <div class="form-group"><label>Features / inclusions</label><textarea name="features" class="form-control" rows="2" placeholder="Logo on stage, 2 passes, booth…"></textarea></div>
            <label><input type="checkbox" name="is_active" value="1" checked> Active</label>
            <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Add package</button></div>
        </form>

        <hr>
        @forelse($packages as $pkg)
            <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                <form method="POST" action="{{ route('admin.events.packages.update', [$event->id, $pkg->id]) }}">
                    @csrf @method('PUT')
                    <div class="row">
                        <div class="col-md-2 form-group">
                            <label>Kind</label>
                            <select name="kind" class="form-control">
                                <option value="sponsor" @selected($pkg->kind==='sponsor')>Sponsorship</option>
                                <option value="exhibitor" @selected($pkg->kind==='exhibitor')>Exhibitor</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group"><label>Name</label><input name="name" class="form-control" value="{{ $pkg->name }}" required></div>
                        <div class="col-md-2 form-group">
                            <label>Currency</label>
                            <select name="currency" class="form-control">
                                @foreach(\App\Models\Event::CURRENCIES as $cur)
                                    <option value="{{ $cur }}" @selected($pkg->currency===$cur)>{{ $cur }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 form-group"><label>Amount</label><input type="number" step="0.01" min="0" name="amount" class="form-control" value="{{ $pkg->amount }}"></div>
                        <div class="col-md-2 form-group"><label>Sort</label><input type="number" name="sort_order" class="form-control" value="{{ $pkg->sort_order }}"></div>
                    </div>
                    <div class="form-group"><label>Features</label><textarea name="features" class="form-control" rows="2">{{ $pkg->features }}</textarea></div>
                    <label><input type="checkbox" name="is_active" value="1" {{ $pkg->is_active ? 'checked' : '' }}> Active</label>
                    <div style="margin-top:8px;"><button class="btn btn-primary btn-sm">Save</button></div>
                </form>
                <form method="POST" action="{{ route('admin.events.packages.destroy', [$event->id, $pkg->id]) }}" onsubmit="return confirm('Remove package?');" style="margin-top:6px;">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-xs">Delete</button>
                </form>
            </div>
        @empty
            <p class="text-muted">No packages on this event yet.</p>
        @endforelse
    </div>
</div>
