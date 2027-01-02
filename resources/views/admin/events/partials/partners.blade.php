@php
    \App\Models\EventPartner::ensureTable();
    if (class_exists(\App\Models\EventCompany::class)) {
        \App\Models\EventCompany::ensureTable();
    }
    $partners = $event->partners ?? collect();
    $companyChoices = class_exists(\App\Models\EventCompany::class)
        ? \App\Models\EventCompany::query()->orderBy('company_name')->orderBy('id')->get()
        : collect();
@endphp
<style>
.partner-edit-panel { display:none; margin-top:10px; padding:12px; border:1px solid #e7eaec; background:#fafafa; }
.partner-edit-panel.is-open { display:block; }
</style>
<div class="ibox" id="partners">
    <div class="ibox-title">
        <h5>13. Sponsors / Exhibitors / Event by companies</h5>
        <span class="pull-right text-muted">Choose a company from the list</span>
    </div>
    <div class="ibox-content">
        <p class="text-muted">
            Choose where each company appears: <strong>Overview</strong> (grouped by section label),
            <strong>Sponsors</strong> tab, <strong>Exhibitors</strong> tab, or <strong>Event by</strong> just above Contact.
            Desktop shows up to 4 logos per row.
            Add each company once in the
            <a href="{{ route('admin.events.companies.index') }}">company list</a>,
            then choose it here.
        </p>

        <div style="margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #eee;">
            <h4>+ Add company</h4>
            @if($companyChoices->isEmpty())
                <p class="text-muted">No companies in the list yet. <a href="{{ route('admin.events.companies.create') }}">Add a company</a> first.</p>
            @else
                <form method="POST" action="{{ route('admin.events.partners.store', $event->id) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Company *</label>
                            <select name="company_id" class="form-control js-type-find" required data-placeholder="Type to find company">
                                <option value="">Select company</option>
                                @foreach($companyChoices as $company)
                                    <option value="{{ $company->id }}">{{ $company->company_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Show on *</label>
                            <select name="display_area" class="form-control js-type-find" required>
                                @foreach(\App\Models\EventPartner::AREAS as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Section label (Overview)</label>
                            <input type="text" name="section_label" class="form-control" placeholder="e.g. Sponsored by" autocomplete="off">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Sort</label>
                            <input type="number" name="sort_order" class="form-control" value="0" min="0">
                        </div>
                    </div>
                    <button class="btn btn-primary btn-sm">Add company</button>
                    <a href="{{ route('admin.events.companies.create') }}" class="btn btn-white btn-sm">Add to company list</a>
                </form>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Company</th>
                        <th>Show on</th>
                        <th>Section label</th>
                        <th>Sort</th>
                        <th style="width:140px;"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($partners as $partner)
                    <tr>
                        <td>
                            @if($partner->logoUrl())
                                <img src="{{ $partner->logoUrl() }}" alt="" style="max-height:40px;max-width:120px;object-fit:contain;background:#f8f8f8;padding:4px;display:block;margin-bottom:6px;">
                            @endif
                            <strong>{{ $partner->company_name }}</strong>
                        </td>
                        <td>{{ \App\Models\EventPartner::AREAS[$partner->displayArea()] ?? $partner->displayArea() }}</td>
                        <td>{{ trim((string) $partner->section_label) !== '' ? $partner->section_label : '—' }}</td>
                        <td>{{ $partner->sort_order }}</td>
                        <td>
                            <button type="button" class="btn btn-primary btn-xs js-partner-edit" data-target="#partner-edit-{{ $partner->id }}">Edit</button>
                            <form method="POST" action="{{ route('admin.events.partners.destroy', [$event->id, $partner->id]) }}" style="display:inline;" onsubmit="return confirm('Remove this company from the event?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-xs">Remove</button>
                            </form>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="5">
                            <div class="partner-edit-panel" id="partner-edit-{{ $partner->id }}">
                                <form method="POST" action="{{ route('admin.events.partners.update', [$event->id, $partner->id]) }}">
                                    @csrf @method('PUT')
                                    <div class="row">
                                        <div class="col-md-4 form-group">
                                            <label>Company</label>
                                            <select name="company_id" class="form-control js-type-find" required data-placeholder="Type to find company">
                                                <option value="">Select company</option>
                                                @foreach($companyChoices as $company)
                                                    <option value="{{ $company->id }}" @selected((int) $partner->company_id === (int) $company->id)>{{ $company->company_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3 form-group">
                                            <label>Show on</label>
                                            <select name="display_area" class="form-control js-type-find" required>
                                                @foreach(\App\Models\EventPartner::AREAS as $value => $label)
                                                    <option value="{{ $value }}" @selected($partner->displayArea() === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3 form-group">
                                            <label>Section label</label>
                                            <input type="text" name="section_label" class="form-control" value="{{ $partner->section_label }}" autocomplete="off">
                                        </div>
                                        <div class="col-md-2 form-group">
                                            <label>Sort</label>
                                            <input type="number" name="sort_order" class="form-control" value="{{ $partner->sort_order }}" min="0">
                                        </div>
                                    </div>
                                    <button class="btn btn-primary btn-sm">Save</button>
                                    <button type="button" class="btn btn-white btn-sm js-partner-edit" data-target="#partner-edit-{{ $partner->id }}">Close</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted">No companies yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('.js-partner-edit').forEach(function (button) {
    button.addEventListener('click', function () {
        var panel = document.querySelector(button.getAttribute('data-target'));
        if (!panel) return;
        var open = panel.classList.contains('is-open');
        document.querySelectorAll('.partner-edit-panel.is-open').forEach(function (other) {
            other.classList.remove('is-open');
        });
        if (!open) {
            panel.classList.add('is-open');
            if (window.initTypeFindSelects) {
                window.initTypeFindSelects(panel);
            }
            panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    });
});
</script>
