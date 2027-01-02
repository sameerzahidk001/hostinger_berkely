@extends('admin.layout.app')
@section('title', $speaker->exists ? 'Edit speaker' : 'Add speaker')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $speaker->exists ? 'Edit speaker' : 'Add speaker' }}</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.home') }}">Home</a></li>
            <li><a href="{{ route('admin.events.hub') }}">Events Hub</a></li>
            <li><a href="{{ route('admin.events.speaker-library.index') }}">Speakers</a></li>
            <li class="active"><strong>{{ $speaker->exists ? $speaker->name : 'Add' }}</strong></li>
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
            @if($speaker->event_id)
                <p class="text-muted">This speaker is already used on {{ optional($speaker->event)->title ?: 'an event' }}.</p>
            @endif
            <form method="POST" action="{{ $speaker->exists ? route('admin.events.speaker-library.update', $speaker->id) : route('admin.events.speaker-library.store') }}" enctype="multipart/form-data">
                @csrf
                @if($speaker->exists)
                    @method('PUT')
                @endif
                <div class="row">
                    <div class="col-md-4 form-group"><label>Name *</label><input name="name" class="form-control" required value="{{ old('name', $speaker->name) }}"></div>
                    <div class="col-md-4 form-group"><label>Job title</label><input name="job_title" class="form-control" value="{{ old('job_title', $speaker->job_title) }}"></div>
                    <div class="col-md-4 form-group"><label>Organisation</label><input name="organisation" class="form-control" value="{{ old('organisation', $speaker->organisation) }}"></div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Country</label>
                        @php
                            $selectedCountry = trim((string) old('country', $speaker->country ?? ''));
                            if ($selectedCountry === '') {
                                $selectedCountry = 'United Arab Emirates';
                            }
                            $countryNames = collect($countries ?? [])->pluck('name')->map(fn ($name) => trim((string) $name))->filter()->values();
                            $matchedCountry = $countryNames->first(fn ($name) => strcasecmp($name, $selectedCountry) === 0);
                            if ($matchedCountry) {
                                $selectedCountry = $matchedCountry;
                            }
                        @endphp
                        <select name="country" id="speaker-country" class="form-control js-type-find" data-placeholder="Type to find country">
                            <option value="">Select country</option>
                            @if($selectedCountry && ! $countryNames->contains($selectedCountry))
                                <option value="{{ $selectedCountry }}" selected>{{ $selectedCountry }}</option>
                            @endif
                            @foreach($countryNames as $countryName)
                                <option value="{{ $countryName }}" @selected($selectedCountry === $countryName)>{{ $countryName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group"><label>Credentials / education</label><input name="credentials" class="form-control" value="{{ old('credentials', $speaker->credentials) }}" placeholder="MBA, FCCA…"></div>
                </div>
                @if($speaker->user_id)
                    <p class="help-block"><a href="{{ url('/events/speakers/' . $speaker->user_id) }}" target="_blank" rel="noopener">Open public profile</a></p>
                @endif
                <div class="form-group">
                    <label>Bio / affiliations</label>
                    <textarea name="bio" class="form-control text-editor" rows="8">{!! old('bio', $speaker->bio) !!}</textarea>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Photo upload</label>
                        <input type="file" name="photo_file" class="form-control" accept="image/*">
                        <p class="help-block" style="margin-bottom:6px;">Or photo path</p>
                        <input name="photo" class="form-control" value="{{ old('photo', $speaker->photo) }}" placeholder="images/events/speakers/name.jpg">
                    </div>
                    <div class="col-md-3 form-group"><label>LinkedIn</label><input name="linkedin_url" class="form-control" value="{{ old('linkedin_url', $speaker->linkedin_url) }}"></div>
                    <div class="col-md-3 form-group"><label>Instagram</label><input name="instagram_url" class="form-control" value="{{ old('instagram_url', $speaker->instagram_url) }}"></div>
                    <div class="col-md-2 form-group"><label>Sort</label><input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $speaker->sort_order ?? 0) }}"></div>
                </div>
                @if($speaker->photoUrl())
                    <p><img src="{{ $speaker->photoUrl() }}" alt="" style="max-height:120px;object-fit:cover;"></p>
                @endif
                <label><input type="checkbox" name="is_public" value="1" {{ old('is_public', $speaker->exists ? $speaker->is_public : true) ? 'checked' : '' }}> Show on public page</label>
                <div style="margin-top:12px;">
                    <button class="btn btn-primary btn-sm">{{ $speaker->exists ? 'Save speaker' : 'Add speaker' }}</button>
                    <a href="{{ route('admin.events.speaker-library.index') }}" class="btn btn-white btn-sm">Back to list</a>
                </div>
            </form>
        </div>
    </div>
</div>
@include('admin.partials.type-find-selects')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var select = document.getElementById('speaker-country');
    if (!select || select.value) {
        return;
    }
    var fallback = 'United Arab Emirates';
    var exists = Array.prototype.some.call(select.options, function (option) {
        return option.value === fallback;
    });
    if (!exists) {
        select.appendChild(new Option(fallback, fallback, true, true));
    }
    select.value = fallback;
    if (window.jQuery && window.jQuery(select).hasClass('select2-hidden-accessible')) {
        window.jQuery(select).val(fallback).trigger('change');
    }
});
</script>
@endsection
