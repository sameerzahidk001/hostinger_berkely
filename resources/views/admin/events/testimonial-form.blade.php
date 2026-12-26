@extends('admin.layout.app')
@section('title', $mode === 'edit' ? 'Edit event testimonial' : 'Add event testimonial')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $mode === 'edit' ? 'Edit event testimonial' : 'Add event testimonial' }}</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.events.hub') }}">Events Hub</a></li>
            <li><a href="{{ route('admin.events.testimonials.index') }}">Testimonials</a></li>
            <li class="active"><strong>{{ $mode === 'edit' ? 'Edit' : 'Add' }}</strong></li>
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
            <form method="POST" action="{{ $mode === 'edit' ? route('admin.events.testimonials.update', $row->id) : route('admin.events.testimonials.store') }}" enctype="multipart/form-data">
                @csrf
                @if($mode === 'edit')
                    @method('PUT')
                @endif
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Name *</label>
                        <input name="name" class="form-control" required maxlength="180" value="{{ old('name', $row->name) }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Event *</label>
                        <select name="event_id" class="form-control js-type-find" required>
                            <option value="">Select event</option>
                            @foreach($events as $event)
                                <option value="{{ $event->id }}" @selected((string) old('event_id', $row->event_id) === (string) $event->id)>{{ $event->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>City *</label>
                        <input name="city" class="form-control" required maxlength="120" value="{{ old('city', $row->city) }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Country *</label>
                        @php $selectedCountry = old('country', $row->country); @endphp
                        @if($countries->isEmpty())
                            <input name="country" class="form-control" required maxlength="120" value="{{ $selectedCountry }}">
                        @else
                            <select name="country" class="form-control js-type-find" required>
                                <option value="">Select country</option>
                                @if($selectedCountry && ! $countries->contains('name', $selectedCountry))
                                    <option value="{{ $selectedCountry }}" selected>{{ $selectedCountry }}</option>
                                @endif
                                @foreach($countries as $country)
                                    <option value="{{ $country->name }}" @selected($selectedCountry === $country->name)>{{ $country->name }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Date *</label>
                        <input type="date" name="date" class="form-control" required value="{{ old('date', $row->date ? \Carbon\Carbon::parse($row->date)->format('Y-m-d') : now()->toDateString()) }}">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Rating *</label>
                        <select name="rating" class="form-control js-type-find" required>
                            @for($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}" @selected((string) old('rating', $row->rating ?: 5) === (string) $i)>{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Status *</label>
                        <select name="status" class="form-control js-type-find" required>
                            <option value="show" @selected(old('status', $row->status ?: 'show') === 'show')>Show on website</option>
                            <option value="hide" @selected(old('status', $row->status) === 'hide')>Hidden</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Priority</label>
                        <input type="number" name="priority" class="form-control" min="0" max="9999" value="{{ old('priority', $row->priority) }}" placeholder="Optional">
                    </div>
                </div>
                <div class="form-group">
                    <label>Testimonial *</label>
                    <textarea name="text" class="form-control" rows="5" required maxlength="2000">{{ old('text', $row->text) }}</textarea>
                </div>
                <div class="form-group">
                    <label>Photo</label>
                    <input type="file" name="image_file" class="form-control" accept="image/*">
                    <p class="help-block" style="margin-top:6px;">Optional. JPG, PNG, GIF or WEBP, up to 2 MB.</p>
                    @php $photoUrl = $row->exists && method_exists($row, 'imageUrl') ? $row->imageUrl() : null; @endphp
                    @if($photoUrl)
                        <div style="margin-top:8px;">
                            <img src="{{ $photoUrl }}" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:999px;border:1px solid #e7eaec;">
                            <label class="checkbox-inline" style="display:block;margin-top:6px;">
                                <input type="checkbox" name="remove_image" value="1"> Remove photo
                            </label>
                        </div>
                    @endif
                </div>
                <button class="btn btn-primary btn-sm">{{ $mode === 'edit' ? 'Save testimonial' : 'Add testimonial' }}</button>
                <a href="{{ route('admin.events.testimonials.index') }}" class="btn btn-white btn-sm">Back to list</a>
            </form>
        </div>
    </div>
</div>
@include('admin.partials.type-find-selects')
@endsection
