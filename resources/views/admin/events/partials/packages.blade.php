@php
    $templates = \App\Models\EventPackage::query()
        ->where('is_template', true)
        ->where('is_active', true)
        ->orderBy('kind')
        ->orderBy('sort_order')
        ->orderBy('id')
        ->get();
    $assigned = ($event->packages ?? collect())->where('is_active', true);
    $selectedTemplateIds = $assigned->pluck('copied_from_id')->filter()->map(fn ($id) => (int) $id)->unique()->all();
    $legacyPackages = $assigned->filter(fn ($pkg) => ! $pkg->copied_from_id);
@endphp
<div class="ibox" id="packages">
    <div class="ibox-title"><h5>12. Sponsor &amp; exhibitor packages</h5></div>
    <div class="ibox-content">
        <p class="text-muted">Choose the packages for this event. Create or edit packages in <a href="{{ route('admin.events.packages.index') }}">Package library</a>.</p>
        <form method="POST" action="{{ route('admin.events.packages.sync', $event->id) }}">
            @csrf
            <div class="row">
                <div class="col-md-6">
                    <h4>Sponsorship</h4>
                    @php $sponsorTemplates = $templates->where('kind', 'sponsor'); @endphp
                    @forelse($sponsorTemplates as $tpl)
                        <label style="display:block;font-weight:normal;margin-bottom:6px;">
                            <input type="checkbox" name="template_ids[]" value="{{ $tpl->id }}" {{ in_array((int) $tpl->id, $selectedTemplateIds, true) ? 'checked' : '' }}>
                            {{ $tpl->name }} — {{ $tpl->feeLabel() }}
                        </label>
                    @empty
                        <p class="text-muted">No sponsorship packages in the library yet.</p>
                    @endforelse
                </div>
                <div class="col-md-6">
                    <h4>Exhibitor</h4>
                    @php $exhibitorTemplates = $templates->where('kind', 'exhibitor'); @endphp
                    @forelse($exhibitorTemplates as $tpl)
                        <label style="display:block;font-weight:normal;margin-bottom:6px;">
                            <input type="checkbox" name="template_ids[]" value="{{ $tpl->id }}" {{ in_array((int) $tpl->id, $selectedTemplateIds, true) ? 'checked' : '' }}>
                            {{ $tpl->name }} — {{ $tpl->feeLabel() }}
                        </label>
                    @empty
                        <p class="text-muted">No exhibitor packages in the library yet.</p>
                    @endforelse
                </div>
            </div>
            @if($legacyPackages->isNotEmpty())
                <hr>
                <h4>Packages already on this event</h4>
                <p class="text-muted">These were added before the library picker. Untick to hide them from the public event page.</p>
                @foreach($legacyPackages as $pkg)
                    <label style="display:block;font-weight:normal;margin-bottom:6px;">
                        <input type="checkbox" name="legacy_package_ids[]" value="{{ $pkg->id }}" checked>
                        {{ ucfirst($pkg->kind) }} — {{ $pkg->name }} — {{ $pkg->feeLabel() }}
                    </label>
                @endforeach
            @endif
            <div style="margin-top:12px;">
                <button class="btn btn-primary btn-sm">Save packages</button>
            </div>
        </form>
    </div>
</div>
