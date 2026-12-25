@extends('layouts.app')
@section('title', 'Events profile')
@section('content')
@php
    \App\Models\User::ensureInstructorExtraColumns();
    $quals = old('professional_qualifications', method_exists($user, 'professionalQualificationsList') ? $user->professionalQualificationsList() : []);
    $topics = old('expertise', method_exists($user, 'expertiseList') ? $user->expertiseList() : []);
    if ($quals === []) { $quals = ['']; }
    if ($topics === []) { $topics = ['']; }
@endphp
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
@include('events.portal._nav')
<div class="w-full px-4 pb-16" style="padding-top:24px;">
    <style>
        .events-profile-shell { width: 100%; box-sizing: border-box; }
        @media (min-width: 1200px) {
            .events-profile-shell { padding-left: 56px; padding-right: 56px; }
        }
        .events-profile-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }
        @media (min-width: 768px) {
            .events-profile-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (min-width: 1100px) {
            .events-profile-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        .events-profile-grid .span-all { grid-column: 1 / -1; }
    </style>
    <div class="events-profile-shell">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">My Events profile</h1>
    @php
        $publicStatus = $user->eventPublicProfileStatus();
        $publicProfileUrl = route('events.members.show', $user->id);
    @endphp
    @if($publicStatus === 'approved')
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-sm text-green-900">
            Public profile status: <strong>Approved</strong>
            · <a href="{{ $publicProfileUrl }}" class="underline" target="_blank" rel="noopener">My Public Profile</a>
        </div>
    @elseif($publicStatus === 'hidden')
        <div class="mb-6 p-3 bg-gray-50 border border-gray-200 text-sm text-gray-800">
            Public profile status: <strong>Hidden</strong>
            · <a href="{{ $publicProfileUrl }}" class="underline" target="_blank" rel="noopener">My Public Profile</a>
        </div>
    @else
        <div class="mb-6 p-3 bg-amber-50 border border-amber-200 text-sm text-amber-900">
            Public profile status: <strong>Pending approval</strong>
            · <a href="{{ $publicProfileUrl }}" class="underline" target="_blank" rel="noopener">My Public Profile</a>
        </div>
    @endif

    @if(session('success'))<div class="mb-4 p-3 bg-green-50 border border-green-200">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">
            <ul class="mb-0 pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('events.profile.contact') }}" enctype="multipart/form-data" class="space-y-6 border border-gray-200 bg-white p-5 mb-6">
        @csrf @method('PUT')
        <section>
            <h2 class="text-lg font-semibold text-[#000435] mb-3 border-b pb-2">Contact</h2>
            <p class="text-sm text-gray-600 mb-4">Update your photo, name, email, and phone here. These details are shared across School, Events, and Journal.</p>
            <div class="events-profile-grid">
                <div>
                    <label class="block text-sm mb-1">Full name *</label>
                    <input name="name" class="w-full border p-2" required value="{{ old('name', $user->name) }}">
                    @error('name') <p class="text-xs text-red-700 mt-1 mb-0">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm mb-1">Email *</label>
                    <input type="email" name="email" class="w-full border p-2" required value="{{ old('email', $user->email) }}">
                    @error('email') <p class="text-xs text-red-700 mt-1 mb-0">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm mb-1">Mobile *</label>
                    <input name="mobile_number" class="w-full border p-2" required value="{{ old('mobile_number', $user->mobile_number) }}">
                    @error('mobile_number') <p class="text-xs text-red-700 mt-1 mb-0">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm mb-1">Profile photo</label>
                    <input type="hidden" name="current_image" value="{{ old('current_image', $user->image) }}">
                    <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" class="w-full border p-2">
                    @error('image') <p class="text-xs text-red-700 mt-1 mb-0">{{ $message }}</p> @enderror
                    @php
                        $profilePhotoUrl = class_exists(\App\Models\EventSpeaker::class) ? \App\Models\EventSpeaker::resolvePhotoUrl($user->image ?? null) : null;
                    @endphp
                    @if($profilePhotoUrl)
                        <img src="{{ $profilePhotoUrl }}" alt="{{ $user->name }}" style="display:block;width:96px;height:96px;object-fit:cover;margin-top:8px;border-radius:8px;">
                        <p class="text-xs text-gray-500 mt-1 mb-0">Current photo is saved. Choose a file only to replace it.</p>
                    @elseif(trim((string) $user->image) !== '')
                        <p class="text-xs text-gray-500 mt-1 mb-0">A photo is saved. Choose a file only to replace it.</p>
                    @endif
                </div>
            </div>
            <div class="pt-4">
                <button type="submit" class="bg-[#000435] text-white px-5 py-2">Save contact details</button>
            </div>
        </section>
    </form>

    <form method="POST" action="{{ route('events.profile.update') }}" enctype="multipart/form-data" class="space-y-8 border border-gray-200 bg-white p-5" id="events-profile-form">
        @csrf @method('PUT')

        <section>
            <h2 class="text-lg font-semibold text-[#000435] mb-3 border-b pb-2">Location</h2>
            <div class="events-profile-grid">
                <div>
                    <label class="block text-sm mb-1">City *</label>
                    <input name="city" class="w-full border p-2" required value="{{ old('city', $user->city) }}">
                </div>
                <div>
                    <label class="block text-sm mb-1">Country *</label>
                    <select name="country" class="w-full border p-2" required>
                        <option value="">—</option>
                        @php $selectedCountry = old('country', $user->country); @endphp
                        @if($selectedCountry && ! $countries->contains(fn ($c) => (string) $c->iso_code === (string) $selectedCountry || (string) $c->name === (string) $selectedCountry))
                            <option value="{{ $selectedCountry }}" selected>{{ $selectedCountry }}</option>
                        @endif
                        @foreach($countries as $c)
                            <option value="{{ $c->iso_code }}" @selected($selectedCountry === $c->iso_code || $selectedCountry === $c->name)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#000435] mb-3 border-b pb-2">Professional identity</h2>
            <div class="events-profile-grid">
                <div>
                    <label class="block text-sm mb-1">Job title / role *</label>
                    <input name="job_title" class="w-full border p-2" required value="{{ old('job_title', $eventProfile['job_title'] ?? '') }}" placeholder="e.g. CFO, Partner, Director">
                </div>
                <div>
                    <label class="block text-sm mb-1">Current Company Name *</label>
                    <input name="organisation" class="w-full border p-2" required value="{{ old('organisation', $eventProfile['organisation'] ?? '') }}">
                </div>
                <div>
                    <label class="block text-sm mb-1">Website</label>
                    <input name="website_url" class="w-full border p-2" value="{{ old('website_url', $eventProfile['website_url'] ?? '') }}" placeholder="https://">
                </div>
                <div>
                    <label class="block text-sm mb-1">LinkedIn</label>
                    <input type="url" name="linkedin" class="w-full border p-2" value="{{ old('linkedin', $user->linkedin) }}" placeholder="https://linkedin.com/in/…">
                </div>
                <div class="span-all">
                    <label class="block text-sm mb-1">Instagram URL</label>
                    <input type="url" name="instagram_url" class="w-full border p-2" value="{{ old('instagram_url', $eventProfile['instagram_url'] ?? '') }}" placeholder="https://instagram.com/…">
                </div>
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#000435] mb-3 border-b pb-2">Public bio</h2>
            <div class="mb-6">
                <label class="block text-sm mb-1">Short bio * <span class="text-gray-400">(listing cards)</span></label>
                <p class="text-xs text-gray-500 mb-2">Max <strong>2000</strong> characters. <span id="short_bio_count">0</span> / 2000</p>
                <textarea name="short_description" id="short_description" class="events-rich-editor" rows="4">{!! old('short_description', $user->short_description) !!}</textarea>
            </div>
            <div class="mb-6">
                <label class="block text-sm mb-1">Full profile * <span class="text-gray-400">(public speaker / participant page)</span></label>
                <p class="text-xs text-gray-500 mb-2">Max <strong>5000</strong> characters. <span id="full_bio_count">0</span> / 5000</p>
                <textarea name="long_description" id="long_description" class="events-rich-editor" rows="8">{!! old('long_description', $user->long_description) !!}</textarea>
            </div>
            <div>
                <label class="block text-sm mb-1">Industry / career highlights *</label>
                <p class="text-xs text-gray-500 mb-2">Max <strong>5000</strong> characters. <span id="industry_count">0</span> / 5000</p>
                <textarea name="executive_experience" id="executive_experience" class="events-rich-editor" rows="5">{!! old('executive_experience', $user->executive_experience) !!}</textarea>
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#000435] mb-3 border-b pb-2">Credentials &amp; topics</h2>
            <div class="mb-4">
                <label class="block text-sm mb-1">Credentials &amp; certifications *</label>
                @foreach($quals as $index => $q)
                    <input name="professional_qualifications[]" class="w-full border p-2 mb-2" value="{{ $q }}" placeholder="e.g. CFA, ACCA" @required($index === 0)>
                @endforeach
                <input name="professional_qualifications[]" class="w-full border p-2" placeholder="Add another">
            </div>
            <div>
                <label class="block text-sm mb-1">Topics &amp; focus areas *</label>
                @foreach($topics as $index => $ex)
                    <input name="expertise[]" class="w-full border p-2 mb-2" value="{{ $ex }}" placeholder="e.g. Treasury, HR transformation" @required($index === 0)>
                @endforeach
                <input name="expertise[]" class="w-full border p-2" placeholder="Add another">
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#000435] mb-3 border-b pb-2">Password</h2>
            <div class="events-profile-grid">
                <div>
                    <label class="block text-sm mb-1">New password</label>
                    <input type="password" name="password" class="w-full border p-2" autocomplete="new-password">
                </div>
                <div>
                    <label class="block text-sm mb-1">Confirm password</label>
                    <input type="password" name="password_confirmation" class="w-full border p-2" autocomplete="new-password">
                </div>
            </div>
        </section>

        <div class="pt-2">
            <button type="submit" class="bg-[#000435] text-white px-5 py-2">Save profile</button>
            <a href="{{ route('events.members.show', $user->id) }}" target="_blank" class="ml-3 text-[#1c5fb8] underline text-sm">
                {{ $publicStatus === 'approved' ? 'View public profile' : 'Preview my profile' }}
            </a>
        </div>
    </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script>
(function () {
    function plainLen($el) {
        var html = $el.summernote('code') || '';
        var tmp = document.createElement('div');
        tmp.innerHTML = html;
        return (tmp.textContent || tmp.innerText || '').replace(/\u00a0/g, ' ').trim().length;
    }

    function bindEditor(selector, max, counterId) {
        var $el = $(selector);
        if (!$el.length) return;
        $el.summernote({
            height: selector === '#short_description' ? 140 : 200,
            toolbar: [
                ['style', ['bold', 'italic', 'underline', 'clear']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link']],
                ['view', ['codeview']]
            ],
            callbacks: {
                onKeydown: function (e) {
                    if (plainLen($el) >= max && ![8, 46, 37, 38, 39, 40].includes(e.keyCode) && !e.ctrlKey && !e.metaKey) {
                        e.preventDefault();
                    }
                },
                onChange: function () {
                    var n = plainLen($el);
                    var c = document.getElementById(counterId);
                    if (c) c.textContent = String(n);
                    if (n > max) {
                        // Trim is hard in HTML; just warn via counter colour.
                        if (c) c.style.color = '#b91c1c';
                    } else if (c) {
                        c.style.color = '';
                    }
                }
            }
        });
        var c0 = document.getElementById(counterId);
        if (c0) c0.textContent = String(plainLen($el));
    }

    bindEditor('#short_description', 2000, 'short_bio_count');
    bindEditor('#long_description', 5000, 'full_bio_count');
    bindEditor('#executive_experience', 5000, 'industry_count');

    $('#events-profile-form').on('submit', function (e) {
        var checks = [
            ['#short_description', 2000, 'Short bio'],
            ['#long_description', 5000, 'Full profile'],
            ['#executive_experience', 5000, 'Industry / career highlights']
        ];
        for (var i = 0; i < checks.length; i++) {
            var sel = checks[i][0], max = checks[i][1], label = checks[i][2];
            if ($(sel).length && plainLen($(sel)) < 1) {
                e.preventDefault();
                alert(label + ' is required.');
                return false;
            }
            if ($(sel).length && plainLen($(sel)) > max) {
                e.preventDefault();
                alert(label + ' must be ' + max + ' characters or fewer.');
                return false;
            }
        }
    });
})();
</script>
@endsection
