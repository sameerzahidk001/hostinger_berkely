@extends('admin.layout.app')
@section('title', $row->exists ? 'Edit publishing package' : 'Add publishing package')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $row->exists ? 'Edit publishing package' : 'Add publishing package' }}</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.journal.publishing-packages.index') }}">Publishing packages</a></li>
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
            <form method="POST" action="{{ $row->exists ? route('admin.journal.publishing-packages.update', $row->id) : route('admin.journal.publishing-packages.store') }}">
                @csrf
                @if($row->exists)
                    @method('PUT')
                @endif
                <div class="row">
                    <div class="col-md-5 form-group">
                        <label>Package name *</label>
                        <input name="name" class="form-control" required value="{{ old('name', $row->name) }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Publishing pace *</label>
                        <select name="pace" class="form-control" required>
                            <option value="slow" @selected(old('pace', $row->pace ?: 'slow') === 'slow')>Slow publishing</option>
                            <option value="fast" @selected(old('pace', $row->pace) === 'fast')>Fast publishing</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Target Review *</label>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <input type="number" min="1" name="target_review_min" class="form-control" required value="{{ old('target_review_min', $row->targetReviewMin() ?: 7) }}" placeholder="7">
                            <span>to</span>
                            <input type="number" min="1" name="target_review_max" class="form-control" required value="{{ old('target_review_max', $row->targetReviewMax() ?: 14) }}" placeholder="14">
                            @php
                                $reviewUnit = old('target_review_unit', method_exists($row, 'targetReviewUnit') ? $row->targetReviewUnit() : 'days');
                                $reviewUnits = method_exists(\App\Models\JournalPublishingPackage::class, 'reviewUnits')
                                    ? \App\Models\JournalPublishingPackage::reviewUnits()
                                    : ['days' => 'Days', 'weeks' => 'Weeks', 'months' => 'Months', 'years' => 'Years'];
                            @endphp
                            <select name="target_review_unit" class="form-control" required style="min-width:96px;">
                                @foreach($reviewUnits as $unitValue => $unitLabel)
                                    <option value="{{ $unitValue }}" @selected($reviewUnit === $unitValue)>{{ $unitLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Submission fee</label>
                        <input type="number" step="0.01" min="0" name="processing_fee" class="form-control" value="{{ old('processing_fee', $row->processing_fee ?? 0) }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Processing fee</label>
                        <input type="number" step="0.01" min="0" name="publishing_fee" class="form-control" value="{{ old('publishing_fee', $row->publishing_fee ?? 0) }}">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Currency</label>
                        @php
                            $currencyChoices = \App\Models\Event::CURRENCIES;
                            $selectedCurrency = strtoupper((string) old('currency', $row->currency ?: 'GBP')) ?: 'GBP';
                            if (! in_array($selectedCurrency, $currencyChoices, true)) {
                                $currencyChoices[] = $selectedCurrency;
                            }
                        @endphp
                        <select name="currency" class="form-control">
                            @foreach($currencyChoices as $currencyChoice)
                                <option value="{{ $currencyChoice }}" @selected($selectedCurrency === $currencyChoice)>{{ $currencyChoice }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Order</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $row->sort_order ?? 0) }}" min="0">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>&nbsp;</label>
                        <div><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $row->is_active ?? true))> Active</label></div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control text-editor" rows="5">{!! old('description', $row->description) !!}</textarea>
                </div>
                <button class="btn btn-primary">{{ $row->exists ? 'Save' : 'Add publishing package' }}</button>
                <a href="{{ route('admin.journal.publishing-packages.index') }}" class="btn btn-white">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
