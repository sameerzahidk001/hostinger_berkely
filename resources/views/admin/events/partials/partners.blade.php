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
<div class="ibox" id="partners">
    <div class="ibox-title">
        <h5>Overview / Sponsors / Exhibitors / Event by companies</h5>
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

        @forelse($partners as $partner)
            <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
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
                            @if($partner->logoUrl())
                                <div style="margin-top:8px;">
                                    <img src="{{ $partner->logoUrl() }}" alt="" style="max-height:48px;max-width:140px;object-fit:contain;background:#f8f8f8;padding:4px;">
                                </div>
                            @endif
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
                </form>
                <form method="POST" action="{{ route('admin.events.partners.destroy', [$event->id, $partner->id]) }}" onsubmit="return confirm('Remove this company from the event?');" style="margin-top:6px;">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger btn-xs">Remove</button>
                </form>
            </div>
        @empty
            <p class="text-muted mb-0">No companies yet.</p>
        @endforelse
    </div>
</div>
