@extends('admin.layout.app')
@section('title', $row->exists ? 'Edit event type' : 'Add event type')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $row->exists ? 'Edit event type' : 'Add event type' }}</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.types.index') }}">Event types</a></li>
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
            <form method="POST" action="{{ $row->exists ? route('admin.events.types.update', $row->id) : route('admin.events.types.store') }}">
                @csrf
                @if($row->exists)
                    @method('PUT')
                @endif
                <div class="row">
                    <div class="col-md-5 form-group">
                        <label>Name *</label>
                        <input name="name" class="form-control" required value="{{ old('name', $row->name) }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Location *</label>
                        <select name="location_mode" class="form-control js-type-find" required>
                            <option value="venue" @selected(old('location_mode', $row->location_mode ?: 'venue') === 'venue')>Venue</option>
                            <option value="online" @selected(old('location_mode', $row->location_mode) === 'online')>Online</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Sort</label>
                        <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $row->sort_order ?? 0) }}" min="0">
                    </div>
                    <div class="col-md-2 form-group">
                        <label>&nbsp;</label>
                        <div><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $row->is_active ?? true))> Active</label></div>
                    </div>
                </div>
                <p class="help-block">Venue types show the venue on the event card. Online types show as online.</p>
                @if($row->exists)
                    <p class="help-block">Key: {{ $row->slug }}</p>
                @endif
                <button class="btn btn-primary">{{ $row->exists ? 'Save event type' : 'Add event type' }}</button>
                <a href="{{ route('admin.events.types.index') }}" class="btn btn-white">Back</a>
            </form>
        </div>
    </div>
</div>
@include('admin.partials.type-find-selects')
@endsection
