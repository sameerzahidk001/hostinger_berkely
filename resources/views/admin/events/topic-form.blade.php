@extends('admin.layout.app')
@section('title', $row->exists ? 'Edit topic' : 'Add topic')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $row->exists ? 'Edit topic' : 'Add topic' }}</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.topics.index') }}">Topics</a></li>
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
            <form method="POST" action="{{ $row->exists ? route('admin.events.topics.update', $row->id) : route('admin.events.topics.store') }}">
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
                    <div class="col-md-4 form-group">
                        <label>&nbsp;</label>
                        <div><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $row->is_active ?? true))> Active</label></div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="4">{{ old('description', $row->description) }}</textarea>
                </div>
                @if($row->exists)
                    <p class="help-block">Slug: {{ $row->slug }} · <a href="{{ route('events.topics.show', $row->slug) }}" target="_blank">Public card</a></p>
                @endif
                <button class="btn btn-primary">{{ $row->exists ? 'Save topic' : 'Add topic' }}</button>
                <a href="{{ route('admin.events.topics.index') }}" class="btn btn-white">Back</a>
            </form>
        </div>
    </div>
</div>
@endsection
