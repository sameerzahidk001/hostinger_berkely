@extends('admin.layout.app')
@section('title', $row->exists ? 'Edit subscription type' : 'Add subscription type')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $row->exists ? 'Edit subscription type' : 'Add subscription type' }}</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.journal.subscriptions.index') }}">Subscriptions</a></li>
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
            <form method="POST" action="{{ $row->exists ? route('admin.journal.subscriptions.update', $row->id) : route('admin.journal.subscriptions.store') }}">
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
                        <label>Order</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $row->sort_order ?? 0) }}" min="0">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Price</label>
                        <input type="number" step="0.01" min="0" name="price" class="form-control" value="{{ old('price', $row->price ?? 0) }}">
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
                        <label>Days</label>
                        <input type="number" min="1" name="duration_days" class="form-control" value="{{ old('duration_days', $row->duration_days ?? 365) }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>&nbsp;</label>
                        <div><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $row->is_active ?? true))> Active</label></div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Features</label>
                    <textarea name="features" class="form-control text-editor" rows="6">{!! old('features', $row->features) !!}</textarea>
                </div>
                <button class="btn btn-primary">{{ $row->exists ? 'Save' : 'Add subscription type' }}</button>
                <a href="{{ route('admin.journal.subscriptions.index') }}" class="btn btn-white">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
