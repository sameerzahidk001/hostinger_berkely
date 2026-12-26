@extends('admin.layout.app')
@section('title', $row->exists ? 'Edit membership type' : 'Add membership type')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $row->exists ? 'Edit membership type' : 'Add membership type' }}</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.membership-types.index') }}">Membership types</a></li>
            <li class="active"><strong>{{ $row->exists ? $row->name : 'Add' }}</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if($errors->any())
        <div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    <div class="ibox">
        <div class="ibox-content">
            <form method="POST" action="{{ $row->exists ? route('admin.events.membership-types.update', $row->id) : route('admin.events.membership-types.store') }}" enctype="multipart/form-data">
                @csrf
                @if($row->exists)
                    @method('PUT')
                @endif
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Name *</label>
                        <input name="name" class="form-control" required value="{{ old('name', $row->name) }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Sort</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $row->sort_order ?? 0) }}" min="0">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Yearly fee</label>
                        <input type="number" step="0.01" min="0" name="price" class="form-control" value="{{ old('price', $row->price ?? 0) }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Currency</label>
                        @php
                            $currencyChoices = \App\Models\Event::CURRENCIES;
                            $selectedCurrency = strtoupper((string) old('currency', $row->currency ?: 'AED')) ?: 'AED';
                            if (! in_array($selectedCurrency, $currencyChoices, true)) {
                                $currencyChoices[] = $selectedCurrency;
                            }
                        @endphp
                        <select name="currency" class="form-control js-type-find">
                            @foreach($currencyChoices as $currencyChoice)
                                <option value="{{ $currencyChoice }}" @selected($selectedCurrency === $currencyChoice)>{{ $currencyChoice }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>&nbsp;</label>
                        <div><label><input type="checkbox" name="is_paid" value="1" @checked(old('is_paid', $row->is_paid ?? false))> Paid membership</label></div>
                        <div><label><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $row->is_default ?? false))> Default for new members</label></div>
                        <div><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $row->is_active ?? true))> Active</label></div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Ticket type</label>
                    <select name="ticket_type_id" class="form-control js-type-find">
                        <option value="">Select ticket type</option>
                        @foreach(($ticketTypes ?? []) as $ticketType)
                            <option value="{{ $ticketType->id }}" @selected((string) old('ticket_type_id', $row->ticket_type_id ?? '') === (string) $ticketType->id)>{{ $ticketType->name }}</option>
                        @endforeach
                    </select>
                    <p class="help-block" style="margin-top:6px;">Choose the ticket type badge used on this membership’s event ticket. Add ticket types in Events Hub → Ticket Types.</p>
                </div>
                <div class="form-group">
                    <label>Badge image</label>
                    <input type="file" name="badge_image" class="form-control" accept="image/*">
                    <p class="help-block" style="margin-top:6px;">Upload a membership badge. Image must be 200 KB or smaller.</p>
                    @php $badgeUrl = $row->exists && method_exists($row, 'badgeUrl') ? $row->badgeUrl() : null; @endphp
                    @if($badgeUrl)
                        <div style="margin-top:8px;">
                            <img src="{{ $badgeUrl }}" alt="Membership badge" style="max-height:72px;max-width:72px;object-fit:contain;background:#f8f8f8;padding:4px;border:1px solid #e7eaec;">
                            <label class="checkbox-inline" style="display:block;margin-top:6px;">
                                <input type="checkbox" name="remove_badge_image" value="1"> Remove badge image
                            </label>
                        </div>
                    @endif
                </div>
                <div class="form-group">
                    <label>Membership card background image</label>
                    <input type="file" name="card_background" class="form-control" accept="image/*">
                    <p class="help-block" style="margin-top:6px;">Upload the membership card background. Image must be 200 KB or smaller.</p>
                    @php $cardBgUrl = $row->exists && method_exists($row, 'cardBackgroundUrl') ? $row->cardBackgroundUrl() : null; @endphp
                    @if($cardBgUrl)
                        <div style="margin-top:8px;">
                            <img src="{{ $cardBgUrl }}" alt="Membership card background" style="max-height:90px;max-width:180px;object-fit:cover;background:#f8f8f8;padding:4px;border:1px solid #e7eaec;">
                            <label class="checkbox-inline" style="display:block;margin-top:6px;">
                                <input type="checkbox" name="remove_card_background" value="1"> Remove card background image
                            </label>
                        </div>
                    @endif
                </div>
                <div class="form-group">
                    <label>Features</label>
                    <textarea name="features" class="form-control text-editor" rows="8">{{ old('features', $row->features) }}</textarea>
                </div>
                <button class="btn btn-primary">{{ $row->exists ? 'Save membership type' : 'Add membership type' }}</button>
                <a href="{{ route('admin.events.membership-types.index') }}" class="btn btn-white">Back</a>
            </form>
        </div>
    </div>
</div>
@include('admin.partials.type-find-selects')
@endsection
@push('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var textarea = document.querySelector('textarea[name="features"]');
    var form = textarea ? textarea.form : null;
    if (!form) return;
    form.addEventListener('submit', function () {
        var editable = form.querySelector('.ck-editor__editable');
        if (editable) {
            textarea.value = editable.innerHTML;
        }
    });
});
</script>
@endpush
