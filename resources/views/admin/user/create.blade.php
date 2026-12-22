@extends('admin.layout.app')
@section('title', 'Subjects')
@push('style')
<style>
    .page-heading{
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
    }
    .display-flex{
        display: flex;
        gap: 15px;
        margin-bottom: 15px;
    }
    .col{
        flex: 1;
    }
    .card{
        border: 1px solid #efefef;
        border-radius: 5px;
        padding: 15px;
        box-shadow: 0 .125rem .25rem rgba(0, 0, 0, .075);
        background-color: #fff;
    }
    .card.radio-checked {
        transition: border-color 0.3s ease-in-out;
        cursor: pointer;
    }

    .radio-checked:has(input[type="radio"]:checked) {
        border-color: #304FFE !important;
    }
    .role-section-title {
        width: 100%;
        margin: 0 0 10px;
        font-size: 13px;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: #1ab394;
    }
    .role-cards-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 8px;
    }
    .role-cards-wrap .role-card-col {
        flex: 1 1 220px;
        max-width: 280px;
    }
</style>
@endpush
@section('content')
@php $section = $section ?? request('section', 'school'); @endphp

<div class="row wrapper border-bottom white-bg page-heading">
    <div class="col">
        @php
            $createSection = $section ?? 'school';
            $createTitle = match ($createSection) {
                'journal' => 'Add Journal User',
                'events' => 'Add Event User',
                default => 'Add School User',
            };
            $createListUrl = match ($createSection) {
                'journal' => route('users', ['type' => 'journal_author']),
                'events' => route('users', ['type' => 'event_attendee']),
                default => route('users', ['type' => 'student']),
            };
            $createListLabel = match ($createSection) {
                'journal' => 'Journal Users',
                'events' => 'Event Users',
                default => 'School Users',
            };
        @endphp
        <h2>{{ $createTitle }}</h2>
        <ol class="breadcrumb">
            <li>
                <a href="{{ route('admin.home') }}">Home</a>
            </li>
            <li>
                <a href="{{ $createListUrl }}">{{ $createListLabel }}</a>
            </li>
            <li class="active">
                <strong>Create</strong>
            </li>
        </ol>
    </div>
</div>

<div class="wrapper wrapper-content animated fadeInRight" style="padding-bottom:0px;">
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox float-e-margins" style="margin-bottom: 0;">
                <div class="ibox-title">
                    <h5>{{ match ($createSection) { 'journal' => 'Journal roles only', 'events' => 'Event roles only', 'consulting' => 'Consulting roles only', default => 'School roles only' } }}</h5>
                    <div class="ibox-tools">
                        @if($createSection !== 'school')
                            <a href="{{ route('users.create', ['section' => 'school']) }}" class="btn btn-xs btn-white">School</a>
                        @endif
                        @if($createSection !== 'journal')
                            <a href="{{ route('users.create', ['section' => 'journal']) }}" class="btn btn-xs btn-white">Journal</a>
                        @endif
                        @if($createSection !== 'events')
                            <a href="{{ route('users.create', ['section' => 'events']) }}" class="btn btn-xs btn-white">Events</a>
                        @endif
                        @if($createSection !== 'consulting')
                            <a href="{{ route('users.create', ['section' => 'consulting']) }}" class="btn btn-xs btn-white">Consulting</a>
                        @endif
                    </div>
                </div>
                <div class="ibox-content">
                    <form role="form" action="{{ route('users.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="section" value="{{ $section }}">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="role-section-title">{{ match ($createSection ?? ($section ?? 'school')) { 'journal' => 'Journal', 'events' => 'Events', 'consulting' => 'Consulting', default => 'School' } }} — select one role</div>
                                <div class="role-cards-wrap">
                                    @forelse ($roles as $key => $role)
                                        <div class="role-card-col">
                                            <label class="card rounded shadow radio-checked" for="{{ $role->name }}-radio" style="display:block;height:100%;">
                                                <div class="card-body">
                                                    <input type="radio" name="role" value="{{ $role->id }}"
                                                        id="{{ $role->name }}-radio" hidden
                                                        {{ old('role', $key == 0 ? $role->id : '') == $role->id ? 'checked' : '' }}>
                                                    <h5 class="card-title">{{ role_display_name($role->name) }}</h5>
                                                    <p class="text-muted" style="margin:0;">{{ $role->description }}</p>
                                                </div>
                                            </label>
                                        </div>
                                    @empty
                                        <p class="text-muted">No roles available for this section.</p>
                                    @endforelse
                                </div>
                                @error('role')
                                    <p class="text-danger text-xs italic">{{ $message }}</p>
                                @enderror
                            </div>
                            <!-- Name -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="name">Name</label>
                                    <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
                                    @error('name')
                                        <p class="text-danger text-xs italic">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>User ID</label>
                                    <input type="text" class="form-control" value="Assigned automatically on save" readonly>
                                    <span class="help-block">Format BSB0000001 (10 characters). Fixed on the user.</span>
                                </div>
                            </div>

                            <!-- Email -->
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required>
                                    @error('email')
                                        <p class="text-danger text-xs italic">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-4" style="margin-bottom: 15px;">
                                <label for="mobile_number">Mobile Number</label>
                                <input type="tel" name="mobile_number" id="mobile_number"  value="{{ old('mobile_number') }}"class="form-control" placeholder="+9231*******">
                                @error('mobile_number')
                                    <p class="text-danger text-xs italic">{{ $message }}</p>
                                @enderror
                            </div>
                       
                            <div class="col-lg-6" style="margin-bottom: 15px;">
                                <label for="image_path">Select Image</label>
                                <div class="input-group">
                                    <input type="text" id="image_path" name="image_path" class="form-control" readonly
                                        onclick="showFileModal()"
                                        value="{{ old('image_path') }}">
                                    <span class="input-group-btn">
                                        <button class="btn btn-default" type="button"
                                            onclick="showFileModal()">Browse</button>
                                    </span>
                                </div>

                                @error('image_path') <span class="help-block text-danger">{{ $message }}</span> @enderror
                                @error('local_file_input') <span class="help-block text-danger">{{ $message }}</span> @enderror

                                <!-- Hidden file input -->
                                <input type="file" id="local_file_input" name="local_file_input" class="lms-profile-image-input" style="display: none;"
                                    accept="image/*" data-max-kb="{{ function_exists('lms_profile_image_max_kb') ? lms_profile_image_max_kb() : 300 }}" onchange="uploadLocalFile(this)">

                                <!-- File Source Modal -->
                                <div id="fileModal" class="modal fade" tabindex="-1" role="dialog"
                                    aria-labelledby="fileModalLabel">
                                    <div class="modal-dialog modal-sm">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                <h4 class="modal-title" id="fileModalLabel">Select Image</h4>
                                            </div>
                                            <div class="modal-body text-center">
                                                <button type="button" class="btn btn-primary btn-block"
                                                    onclick="pickLocalFile()">Upload from Computer</button>
                                                <button type="button" class="btn btn-success btn-block"
                                                    onclick="showFileManagerModal()">Choose from File Manager</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- File Manager Modal -->
                                <div id="fileManagerModal" class="modal fade" tabindex="-1" role="dialog">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                <h4 class="modal-title">Choose Image</h4>
                                            </div>

                                            <div class="modal-body" style="max-height: 65vh; overflow-y: auto;"
                                                id="fileManagerModalBody">
                                                {{-- Your image grid with checkboxes --}}
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary"
                                                    data-dismiss="modal">Cancel</button>
                                                <button type="button" class="btn btn-primary"
                                                    onclick="confirmImageSelection()">Select</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6" style="margin-bottom: 15px;">
                                <label for="gender">Gender</label>
                                <select class="form-control" name="gender" id="gender">
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                                @error('gender')
                                    <p class="text-danger text-xs italic">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="col-md-6" style="margin-bottom: 15px;">
                                <label for="date_of_birth">Date Of Birth</label>
                                <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" max="{{ date('Y-m-d') }}" value="{{ old('date_of_birth') }}">
                                @error('date_of_birth')
                                    <p class="text-danger text-xs italic">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="col-md-6" style="margin-bottom: 15px;">
                                <label for="nationality">Nationality</label>
                                <input type="text" name="nationality" id="nationality" class="form-control" placeholder="Enter Your Nationality" value="{{ old('nationality') }}">
                                @error('nationality')
                                    <p class="text-danger text-xs italic">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="col-md-12" style="margin-bottom: 15px;">
                                <label for="city">Address</label>
                                <input type="text" name="address" id="address" class="form-control" placeholder="Residentail Address" value="{{ old('address') }}">
                                @error('address')
                                    <p class="text-danger text-xs italic">{{ $message }}</p>
                                @enderror
                            </div>
                                
                            <div class="col-md-4" style="margin-bottom: 15px;">
                                <label for="post_code">Post Code</label>
                                <input type="text" name="post_code" id="post_code" class="form-control" placeholder="Enter Post Code" value="{{ old('post_code') }}">
                                @error('post_code')
                                    <p class="text-danger text-xs italic">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="col-md-4" style="margin-bottom: 15px;">
                                <label for="city">City</label>
                                <input type="text" name="city" id="city" class="form-control" placeholder="Enter Your City Name" value="{{ old('city') }}">
                                @error('city')
                                    <p class="text-danger text-xs italic">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="col-md-4" style="margin-bottom: 15px;">
                                <label for="country">Country living <span class="text-danger">*</span></label>
                                <select class="form-control" name="country" id="country" required>
                                    <option value="">Select country living</option>
                                    @foreach($countries as $country)
                                        <option value="{{ $country->iso_code }}" {{ old('country') == $country->iso_code ? 'selected' : '' }}>{{ $country->name }}</option>
                                    @endforeach
                                </select>
                                @error('country')
                                    <p class="text-danger text-xs italic">{{ $message }}</p>
                                @enderror
                            </div>
                            
                                 <!-- Password -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="password">Password</label>
                                    <input type="password" name="password" id="password" class="form-control" required value="{{ old('city') }}">
                                    @error('password')
                                        <p class="text-danger text-xs italic">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <!-- Account Status -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="approved">Status</label>
                                    <select name="approved" id="approved" class="form-control">
                                        <option value="1" {{ old('approved', '1') == 1 ? 'selected' : '' }}>Active</option>
                                        <option value="0" {{ old('approved', '1') == 0 ? 'selected' : '' }}>Disabled</option>
                                    </select>
                                    @error('approved')
                                        <p class="text-danger text-xs italic">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12" id="instructor-fields" style="display: none;">
                            <style>
                                .profile-section-heading {
                                    font-size: 22px;
                                    font-weight: 700;
                                    color: #bc1701;
                                    margin: 28px 0 14px;
                                    padding-bottom: 8px;
                                    border-bottom: 2px solid #f0d0cc;
                                    clear: both;
                                }
                            </style>
                            <h3 class="profile-section-heading">Address — map location</h3>
                            @include('admin.user._instructor_map_location', ['user' => new \App\Models\User()])
                            @include('admin.user._instructor_profile_sections', ['user' => new \App\Models\User()])
                            <h3 class="profile-section-heading">LinkedIn</h3>
                            <div class="form-group">
                                <label for="linkedin">LinkedIn Profile URL</label>
                                <input type="url" name="linkedin" id="linkedin" class="form-control"
                                    placeholder="https://www.linkedin.com/in/username" value="{{ old('linkedin') }}">
                            </div>
                            @include('admin.user._instructor_extra_fields', ['user' => new \App\Models\User()])
                            @include('admin.user._instructor_showcase_fields', ['user' => new \App\Models\User()])
                            @include('admin.user._instructor_dbs_fields', ['user' => new \App\Models\User()])
                        </div>
                        <div class="row">
                            <div class="col-lg-12" style="margin-top: 16px;text-align:right;"> 
                                <button class="btn btn-primary " type="submit"><i class="fa fa-check"></i>&nbsp;Submit</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('script')
<script>
    function showFileModal() {
        $('#fileModal').modal('show');
    }

    function pickLocalFile() {
        $('#fileModal').modal('hide');
        $('#local_file_input').click();
    }

    function uploadLocalFile(input) {
        if (!input.files[0]) {
            return;
        }
    }

    function showFileManagerModal() {
        $('#fileModal').modal('hide');
        $('#fileModal').on('hidden.bs.modal', function () {
            $('#fileManagerModal').modal('show');
            $('#fileManagerModalBody').html('<div class="text-center p-4"><i class="fa fa-spinner fa-spin fa-2x"></i> Loading...</div>');
            $('#fileManagerModalBody').load("{{ route('file-manager.index', ['type' => 'image']) }}");
            $(this).off('hidden.bs.modal');
        });
    }

    let selectedImageURLs = [];

    function selectImage(url) {
        const isMultiple = $('#image_path').prop('multiple');
        if (isMultiple) {
            if (!selectedImageURLs.includes(url)) selectedImageURLs.push(url);
        } else {
            selectedImageURLs = [url];
        }

        $('.file-thumbnail').removeClass('selected');
        selectedImageURLs.forEach(function (selected) {
            $(`.file-thumbnail[data-url="${selected}"]`).addClass('selected');
        });
    }

    function confirmImageSelection() {
        const isMultiple = $('#image_path').prop('multiple');
        if (isMultiple) {
            $('#image_path').val(selectedImageURLs.join(','));
        } else {
            $('#image_path').val(selectedImageURLs.length > 0 ? selectedImageURLs[0] : '');
        }
        $('#fileManagerModal').modal('hide');
    }

    function checkRoleAndToggleFields() {
        const selectedRole = $('input[name="role"]:checked').closest('label').find('h5').text().trim().toLowerCase();
        if (selectedRole === 'instructor') {
            $('#instructor-fields').slideDown();
        } else {
            $('#instructor-fields').slideUp();
        }
    }

    function addEducationInput() {
        $('#education-wrapper').append(`
            <div class="form-group mb-2 education-group">
                <input type="text" name="education[]" class="form-control" placeholder="Enter education">
                <button type="button" class="btn btn-danger btn-sm remove-education" style="margin-left: 10px; float: right; margin-top: 10px;">Remove</button>
            </div>
        `);
    }

    $(document).ready(function () {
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

        // Initial check
        checkRoleAndToggleFields();

        // Role change toggle
        $('input[name="role"]').change(function () {
            checkRoleAndToggleFields();
        });

        // Remove education input
        $('#education-wrapper').on('click', '.remove-education', function () {
            $(this).closest('.education-group').remove();
        });

        $('#pro-qual-wrapper').on('click', '.remove-pro-qual', function () {
            $(this).closest('.pro-qual-group').remove();
        });
        $('#add-pro-qual-btn').on('click', function () {
            $('#pro-qual-wrapper').append(`
                <div class="form-group mb-2 pro-qual-group">
                    <input type="text" name="professional_qualifications[]" class="form-control" placeholder="e.g. CFA, ACCA, PMP…">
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
    });
</script>
@endpush