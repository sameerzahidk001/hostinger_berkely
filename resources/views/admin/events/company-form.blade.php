@extends('admin.layout.app')
@section('title', $company->exists ? 'Edit company' : 'Add company')
@section('content')
<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-10">
        <h2>{{ $company->exists ? 'Edit company' : 'Add company' }}</h2>
        <ol class="breadcrumb">
            <li><a href="{{ route('admin.home') }}">Home</a></li>
            <li><a href="{{ route('admin.events.hub') }}">Events Hub</a></li>
            <li><a href="{{ route('admin.events.companies.index') }}">Companies</a></li>
            <li class="active"><strong>{{ $company->exists ? $company->company_name : 'Add' }}</strong></li>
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
            <form method="POST" action="{{ $company->exists ? route('admin.events.companies.update', $company->id) : route('admin.events.companies.store') }}" enctype="multipart/form-data">
                @csrf
                @if($company->exists)
                    @method('PUT')
                @endif
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Company name *</label>
                        <input name="company_name" class="form-control" required maxlength="180" value="{{ old('company_name', $company->company_name) }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Country</label>
                        <input name="country" class="form-control" maxlength="120" value="{{ old('country', $company->country ?? '') }}" placeholder="Country">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Website URL</label>
                        <input name="website_url" class="form-control" maxlength="255" value="{{ old('website_url', $company->website_url) }}" placeholder="https://">
                    </div>
                </div>
                <div class="form-group">
                    <label>Short bio</label>
                    <textarea name="bio" class="form-control" rows="3" maxlength="2000" placeholder="Brief company description shown under the logo">{{ old('bio', $company->bio) }}</textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Logo upload{{ $company->logoUrl() ? '' : ' *' }}</label>
                        <input type="file" name="logo_file" class="form-control" accept="image/*" @if(! $company->logoUrl()) required @endif>
                        @if($company->logoUrl())
                            <div style="margin-top:8px;">
                                <img src="{{ $company->logoUrl() }}" alt="" style="max-height:64px;max-width:180px;object-fit:contain;background:#f8f8f8;padding:4px;">
                            </div>
                        @endif
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Or logo path</label>
                        <input name="logo" class="form-control" value="{{ old('logo', $company->logo) }}" placeholder="images/events/partners/logo.png">
                    </div>
                </div>
                <button class="btn btn-primary btn-sm">{{ $company->exists ? 'Save company' : 'Add company' }}</button>
                <a href="{{ route('admin.events.companies.index') }}" class="btn btn-white btn-sm">Back to list</a>
            </form>
        </div>
    </div>
</div>
@endsection
