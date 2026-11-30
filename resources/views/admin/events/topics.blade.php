@extends('admin.layout.app')
@section('title', 'Event topics')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-8">
        <h2>Event topics</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.index') }}">Events</a></li>
            <li class="active"><strong>Topics</strong></li>
        </ol>
    </div>
    <div class="col-lg-4" style="text-align:right;padding-top:18px;">
        <a href="{{ route('admin.events.index') }}" class="btn btn-white btn-sm">All events</a>
        <a href="{{ route('events.index') }}" class="btn btn-white btn-sm" target="_blank">Public cards</a>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="ibox">
        <div class="ibox-title"><h5>+ Add topic</h5></div>
        <div class="ibox-content">
            <form method="POST" action="{{ route('admin.events.topics.store') }}" class="row">
                @csrf
                <div class="col-md-4 form-group">
                    <label>Name *</label>
                    <input name="name" class="form-control" required placeholder="e.g. CFO Conferences">
                </div>
                <div class="col-md-2 form-group">
                    <label>Sort</label>
                    <input type="number" name="sort_order" class="form-control" value="0" min="0">
                </div>
                <div class="col-md-4 form-group">
                    <label>Short description</label>
                    <input name="description" class="form-control" placeholder="Optional card blurb">
                </div>
                <div class="col-md-2 form-group">
                    <label>&nbsp;</label>
                    <div><label><input type="checkbox" name="is_active" value="1" checked> Active</label></div>
                    <button class="btn btn-primary btn-sm" style="margin-top:6px;">Add</button>
                </div>
            </form>
        </div>
    </div>

    <div class="ibox">
        <div class="ibox-title"><h5>Topics</h5></div>
        <div class="ibox-content">
            @forelse($rows as $row)
                <div style="border:1px solid #e7eaec;padding:12px;margin-bottom:12px;">
                    <form method="POST" action="{{ route('admin.events.topics.update', $row->id) }}">
                        @csrf @method('PUT')
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label>Name</label>
                                <input name="name" class="form-control" required value="{{ $row->name }}">
                                <p class="help-block" style="margin:4px 0 0;">Slug: {{ $row->slug }} · <a href="{{ route('events.topics.show', $row->slug) }}" target="_blank">Public card</a></p>
                            </div>
                            <div class="col-md-2 form-group">
                                <label>Sort</label>
                                <input type="number" name="sort_order" class="form-control" value="{{ $row->sort_order }}" min="0">
                            </div>
                            <div class="col-md-4 form-group">
                                <label>Description</label>
                                <input name="description" class="form-control" value="{{ $row->description }}">
                            </div>
                            <div class="col-md-2 form-group">
                                <label>&nbsp;</label>
                                <div><label><input type="checkbox" name="is_active" value="1" {{ $row->is_active ? 'checked' : '' }}> Active</label></div>
                                <button class="btn btn-primary btn-sm" style="margin-top:6px;">Save</button>
                            </div>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('admin.events.topics.destroy', $row->id) }}" onsubmit="return confirm('Remove this topic from all events?');" style="margin-top:4px;">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-xs">Delete</button>
                    </form>
                </div>
            @empty
                <p class="text-muted mb-0">No topics yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
