@extends('admin.layout.app')
@section('title', $row->exists ? 'Edit news or event' : 'Add news or event')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $row->exists ? 'Edit news or event' : 'Add news or event' }}</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.journal.news.index') }}">News &amp; events</a></li>
            <li class="active"><strong>{{ $row->exists ? $row->title : 'Add' }}</strong></li>
        </ol>
    </div>
</div>
<div class="wrapper wrapper-content">
    @if($errors->any())
        <div class="alert alert-danger">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="ibox">
        <div class="ibox-content">
            <form method="POST" action="{{ $row->exists ? route('admin.journal.news.update', $row->id) : route('admin.journal.news.store') }}">
                @csrf
                @if($row->exists)
                    @method('PUT')
                @endif
                <div class="row">
                    <div class="col-md-8 form-group">
                        <label>Title</label>
                        <input name="title" class="form-control" required value="{{ old('title', $row->title) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Type</label>
                        <select name="type" class="form-control">
                            <option value="news" @selected(old('type', $row->type ?: 'news') === 'news')>News</option>
                            <option value="event" @selected(old('type', $row->type) === 'event')>Event</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Body</label>
                    <textarea name="body" class="form-control text-editor" rows="8">{{ old('body', $row->body) }}</textarea>
                </div>
                <label><input type="checkbox" name="is_published" value="1" {{ old('is_published', $row->is_published) ? 'checked' : '' }}> Publish now (listed on site)</label>
                <div style="margin-top:12px;">
                    <button class="btn btn-primary">{{ $row->exists ? 'Save' : 'Add' }}</button>
                    <a href="{{ route('admin.journal.news.index') }}" class="btn btn-white">Back to list</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
