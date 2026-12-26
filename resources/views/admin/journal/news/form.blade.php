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
            <form method="POST" action="{{ $row->exists ? route('admin.journal.news.update', $row->id) : route('admin.journal.news.store') }}" enctype="multipart/form-data">
                @csrf
                @if($row->exists)
                    @method('PUT')
                @endif
                <div class="row">
                    <div class="col-md-8 form-group">
                        <label>Title</label>
                        <input name="title" class="form-control" required maxlength="220" data-maxlength="220" value="{{ old('title', $row->title) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Type</label>
                        <select name="type" class="form-control js-type-find">
                            <option value="news" @selected(old('type', $row->type ?: 'news') === 'news')>News</option>
                            <option value="event" @selected(old('type', $row->type) === 'event')>Event</option>
                        </select>
                    </div>
                </div>
                @php
                    $newsTimezone = old('published_timezone', method_exists($row, 'publishedTimezone') ? $row->publishedTimezone() : config('app.timezone', 'Asia/Dubai'));
                    $newsPublishedAt = $row->published_at ? $row->published_at->copy()->timezone($newsTimezone) : now()->timezone($newsTimezone);
                    $timezoneGroups = [];
                    foreach (timezone_identifiers_list() as $timezoneId) {
                        $region = str_contains($timezoneId, '/') ? strstr($timezoneId, '/', true) : 'Other';
                        $timezoneGroups[$region][] = $timezoneId;
                    }
                @endphp
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Published date</label>
                        <input type="date" name="published_date" class="form-control" required value="{{ old('published_date', $newsPublishedAt->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Published time</label>
                        <input type="time" name="published_time" class="form-control" required value="{{ old('published_time', $newsPublishedAt->format('H:i')) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Time zone</label>
                        <select name="published_timezone" class="form-control js-type-find" required data-placeholder="Type to find timezone">
                            @foreach($timezoneGroups as $region => $timezoneIds)
                                <optgroup label="{{ $region }}">
                                    @foreach($timezoneIds as $timezoneId)
                                        <option value="{{ $timezoneId }}" @selected($newsTimezone === $timezoneId)>{{ $timezoneId }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Banner image</label>
                    <input type="file" name="banner_image" class="form-control" accept="image/*">
                    @if(method_exists($row, 'bannerImageUrl') && $row->bannerImageUrl() !== '')
                        <div style="margin-top:10px;">
                            <img src="{{ $row->bannerImageUrl() }}" alt="Current banner" style="max-width:280px;max-height:140px;object-fit:cover;border:1px solid #e5e7eb;">
                        </div>
                    @endif
                </div>
                <div class="form-group">
                    <label>Body</label>
                    <textarea name="body" class="form-control text-editor" rows="8" data-maxlength="10000">{!! old('body', $row->body) !!}</textarea>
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
@include('admin.partials.type-find-selects')
@endsection
