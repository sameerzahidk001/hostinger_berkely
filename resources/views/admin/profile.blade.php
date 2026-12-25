@extends('admin.layout.app')
@section('title', 'Profile')
@php
    $showInstructorForm = ! empty($showInstructorForm);
@endphp
@push('style')
<style>
    .mb { margin-bottom: 1.5rem; }
    .profile-section-heading {
        font-size: 22px;
        font-weight: 700;
        color: #bc1701;
        margin: 28px 0 14px;
        padding-bottom: 8px;
        border-bottom: 2px solid #f0d0cc;
        clear: both;
    }
    .profile-section-heading:first-child { margin-top: 8px; }
</style>
@endpush

@section('content')

<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col-lg-12">
        <h2>Profile</h2>
        <ol class="breadcrumb">
            <li>
                <a href="{{ $showInstructorForm ? route('user.home') : route('admin.home') }}">Home</a>
            </li>
            @if(! $showInstructorForm)
            <li>
                <a href="#">Users</a>
            </li>
            @endif
            <li class="active">
                <strong>Profile</strong>
            </li>
        </ol>
    </div>
</div>

<div class="wrapper wrapper-content">
    <div class="row animated fadeInRight">
        <div class="col-md-12">
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>Account Details</h5>
                </div>
                <div class="ibox-content">
                    <div class="text-center m-b-md">
                        <img src="{{ $showInstructorForm ? user_avatar_url($user) : user_avatar_url() }}"
                            alt="{{ $showInstructorForm ? ($user->name ?? '') : panel_profile_name() }}"
                            class="img-circle"
                            style="width:120px;height:120px;object-fit:cover;border:3px solid #e7eaec;" />
                        @if(! $showInstructorForm)
                            <p class="text-muted m-t-sm">Upload a profile photo (Admin &amp; staff users)</p>
                        @endif
                    </div>

                    @if(! $showInstructorForm)
                    <form role="form" action="{{route('admin.profile.update')}}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="current_image" value="{{ old('current_image', panel_profile_user()?->image) }}">
                        <div class="row">
                            <div class="col-lg-12 mb">
                                <label for="profile_image">Profile Photo</label>
                                <input class="form-control lms-profile-image-input" type="file" name="image" id="profile_image" accept="image/*" data-max-kb="{{ function_exists('lms_profile_image_max_kb') ? lms_profile_image_max_kb() : 300 }}">
                                <span class="help-block">Profile picture must be less than 300 KB.</span>
                                @error('image')
                                    <p class="text-danger text-xs italic">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="col-lg-12 mb">
                                <label for="">User Name</label>
                                <input class="form-control" type="text" name="username" value="{{ old('username', panel_profile_name()) }}">
                            </div>
                            <div class="col-lg-12 mb">
                                <label class="mb-1">Email</label>
                                <input class="form-control" type="text" name="email" value="{{ old('email', panel_profile_user()?->email) }}">
                            </div>
                            <div class="col-lg-12 mb">
                                <label class="mb-1">Password</label>
                                <input class="form-control" type="password" name="password" >
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-12" style="margin-top: 16px;text-align:right;">
                                <button class="btn btn-primary " type="submit"><i class="fa fa-check"></i>&nbsp;Update</button>
                                <button class="btn btn-warning" type="reset"><i class="fa fa-paste"></i> Reset</button>
                            </div>
                        </div>
                    </form>
                    @endif
                </div>
            </div>

            @if($showInstructorForm)
            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>Edit Profile</h5>
                    @if((int) ($user->is_on_web ?? 0) === 1)
                        <a href="{{ url('/instructor/' . $user->id) }}" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-primary pull-right" style="margin-top:6px;">View page</a>
                    @endif
                </div>
                <div class="ibox-content">
                    <form method="POST" action="{{ route('user.profile.update') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-md-12">
                                <h3 class="profile-section-heading">Basic information</h3>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="name">Full Name</label>
                                <input type="text" name="name" id="name" class="form-control"
                                    value="{{ old('name', $user->name) }}" placeholder="Enter Your Name">
                                @error('name') <p class="text-danger text-xs italic">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="image">Image</label>
                                <input type="hidden" name="current_image" value="{{ old('current_image', $user->image) }}">
                                <input type="file" name="image" id="image" class="form-control lms-profile-image-input" accept="image/*" data-max-kb="{{ function_exists('lms_profile_image_max_kb') ? lms_profile_image_max_kb() : 300 }}">
                                <span class="help-block">Profile picture must be less than 300 KB.</span>
                                @error('image') <p class="text-danger text-xs italic">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email">Email</label>
                                <input type="email" name="email" id="email" class="form-control"
                                    value="{{ old('email', $user->email) }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="mobile_number">Mobile Number</label>
                                <input type="tel" name="mobile_number" id="mobile_number" class="form-control"
                                    value="{{ old('mobile_number', $user->mobile_number) }}" placeholder="+9231*******">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="gender">Gender</label>
                                <select class="form-control" name="gender" id="gender">
                                    <option value="Male" {{ old('gender', $user->gender) == 'Male' ? 'selected' : '' }}>Male</option>
                                    <option value="Female" {{ old('gender', $user->gender) == 'Female' ? 'selected' : '' }}>Female</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="date_of_birth">Date Of Birth</label>
                                <input type="date" name="date_of_birth" id="date_of_birth" class="form-control"
                                    value="{{ old('date_of_birth', $user->date_of_birth) }}" max="{{ date('Y-m-d') }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="nationality">Nationality</label>
                                <input type="text" name="nationality" id="nationality" class="form-control"
                                    value="{{ old('nationality', $user->nationality) }}" placeholder="Enter Your Nationality">
                            </div>
                            <div class="col-md-12">
                                <h3 class="profile-section-heading">Address</h3>
                            </div>
                            <div class="col-md-12 mb-3">
                                <label for="address">Address</label>
                                <input type="text" name="address" id="address" class="form-control"
                                    value="{{ old('address', $user->address) }}" placeholder="Residential Address">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="post_code">Post Code</label>
                                <input type="text" name="post_code" id="post_code" class="form-control"
                                    value="{{ old('post_code', $user->post_code) }}" placeholder="Enter Post Code">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="city">City</label>
                                <input type="text" name="city" id="city" class="form-control"
                                    value="{{ old('city', $user->city) }}" placeholder="Enter Your City">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="country">Country</label>
                                <select class="form-control" name="country" id="country">
                                    @php $selectedCountry = old('country', $user->country); @endphp
                                    @if($selectedCountry && ! $countries->contains(fn ($country) => (string) $country->iso_code === (string) $selectedCountry || (string) $country->name === (string) $selectedCountry))
                                        <option value="{{ $selectedCountry }}" selected>{{ $selectedCountry }}</option>
                                    @endif
                                    @foreach($countries as $country)
                                        <option value="{{ $country->iso_code }}"
                                            {{ $country->iso_code == $selectedCountry || $country->name == $selectedCountry ? 'selected' : '' }}>
                                            {{ $country->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-12">
                                @include('admin.user._instructor_map_location', ['user' => $user])
                            </div>
                            <div class="col-md-12" id="instructor-fields">
                                @include('admin.user._instructor_profile_sections', ['user' => $user])
                                <h3 class="profile-section-heading">LinkedIn</h3>
                                <div class="form-group">
                                    <label for="linkedin">LinkedIn Profile URL</label>
                                    <input type="url" name="linkedin" id="linkedin" class="form-control"
                                        placeholder="https://www.linkedin.com/in/username"
                                        value="{{ old('linkedin', $user->linkedin) }}">
                                </div>
                                @include('admin.user._instructor_extra_fields', ['user' => $user])
                                @include('admin.user._instructor_showcase_fields', ['user' => $user])
                                @include('admin.user._instructor_dbs_fields', ['user' => $user])
                            </div>
                        </div>
                        <button class="btn btn-primary">Save</button>
                    </form>
                </div>
            </div>

            <div class="ibox float-e-margins">
                <div class="ibox-title">
                    <h5>Change your password</h5>
                </div>
                <div class="ibox-content">
                    <form method="POST" action="{{ route('user.profile.update.password') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="current_password">Current Password</label>
                                <input type="password" name="current_password" class="form-control" placeholder="Enter Current Password">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="password">New Password</label>
                                <input type="password" name="password" class="form-control" placeholder="Enter New Password">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="password_confirmation">Confirm Password</label>
                                <input type="password" name="password_confirmation" class="form-control" placeholder="Confirm New Password">
                            </div>
                        </div>
                        <button class="btn btn-primary">Save</button>
                    </form>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

@endsection

@if(!empty($showInstructorForm))
@push('script')
<script>
    $('#education-wrapper').on('click', '.remove-education', function () {
        $(this).closest('.education-group').remove();
    });
    function addEducationInput() {
        $('#education-wrapper').append(`
            <div class="form-group mb-2 education-group">
                <input type="text" name="education[]" class="form-control" placeholder="e.g. MBA, MSc?">
                <button type="button" class="btn btn-danger btn-sm remove-education"
                    style="margin-left: 10px; float: right; margin-top: 10px;">Remove</button>
            </div>
        `);
    }
    $('#pro-qual-wrapper').on('click', '.remove-pro-qual', function () {
        $(this).closest('.pro-qual-group').remove();
    });
    $('#add-pro-qual-btn').on('click', function () {
        $('#pro-qual-wrapper').append(`
            <div class="form-group mb-2 pro-qual-group">
                <input type="text" name="professional_qualifications[]" class="form-control" placeholder="e.g. CFA, ACCA, PMP?">
                <button type="button" class="btn btn-danger btn-sm remove-pro-qual" style="margin-left:10px;float:right;margin-top:10px;">Remove</button>
            </div>
        `);
    });
    $('#expertise-wrapper').on('click', '.remove-expertise', function () {
        $(this).closest('.expertise-group').remove();
    });
    $('#add-expertise-btn').on('click', function () {
        $('#expertise-wrapper').append(`
            <div class="form-group mb-2 expertise-group">
                <input type="text" name="expertise[]" class="form-control" placeholder="Enter specialisation">
                <button type="button" class="btn btn-danger btn-sm remove-expertise" style="margin-left:10px;float:right;margin-top:10px;">Remove</button>
            </div>
        `);
    });
    function plainTextLength(html) {
        var tmp = document.createElement('div');
        tmp.innerHTML = html || '';
        return (tmp.textContent || tmp.innerText || '').replace(/\u00a0/g, ' ').trim().length;
    }
    function bindEditorCounter(editor, counterId, max) {
        var el = document.getElementById(counterId);
        if (!el) return;
        var update = function () {
            el.textContent = '(' + plainTextLength(editor.getData()) + ' / ' + max + ' Characters)';
        };
        editor.model.document.on('change:data', update);
        update();
    }
    $(document).ready(function () {
        var editorOpts = {
            toolbar: [
                'heading', '|', 'bold', 'italic', '|',
                'alignment', 'bulletedList', 'numberedList', '|',
                'link', 'blockQuote', '|',
                'insertTable', 'tableColumn', 'tableRow', 'mergeTableCells', '|',
                'undo', 'redo', '|',
                'indent', 'outdent', '|'
            ],
        };
        [
            { id: 'short_description', counter: 'short_char_count', max: 500 },
            { id: 'experience', counter: 'experience_char_count', max: 5000 },
            { id: 'executive_experience', counter: 'executive_char_count', max: 2000 },
            { id: 'training_expertise', counter: 'training_char_count', max: 2000 },
            { id: 'corporate_training', counter: 'corporate_char_count', max: 2000 },
            { id: 'institutions', counter: 'institutions_char_count', max: 2000 },
        ].forEach(function (cfg) {
            var el = document.getElementById(cfg.id);
            if (!el || typeof ClassicEditor === 'undefined') return;
            ClassicEditor.create(el, editorOpts)
                .then(function (editor) { bindEditorCounter(editor, cfg.counter, cfg.max); })
                .catch(function (error) { console.error('CKEditor initialization error:', error); });
        });
    });
</script>
@endpush
@endif
