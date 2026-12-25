@extends('layouts.app')
@section('title', 'Journal profile')
@section('content')
@include('journal.portal._nav')
@php
    \App\Models\User::ensureInstructorExtraColumns();
    \App\Models\User::ensureLatLngColumns();
    $academicRows = old('education', method_exists($user, 'educationList') ? $user->educationList() : []);
    if ($academicRows === []) { $academicRows = ['']; }
    $proQualRows = old('professional_qualifications', method_exists($user, 'professionalQualificationsList') ? $user->professionalQualificationsList() : []);
    if ($proQualRows === []) { $proQualRows = ['']; }
    $expertiseRows = old('expertise', method_exists($user, 'expertiseList') ? $user->expertiseList() : []);
    if ($expertiseRows === []) { $expertiseRows = ['']; }
    $recognitionOptions = \App\Models\User::teachingRecognitionOptions();
    $selectedRecognition = old('teaching_recognition', method_exists($user, 'teachingRecognitionList') ? $user->teachingRecognitionList() : []);
    $methodOptions = \App\Models\User::teachingMethodologyOptions();
    $selectedMethods = old('teaching_methodology', method_exists($user, 'teachingMethodologyList') ? $user->teachingMethodologyList() : []);
    $availability = old('availability', method_exists($user, 'availabilityData') ? $user->availabilityData() : []);
    $availFlexible = old('availability.flexible', $availability['flexible'] ?? 'no');
    $dayCodes = \App\Models\User::teachingAvailabilityDays();
    $slotCodes = \App\Models\User::teachingAvailabilitySlots();
    $grid = old('availability.grid');
    if (! is_array($grid)) {
        $grid = method_exists($user, 'availabilityGrid') ? $user->availabilityGrid() : [];
    }
    $showcase = method_exists($user, 'instructorShowcaseData') ? $user->instructorShowcaseData() : [];
    $conferenceItems = old('conference.items', $showcase['conference_speaking']['items'] ?? []);
    if ($conferenceItems === []) { $conferenceItems = [['name' => '', 'venue' => '', 'date' => '', 'link' => '']]; }
    $awardsRows = old('awards', $showcase['awards'] ?? []);
    if ($awardsRows === []) { $awardsRows = [['image' => '', 'name' => '', 'venue' => '', 'date' => '', 'link' => '']]; }
    $booksRows = old('books', $showcase['books'] ?? []);
    if ($booksRows === []) { $booksRows = [['image' => '', 'name' => '', 'description' => '', 'link' => '']]; }
    $articleTopics = old('articles.topics', $showcase['articles_writing']['topics'] ?? []);
    if ($articleTopics === []) { $articleTopics = [['title' => '', 'link' => '']]; }
    $podcastRows = old('podcasts', $showcase['podcasts'] ?? []);
    if ($podcastRows === []) { $podcastRows = [['image' => '', 'name' => '', 'date' => '', 'link' => '']]; }
    $conferenceImage = old('conference.existing_image', $showcase['conference_speaking']['image'] ?? '');
    $articlesDescription = old('articles.description', $showcase['articles_writing']['description'] ?? '');
    $dbs = old('dbs', method_exists($user, 'dbsBackgroundData') ? $user->dbsBackgroundData() : []);
    $holds = old('dbs.holds_certificate', $dbs['holds_certificate'] ?? '');
    $lat = old('latitude', $user->latitude ?? '');
    $lng = old('longitude', $user->longitude ?? '');
@endphp
<div class="container mx-auto px-4 pb-16 max-w-3xl" style="padding-top:28px;">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-3xl font-bold text-[#000435] mb-1">My profile</h1>
            <p class="text-gray-600 mb-0">Update your instructor-style profile details. Name, email, phone, and photo are shared across School, Events, and Journal.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-6 p-3 bg-red-50 border border-red-200 text-red-800">
            <ul class="mb-0 pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('journal.public._form-card-styles')
    @include('journal.public._char-limit')
    <style>
        .journal-profile-heading {
            margin: 22px 0 12px;
            color: #000435;
            font-size: 20px;
            font-weight: 700;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 6px;
        }
        .journal-profile-heading:first-child { margin-top: 0; }
        .journal-repeat-row { display: flex; gap: 8px; align-items: flex-start; margin: 0 0 8px; }
        .journal-repeat-row input { flex: 1; }
        .journal-mini-btn {
            background: #000435;
            color: #fff;
            border: 0;
            padding: 8px 12px;
            cursor: pointer;
            font-size: 13px;
        }
        .journal-mini-btn.is-light { background: #e5e7eb; color: #111827; }
        .journal-check-grid { display: grid; gap: 6px; }
        .journal-avail-table { width: 100%; border-collapse: separate; border-spacing: 6px; }
        .journal-avail-table th, .journal-avail-table td { text-align: center; font-size: 13px; }
        .journal-avail-table th.slot-label { text-align: left; white-space: nowrap; }
        .journal-avail-cell {
            display: inline-flex; align-items: center; justify-content: center;
            width: 42px; height: 36px; border-radius: 8px; border: 1px solid #d9d9d9;
            background: #f3f3f3; cursor: pointer; position: relative; margin: 0;
        }
        .journal-avail-cell input { position: absolute; opacity: 0; width: 100%; height: 100%; margin: 0; cursor: pointer; }
        .journal-avail-cell .mark { color: transparent; pointer-events: none; }
        .journal-avail-cell.is-on, .journal-avail-cell:has(input:checked) { background: #3b82f6; border-color: #2563eb; }
        .journal-avail-cell.is-on .mark, .journal-avail-cell:has(input:checked) .mark { color: #fff; }
        .journal-showcase-card { border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px; margin: 0 0 10px; background: #fafafa; }
        .journal-form-card .ck-editor { width: 100%; margin: 0 0 8px; }
        .journal-form-card .ck-editor__editable { min-height: 120px; }
    </style>

    <form method="POST" action="{{ route('journal.profile.update') }}" enctype="multipart/form-data" class="journal-form-card space-y-4" id="journal-profile-form">
        @csrf
        @method('PUT')

        <h2 class="journal-profile-heading">Basic information</h2>
        <div>
            <label class="block text-sm mb-1">Full name *</label>
            <input type="text" name="name" class="w-full border p-2" required maxlength="255" data-maxlength="255" value="{{ old('name', $user->name) }}">
        </div>
        <div>
            <label class="block text-sm mb-1">Email *</label>
            <input type="email" name="email" class="w-full border p-2" required maxlength="255" data-maxlength="255" value="{{ old('email', $user->email) }}">
        </div>
        <div>
            <label class="block text-sm mb-1">Phone number *</label>
            <input type="text" name="mobile_number" class="w-full border p-2" required maxlength="20" data-maxlength="20" value="{{ old('mobile_number', $user->mobile_number) }}">
        </div>
        <div>
            <label class="block text-sm mb-1">Profile picture</label>
            <input type="hidden" name="current_image" value="{{ old('current_image', $user->image) }}">
            <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" class="w-full border p-2">
            @if(trim((string) $user->image) !== '')
                <img src="{{ user_avatar_url($user) }}" alt="{{ $user->name }}" style="display:block;width:96px;height:96px;object-fit:cover;margin-top:8px;border-radius:8px;">
            @endif
        </div>
        <div>
            <label class="block text-sm mb-1">Gender</label>
            <select name="gender" class="w-full border p-2">
                <option value="">—</option>
                <option value="Male" {{ old('gender', $user->gender) === 'Male' ? 'selected' : '' }}>Male</option>
                <option value="Female" {{ old('gender', $user->gender) === 'Female' ? 'selected' : '' }}>Female</option>
                <option value="Other" {{ old('gender', $user->gender) === 'Other' ? 'selected' : '' }}>Other</option>
            </select>
        </div>
        <div>
            <label class="block text-sm mb-1">Date of birth</label>
            <input type="date" name="date_of_birth" class="w-full border p-2" value="{{ old('date_of_birth', $user->date_of_birth) }}" max="{{ date('Y-m-d') }}">
        </div>
        <div>
            <label class="block text-sm mb-1">Nationality</label>
            <input type="text" name="nationality" class="w-full border p-2" maxlength="255" data-maxlength="255" value="{{ old('nationality', $user->nationality) }}">
        </div>

        <h2 class="journal-profile-heading">Address</h2>
        <div>
            <label class="block text-sm mb-1">Address</label>
            <input type="text" name="address" class="w-full border p-2" maxlength="255" data-maxlength="255" value="{{ old('address', $user->address) }}">
        </div>
        <div>
            <label class="block text-sm mb-1">Post code</label>
            <input type="text" name="post_code" class="w-full border p-2" maxlength="20" data-maxlength="20" value="{{ old('post_code', $user->post_code) }}">
        </div>
        <div>
            <label class="block text-sm mb-1">City</label>
            <input type="text" name="city" class="w-full border p-2" maxlength="100" data-maxlength="100" value="{{ old('city', $user->city) }}">
        </div>
        <div>
            <label class="block text-sm mb-1">Country living</label>
            <select name="country" class="w-full border p-2">
                <option value="">Select country living</option>
                @php $selectedCountry = old('country', $user->country); @endphp
                @if($selectedCountry && ! $countries->contains(fn ($country) => (string) $country->iso_code === (string) $selectedCountry || (string) $country->name === (string) $selectedCountry))
                    <option value="{{ $selectedCountry }}" selected>{{ $selectedCountry }}</option>
                @endif
                @foreach($countries as $country)
                    <option value="{{ $country->iso_code }}" {{ $country->iso_code == $selectedCountry || $country->name == $selectedCountry ? 'selected' : '' }}>{{ $country->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm mb-1">Map location</label>
            <p class="text-sm text-gray-600 mb-2">Used for nearby trainer search. Click the button to use GPS, or enter coordinates.</p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <input type="number" step="any" name="latitude" id="latitude" class="w-full border p-2" value="{{ $lat }}" placeholder="Latitude">
                <input type="number" step="any" name="longitude" id="longitude" class="w-full border p-2" value="{{ $lng }}" placeholder="Longitude">
            </div>
            <div style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="journal-mini-btn" id="use-my-location-btn">Use my current location</button>
                <button type="button" class="journal-mini-btn is-light" id="clear-map-location-btn">Clear map location</button>
            </div>
            <p id="map-location-status" class="text-sm text-gray-600 mt-2 mb-0">
                @if(filled($lat) && filled($lng))
                    Location saved ({{ number_format((float) $lat, 5) }}, {{ number_format((float) $lng, 5) }}).
                @else
                    No map location set yet.
                @endif
            </p>
        </div>

        <h2 class="journal-profile-heading">Professional Profile</h2>
        <div>
            <label class="block text-sm mb-1">Professional Profile</label>
            <textarea name="short_description" id="short_description" class="w-full border p-2 text-editor" rows="3" data-maxlength="500">{!! old('short_description', $user->short_description) !!}</textarea>
        </div>

        <h2 class="journal-profile-heading">Academic Qualifications</h2>
        <div id="education-wrapper">
            @foreach($academicRows as $edu)
                <div class="journal-repeat-row education-group">
                    <input type="text" name="education[]" class="w-full border p-2" maxlength="255" data-maxlength="255" placeholder="e.g. MBA, MSc…" value="{{ $edu }}">
                    @if(! $loop->first)
                        <button type="button" class="journal-mini-btn is-light remove-repeat">Remove</button>
                    @endif
                </div>
            @endforeach
        </div>
        <button type="button" class="journal-mini-btn" id="add-education-btn">Add More</button>

        <h2 class="journal-profile-heading">Professional Qualifications &amp; Certifications</h2>
        <div id="pro-qual-wrapper">
            @foreach($proQualRows as $item)
                <div class="journal-repeat-row pro-qual-group">
                    <input type="text" name="professional_qualifications[]" class="w-full border p-2" maxlength="255" data-maxlength="255" placeholder="e.g. CFA, ACCA, PMP…" value="{{ $item }}">
                    @if(! $loop->first)
                        <button type="button" class="journal-mini-btn is-light remove-repeat">Remove</button>
                    @endif
                </div>
            @endforeach
        </div>
        <button type="button" class="journal-mini-btn" id="add-pro-qual-btn">Add More</button>

        <h2 class="journal-profile-heading">Executive &amp; Industry Experience</h2>
        <div>
            <textarea name="executive_experience" id="executive_experience" class="w-full border p-2 text-editor" rows="4" data-maxlength="2000">{!! old('executive_experience', $user->executive_experience) !!}</textarea>
        </div>

        <h2 class="journal-profile-heading">Teaching &amp; Academic Experience</h2>
        <div>
            <textarea name="experience" id="experience" class="w-full border p-2 text-editor" rows="4" data-maxlength="5000">{!! old('experience', $user->experience) !!}</textarea>
        </div>

        <h2 class="journal-profile-heading">Teaching Recognition and Certificates</h2>
        <div class="journal-check-grid">
            @foreach($recognitionOptions as $value => $label)
                <label class="flex items-center gap-2 text-sm" style="font-weight:400;">
                    <input type="checkbox" name="teaching_recognition[]" value="{{ $value }}" {{ in_array($value, (array) $selectedRecognition, true) ? 'checked' : '' }}>
                    {{ $label }}
                </label>
            @endforeach
        </div>

        <h2 class="journal-profile-heading">Professional Training Expertise</h2>
        <div>
            <textarea name="training_expertise" id="training_expertise" class="w-full border p-2 text-editor" rows="4" data-maxlength="2000">{!! old('training_expertise', $user->training_expertise) !!}</textarea>
        </div>

        <h2 class="journal-profile-heading">Corporate &amp; Executive Training Experience</h2>
        <div>
            <textarea name="corporate_training" id="corporate_training" class="w-full border p-2 text-editor" rows="4" data-maxlength="2000">{!! old('corporate_training', $user->corporate_training) !!}</textarea>
        </div>

        <h2 class="journal-profile-heading">Professional &amp; Academic Specialisations</h2>
        <div id="expertise-wrapper">
            @foreach($expertiseRows as $item)
                <div class="journal-repeat-row expertise-group">
                    <input type="text" name="expertise[]" class="w-full border p-2" maxlength="255" data-maxlength="255" placeholder="Enter specialisation" value="{{ $item }}">
                    @if(! $loop->first)
                        <button type="button" class="journal-mini-btn is-light remove-repeat">Remove</button>
                    @endif
                </div>
            @endforeach
        </div>
        <button type="button" class="journal-mini-btn" id="add-expertise-btn">Add More</button>

        <h2 class="journal-profile-heading">Institutions &amp; Organisations</h2>
        <div>
            <textarea name="institutions" id="institutions" class="w-full border p-2 text-editor" rows="4" data-maxlength="2000">{!! old('institutions', $user->institutions) !!}</textarea>
        </div>

        <h2 class="journal-profile-heading">LinkedIn</h2>
        <div>
            <label class="block text-sm mb-1">LinkedIn Profile URL</label>
            <input type="url" name="linkedin" class="w-full border p-2" maxlength="255" data-maxlength="255" placeholder="https://www.linkedin.com/in/username" value="{{ old('linkedin', $user->linkedin) }}">
        </div>

        <h2 class="journal-profile-heading">Teaching Availability</h2>
        <input type="hidden" name="availability[type]" value="grid">
        <p class="text-sm text-gray-600 mb-2">Click a cell to mark when you are available. Blue = available.</p>
        <div style="overflow-x:auto;">
            <table class="journal-avail-table">
                <thead>
                    <tr>
                        <th></th>
                        @foreach($dayCodes as $day => $dayLabel)
                            <th>{{ $dayLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($slotCodes as $slot => $slotLabel)
                        <tr>
                            <th class="slot-label">{{ $slotLabel }}</th>
                            @foreach($dayCodes as $day => $dayLabel)
                                @php $on = ! empty($grid[$day][$slot]); @endphp
                                <td>
                                    <label class="journal-avail-cell {{ $on ? 'is-on' : '' }}">
                                        <input type="checkbox" name="availability[grid][{{ $day }}][{{ $slot }}]" value="1" {{ $on ? 'checked' : '' }} onchange="this.parentElement.classList.toggle('is-on', this.checked)">
                                        <span class="mark">✓</span>
                                    </label>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div>
            <label class="block text-sm mb-1">Flexible schedule?</label>
            <select name="availability[flexible]" class="w-full border p-2">
                <option value="no" {{ $availFlexible === 'no' || $availFlexible === false || $availFlexible === '0' ? 'selected' : '' }}>No</option>
                <option value="yes" {{ $availFlexible === 'yes' || $availFlexible === true || $availFlexible === '1' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>

        <h2 class="journal-profile-heading">Teaching Methodology</h2>
        <div class="journal-check-grid">
            @foreach($methodOptions as $value => $label)
                <label class="flex items-center gap-2 text-sm" style="font-weight:400;">
                    <input type="checkbox" name="teaching_methodology[]" value="{{ $value }}" {{ in_array($value, (array) $selectedMethods, true) ? 'checked' : '' }}>
                    {{ $label }}
                </label>
            @endforeach
        </div>

        <h2 class="journal-profile-heading">Conference Speaking</h2>
        <div>
            <label class="block text-sm mb-1">Left-side image</label>
            <input type="file" name="conference_image" accept="image/jpeg,image/png,image/jpg,image/webp" class="w-full border p-2">
            <input type="hidden" name="conference[existing_image]" value="{{ $conferenceImage }}">
            @if($conferenceImage)
                <img src="{{ asset($conferenceImage) }}" alt="Conference" style="max-width:120px;margin-top:8px;border-radius:6px;">
                <label class="flex items-center gap-2 text-sm mt-2" style="font-weight:400;"><input type="checkbox" name="conference_remove_image" value="1"> Remove image</label>
            @endif
        </div>
        <div id="conference-items-wrapper">
            @foreach($conferenceItems as $i => $item)
                <div class="journal-showcase-card conference-item-row">
                    <input type="text" name="conference[items][{{ $i }}][name]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Conference name" value="{{ $item['name'] ?? '' }}">
                    <input type="text" name="conference[items][{{ $i }}][venue]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Venue" value="{{ $item['venue'] ?? '' }}">
                    <input type="date" name="conference[items][{{ $i }}][date]" class="w-full border p-2 mb-2" value="{{ $item['date'] ?? '' }}">
                    <input type="url" name="conference[items][{{ $i }}][link]" class="w-full border p-2" maxlength="500" data-maxlength="500" placeholder="Event link (optional)" value="{{ $item['link'] ?? '' }}">
                    @if($i > 0)
                        <button type="button" class="journal-mini-btn is-light mt-2" onclick="this.closest('.conference-item-row').remove()">Remove</button>
                    @endif
                </div>
            @endforeach
        </div>
        <button type="button" class="journal-mini-btn" id="add-conference-btn">Add Conference</button>

        <h2 class="journal-profile-heading">Awards</h2>
        <div id="awards-wrapper">
            @foreach($awardsRows as $i => $item)
                <div class="journal-showcase-card award-row">
                    <label class="block text-sm mb-1">Picture</label>
                    <input type="file" name="awards[{{ $i }}][image]" accept="image/jpeg,image/png,image/jpg,image/webp" class="w-full border p-2 mb-2">
                    <input type="hidden" name="awards[{{ $i }}][existing_image]" value="{{ $item['image'] ?? ($item['existing_image'] ?? '') }}">
                    @if(!empty($item['image'] ?? $item['existing_image'] ?? ''))
                        <img src="{{ asset($item['image'] ?? $item['existing_image']) }}" alt="" style="max-width:120px;margin-bottom:8px;border-radius:6px;">
                        <label class="flex items-center gap-2 text-sm mb-2" style="font-weight:400;"><input type="checkbox" name="awards[{{ $i }}][remove_image]" value="1"> Remove image</label>
                    @endif
                    <input type="text" name="awards[{{ $i }}][name]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Event name" value="{{ $item['name'] ?? '' }}">
                    <input type="text" name="awards[{{ $i }}][venue]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Venue" value="{{ $item['venue'] ?? '' }}">
                    <input type="date" name="awards[{{ $i }}][date]" class="w-full border p-2 mb-2" value="{{ $item['date'] ?? '' }}">
                    <input type="url" name="awards[{{ $i }}][link]" class="w-full border p-2" maxlength="500" data-maxlength="500" placeholder="https://…" value="{{ $item['link'] ?? '' }}">
                    @if($i > 0)
                        <button type="button" class="journal-mini-btn is-light mt-2" onclick="this.closest('.award-row').remove()">Remove</button>
                    @endif
                </div>
            @endforeach
        </div>
        <button type="button" class="journal-mini-btn" id="add-award-btn">Add Award</button>

        <h2 class="journal-profile-heading">Book Authoring</h2>
        <div id="books-wrapper">
            @foreach($booksRows as $i => $item)
                <div class="journal-showcase-card book-row">
                    <label class="block text-sm mb-1">Picture</label>
                    <input type="file" name="books[{{ $i }}][image]" accept="image/jpeg,image/png,image/jpg,image/webp" class="w-full border p-2 mb-2">
                    <input type="hidden" name="books[{{ $i }}][existing_image]" value="{{ $item['image'] ?? ($item['existing_image'] ?? '') }}">
                    @if(!empty($item['image'] ?? $item['existing_image'] ?? ''))
                        <img src="{{ asset($item['image'] ?? $item['existing_image']) }}" alt="" style="max-width:120px;margin-bottom:8px;border-radius:6px;">
                        <label class="flex items-center gap-2 text-sm mb-2" style="font-weight:400;"><input type="checkbox" name="books[{{ $i }}][remove_image]" value="1"> Remove image</label>
                    @endif
                    <input type="text" name="books[{{ $i }}][name]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Book name" value="{{ $item['name'] ?? '' }}">
                    <textarea name="books[{{ $i }}][description]" class="w-full border p-2 mb-2" rows="3" maxlength="500" data-maxlength="500" placeholder="Up to 500 characters">{{ $item['description'] ?? '' }}</textarea>
                    <input type="url" name="books[{{ $i }}][link]" class="w-full border p-2" maxlength="500" data-maxlength="500" placeholder="https://…" value="{{ $item['link'] ?? '' }}">
                    @if($i > 0)
                        <button type="button" class="journal-mini-btn is-light mt-2" onclick="this.closest('.book-row').remove()">Remove</button>
                    @endif
                </div>
            @endforeach
        </div>
        <button type="button" class="journal-mini-btn" id="add-book-btn">Add Book</button>

        <h2 class="journal-profile-heading">Articles Writing</h2>
        <div>
            <label class="block text-sm mb-1">Description</label>
            <textarea name="articles[description]" class="w-full border p-2" rows="3" maxlength="5000" data-maxlength="5000" placeholder="Brief description of your articles writing…">{{ $articlesDescription }}</textarea>
        </div>
        <div id="article-topics-wrapper">
            @foreach($articleTopics as $i => $item)
                <div class="journal-showcase-card article-topic-row">
                    <input type="text" name="articles[topics][{{ $i }}][title]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Article topic" value="{{ $item['title'] ?? '' }}">
                    <input type="url" name="articles[topics][{{ $i }}][link]" class="w-full border p-2" maxlength="500" data-maxlength="500" placeholder="External link (optional)" value="{{ $item['link'] ?? '' }}">
                    @if($i > 0)
                        <button type="button" class="journal-mini-btn is-light mt-2" onclick="this.closest('.article-topic-row').remove()">Remove</button>
                    @endif
                </div>
            @endforeach
        </div>
        <button type="button" class="journal-mini-btn" id="add-article-btn">Add Topic</button>

        <h2 class="journal-profile-heading">Podcasts</h2>
        <div id="podcasts-wrapper">
            @foreach($podcastRows as $i => $item)
                <div class="journal-showcase-card podcast-row">
                    <label class="block text-sm mb-1">Picture</label>
                    <input type="file" name="podcasts[{{ $i }}][image]" accept="image/jpeg,image/png,image/jpg,image/webp" class="w-full border p-2 mb-2">
                    <input type="hidden" name="podcasts[{{ $i }}][existing_image]" value="{{ $item['image'] ?? ($item['existing_image'] ?? '') }}">
                    @if(!empty($item['image'] ?? $item['existing_image'] ?? ''))
                        <img src="{{ asset($item['image'] ?? $item['existing_image']) }}" alt="" style="max-width:120px;margin-bottom:8px;border-radius:6px;">
                        <label class="flex items-center gap-2 text-sm mb-2" style="font-weight:400;"><input type="checkbox" name="podcasts[{{ $i }}][remove_image]" value="1"> Remove image</label>
                    @endif
                    <input type="text" name="podcasts[{{ $i }}][name]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Podcast name" value="{{ $item['name'] ?? '' }}">
                    <input type="date" name="podcasts[{{ $i }}][date]" class="w-full border p-2 mb-2" value="{{ $item['date'] ?? '' }}">
                    <input type="url" name="podcasts[{{ $i }}][link]" class="w-full border p-2" maxlength="500" data-maxlength="500" placeholder="https://…" value="{{ $item['link'] ?? '' }}">
                    @if($i > 0)
                        <button type="button" class="journal-mini-btn is-light mt-2" onclick="this.closest('.podcast-row').remove()">Remove</button>
                    @endif
                </div>
            @endforeach
        </div>
        <button type="button" class="journal-mini-btn" id="add-podcast-btn">Add Podcast</button>

        <h2 class="journal-profile-heading">DBS / Background Check Information</h2>
        <div>
            <label class="block text-sm mb-1">Do you currently hold a DBS Certificate?</label>
            <select name="dbs[holds_certificate]" id="dbs_holds_certificate" class="w-full border p-2">
                <option value="">Select…</option>
                <option value="yes" {{ $holds === 'yes' ? 'selected' : '' }}>Yes</option>
                <option value="no" {{ $holds === 'no' ? 'selected' : '' }}>No</option>
            </select>
        </div>
        <div id="dbs-certificate-fields" style="{{ $holds === 'yes' ? '' : 'display:none;' }}">
            <div>
                <label class="block text-sm mb-1">DBS Check Level</label>
                <select name="dbs[check_level]" class="w-full border p-2">
                    <option value="">Select…</option>
                    @foreach(\App\Models\User::dbsCheckLevelOptions() as $value => $label)
                        <option value="{{ $value }}" {{ ($dbs['check_level'] ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm mb-1">DBS Certificate Issue Date</label>
                <input type="date" name="dbs[issue_date]" class="w-full border p-2" value="{{ old('dbs.issue_date', $dbs['issue_date'] ?? '') }}" max="{{ date('Y-m-d') }}">
            </div>
            <div>
                <label class="block text-sm mb-1">DBS Certificate Number</label>
                <input type="text" name="dbs[certificate_number]" class="w-full border p-2" maxlength="100" data-maxlength="100" value="{{ old('dbs.certificate_number', $dbs['certificate_number'] ?? '') }}">
            </div>
            <div>
                <label class="block text-sm mb-1">Registered with the DBS Update Service?</label>
                <select name="dbs[update_service_registered]" class="w-full border p-2">
                    <option value="">Select…</option>
                    <option value="yes" {{ ($dbs['update_service_registered'] ?? '') === 'yes' ? 'selected' : '' }}>Yes</option>
                    <option value="no" {{ ($dbs['update_service_registered'] ?? '') === 'no' ? 'selected' : '' }}>No</option>
                </select>
            </div>
            <div>
                <label class="block text-sm mb-1">DBS Update Service Status</label>
                <select name="dbs[update_service_status]" class="w-full border p-2">
                    <option value="">Select…</option>
                    @foreach(\App\Models\User::dbsUpdateServiceStatusOptions() as $value => $label)
                        <option value="{{ $value }}" {{ ($dbs['update_service_status'] ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm mb-1">Name on DBS Certificate</label>
                <input type="text" name="dbs[name_on_certificate]" class="w-full border p-2" maxlength="255" data-maxlength="255" value="{{ old('dbs.name_on_certificate', $dbs['name_on_certificate'] ?? '') }}">
            </div>
            <div>
                <label class="block text-sm mb-1">DBS Certificate Upload</label>
                <input type="file" name="dbs_certificate_file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="w-full border p-2">
                @if(!empty($dbs['certificate_file']))
                    <div class="text-sm mt-1">
                        <a href="{{ asset($dbs['certificate_file']) }}" target="_blank" rel="noopener">View current certificate</a>
                        <label class="ml-3" style="font-weight:400;"><input type="checkbox" name="dbs_remove_certificate" value="1"> Remove uploaded file</label>
                    </div>
                @endif
            </div>
        </div>
        <div id="dbs-willing-fields" style="{{ $holds === 'no' ? '' : 'display:none;' }}">
            <label class="block text-sm mb-1">If you do not currently hold a DBS Certificate, are you willing to undergo a DBS check if required?</label>
            <select name="dbs[willing_to_undergo]" class="w-full border p-2">
                <option value="">Select…</option>
                <option value="yes" {{ ($dbs['willing_to_undergo'] ?? '') === 'yes' ? 'selected' : '' }}>Yes</option>
                <option value="no" {{ ($dbs['willing_to_undergo'] ?? '') === 'no' ? 'selected' : '' }}>No</option>
            </select>
        </div>
        <label class="flex items-center gap-2 text-sm" style="font-weight:400;">
            <input type="checkbox" name="dbs[declaration]" value="1" {{ !empty($dbs['declaration']) || old('dbs.declaration') ? 'checked' : '' }}>
            I confirm that the DBS information provided above is accurate and current.
        </label>

        <button type="submit" class="bg-[#000435] text-white px-5 py-2">Save profile</button>
    </form>
</div>
<script src="https://cdn.ckeditor.com/ckeditor5/23.0.0/classic/ckeditor.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('#journal-profile-form .text-editor').forEach(function (editorElement) {
        ClassicEditor.create(editorElement).then(function (editor) {
            if (window.journalBindEditorCharLimit) {
                window.journalBindEditorCharLimit(editor, editorElement);
            }
        }).catch(function (error) {
            console.error(error);
        });
    });

    function addRepeat(wrapperId, name, placeholder) {
        var wrap = document.getElementById(wrapperId);
        var row = document.createElement('div');
        row.className = 'journal-repeat-row';
        row.innerHTML = '<input type="text" name="' + name + '" class="w-full border p-2" maxlength="255" data-maxlength="255" placeholder="' + placeholder + '">' +
            '<button type="button" class="journal-mini-btn is-light remove-repeat">Remove</button>';
        wrap.appendChild(row);
        if (window.journalAttachCharLimits) window.journalAttachCharLimits(row);
    }

    document.getElementById('add-education-btn').addEventListener('click', function () {
        addRepeat('education-wrapper', 'education[]', 'e.g. MBA, MSc…');
    });
    document.getElementById('add-pro-qual-btn').addEventListener('click', function () {
        addRepeat('pro-qual-wrapper', 'professional_qualifications[]', 'e.g. CFA, ACCA, PMP…');
    });
    document.getElementById('add-expertise-btn').addEventListener('click', function () {
        addRepeat('expertise-wrapper', 'expertise[]', 'Enter specialisation');
    });
    document.getElementById('journal-profile-form').addEventListener('click', function (event) {
        if (event.target && event.target.classList.contains('remove-repeat')) {
            event.target.closest('.journal-repeat-row').remove();
        }
    });

    function nextIndex(wrapper, rowClass) {
        return wrapper.querySelectorAll('.' + rowClass).length;
    }
    document.getElementById('add-conference-btn').addEventListener('click', function () {
        var wrap = document.getElementById('conference-items-wrapper');
        var i = nextIndex(wrap, 'conference-item-row');
        var div = document.createElement('div');
        div.className = 'journal-showcase-card conference-item-row';
        div.innerHTML = '<input type="text" name="conference[items][' + i + '][name]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Conference name">' +
            '<input type="text" name="conference[items][' + i + '][venue]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Venue">' +
            '<input type="date" name="conference[items][' + i + '][date]" class="w-full border p-2 mb-2">' +
            '<input type="url" name="conference[items][' + i + '][link]" class="w-full border p-2" maxlength="500" data-maxlength="500" placeholder="Event link (optional)">' +
            '<button type="button" class="journal-mini-btn is-light mt-2" onclick="this.closest(\'.conference-item-row\').remove()">Remove</button>';
        wrap.appendChild(div);
        if (window.journalAttachCharLimits) window.journalAttachCharLimits(div);
    });
    document.getElementById('add-award-btn').addEventListener('click', function () {
        var wrap = document.getElementById('awards-wrapper');
        var i = nextIndex(wrap, 'award-row');
        var div = document.createElement('div');
        div.className = 'journal-showcase-card award-row';
        div.innerHTML = '<label class="block text-sm mb-1">Picture</label><input type="file" name="awards[' + i + '][image]" accept="image/jpeg,image/png,image/jpg,image/webp" class="w-full border p-2 mb-2">' +
            '<input type="hidden" name="awards[' + i + '][existing_image]" value="">' +
            '<input type="text" name="awards[' + i + '][name]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Event name">' +
            '<input type="text" name="awards[' + i + '][venue]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Venue">' +
            '<input type="date" name="awards[' + i + '][date]" class="w-full border p-2 mb-2">' +
            '<input type="url" name="awards[' + i + '][link]" class="w-full border p-2" maxlength="500" data-maxlength="500" placeholder="https://…">' +
            '<button type="button" class="journal-mini-btn is-light mt-2" onclick="this.closest(\'.award-row\').remove()">Remove</button>';
        wrap.appendChild(div);
        if (window.journalAttachCharLimits) window.journalAttachCharLimits(div);
    });
    document.getElementById('add-book-btn').addEventListener('click', function () {
        var wrap = document.getElementById('books-wrapper');
        var i = nextIndex(wrap, 'book-row');
        var div = document.createElement('div');
        div.className = 'journal-showcase-card book-row';
        div.innerHTML = '<label class="block text-sm mb-1">Picture</label><input type="file" name="books[' + i + '][image]" accept="image/jpeg,image/png,image/jpg,image/webp" class="w-full border p-2 mb-2">' +
            '<input type="hidden" name="books[' + i + '][existing_image]" value="">' +
            '<input type="text" name="books[' + i + '][name]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Book name">' +
            '<textarea name="books[' + i + '][description]" class="w-full border p-2 mb-2" rows="3" maxlength="500" data-maxlength="500" placeholder="Up to 500 characters"></textarea>' +
            '<input type="url" name="books[' + i + '][link]" class="w-full border p-2" maxlength="500" data-maxlength="500" placeholder="https://…">' +
            '<button type="button" class="journal-mini-btn is-light mt-2" onclick="this.closest(\'.book-row\').remove()">Remove</button>';
        wrap.appendChild(div);
        if (window.journalAttachCharLimits) window.journalAttachCharLimits(div);
    });
    document.getElementById('add-article-btn').addEventListener('click', function () {
        var wrap = document.getElementById('article-topics-wrapper');
        var i = nextIndex(wrap, 'article-topic-row');
        var div = document.createElement('div');
        div.className = 'journal-showcase-card article-topic-row';
        div.innerHTML = '<input type="text" name="articles[topics][' + i + '][title]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Article topic">' +
            '<input type="url" name="articles[topics][' + i + '][link]" class="w-full border p-2" maxlength="500" data-maxlength="500" placeholder="External link (optional)">' +
            '<button type="button" class="journal-mini-btn is-light mt-2" onclick="this.closest(\'.article-topic-row\').remove()">Remove</button>';
        wrap.appendChild(div);
        if (window.journalAttachCharLimits) window.journalAttachCharLimits(div);
    });
    document.getElementById('add-podcast-btn').addEventListener('click', function () {
        var wrap = document.getElementById('podcasts-wrapper');
        var i = nextIndex(wrap, 'podcast-row');
        var div = document.createElement('div');
        div.className = 'journal-showcase-card podcast-row';
        div.innerHTML = '<label class="block text-sm mb-1">Picture</label><input type="file" name="podcasts[' + i + '][image]" accept="image/jpeg,image/png,image/jpg,image/webp" class="w-full border p-2 mb-2">' +
            '<input type="hidden" name="podcasts[' + i + '][existing_image]" value="">' +
            '<input type="text" name="podcasts[' + i + '][name]" class="w-full border p-2 mb-2" maxlength="255" data-maxlength="255" placeholder="Podcast name">' +
            '<input type="date" name="podcasts[' + i + '][date]" class="w-full border p-2 mb-2">' +
            '<input type="url" name="podcasts[' + i + '][link]" class="w-full border p-2" maxlength="500" data-maxlength="500" placeholder="https://…">' +
            '<button type="button" class="journal-mini-btn is-light mt-2" onclick="this.closest(\'.podcast-row\').remove()">Remove</button>';
        wrap.appendChild(div);
        if (window.journalAttachCharLimits) window.journalAttachCharLimits(div);
    });

    var holdsSelect = document.getElementById('dbs_holds_certificate');
    var certFields = document.getElementById('dbs-certificate-fields');
    var willingFields = document.getElementById('dbs-willing-fields');
    if (holdsSelect && certFields && willingFields) {
        holdsSelect.addEventListener('change', function () {
            certFields.style.display = holdsSelect.value === 'yes' ? '' : 'none';
            willingFields.style.display = holdsSelect.value === 'no' ? '' : 'none';
        });
    }

    var statusEl = document.getElementById('map-location-status');
    var latEl = document.getElementById('latitude');
    var lngEl = document.getElementById('longitude');
    var locBtn = document.getElementById('use-my-location-btn');
    var clearBtn = document.getElementById('clear-map-location-btn');
    if (locBtn && latEl && lngEl) {
        locBtn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                if (statusEl) statusEl.textContent = 'Geolocation is not supported in this browser.';
                return;
            }
            locBtn.disabled = true;
            if (statusEl) statusEl.textContent = 'Detecting location…';
            navigator.geolocation.getCurrentPosition(function (pos) {
                latEl.value = pos.coords.latitude.toFixed(7);
                lngEl.value = pos.coords.longitude.toFixed(7);
                if (statusEl) statusEl.textContent = 'Location captured. Save the profile to keep it.';
                locBtn.disabled = false;
            }, function (err) {
                if (statusEl) statusEl.textContent = 'Could not get location: ' + (err.message || 'permission denied');
                locBtn.disabled = false;
            }, { enableHighAccuracy: true, timeout: 15000 });
        });
    }
    if (clearBtn && latEl && lngEl) {
        clearBtn.addEventListener('click', function () {
            latEl.value = '';
            lngEl.value = '';
            if (statusEl) statusEl.textContent = 'Map location cleared. Save the profile to apply.';
        });
    }
});
</script>
@endsection
