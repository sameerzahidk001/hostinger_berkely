@extends('layouts.app')
@section('title', 'Events profile')
@section('content')
<div class="container mx-auto px-4 pt-[100px] pb-16 max-w-3xl">
    @include('events.portal._nav')

    <h1 class="text-3xl font-bold text-[#000435] mb-2">My profile</h1>
    <p class="text-gray-600 mb-6">Shared Events profile for attendees, speakers, sponsors, exhibitors, and award nominees. Teaching-only fields are not included.</p>

    @if(session('success'))<div class="mb-4 p-3 bg-green-50 border border-green-200">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">
            <ul class="mb-0 pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('events.profile.update') }}" enctype="multipart/form-data" class="space-y-4 border border-gray-200 bg-white p-5">
        @csrf @method('PUT')
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm mb-1">Full name *</label>
                <input name="name" class="w-full border p-2" required value="{{ old('name', $user->name) }}">
            </div>
            <div>
                <label class="block text-sm mb-1">Email *</label>
                <input type="email" name="email" class="w-full border p-2" required value="{{ old('email', $user->email) }}">
            </div>
            <div>
                <label class="block text-sm mb-1">Mobile *</label>
                <input name="mobile_number" class="w-full border p-2" required value="{{ old('mobile_number', $user->mobile_number) }}">
            </div>
            <div>
                <label class="block text-sm mb-1">Job title</label>
                <input name="job_title" class="w-full border p-2" value="{{ old('job_title', $eventProfile['job_title'] ?? '') }}">
            </div>
            <div>
                <label class="block text-sm mb-1">Organisation</label>
                <input name="organisation" class="w-full border p-2" value="{{ old('organisation', $eventProfile['organisation'] ?? '') }}">
            </div>
            <div>
                <label class="block text-sm mb-1">Website</label>
                <input name="website_url" class="w-full border p-2" value="{{ old('website_url', $eventProfile['website_url'] ?? '') }}">
            </div>
            <div>
                <label class="block text-sm mb-1">LinkedIn</label>
                <input type="url" name="linkedin" class="w-full border p-2" value="{{ old('linkedin', $user->linkedin) }}">
            </div>
            <div>
                <label class="block text-sm mb-1">City</label>
                <input name="city" class="w-full border p-2" value="{{ old('city', $user->city) }}">
            </div>
            <div>
                <label class="block text-sm mb-1">Country</label>
                <select name="country" class="w-full border p-2">
                    <option value="">—</option>
                    @foreach($countries as $c)
                        <option value="{{ $c->iso_code }}" @selected(old('country', $user->country) === $c->iso_code)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm mb-1">Profile photo</label>
                <input type="file" name="image" accept="image/*" class="w-full border p-2">
            </div>
        </div>

        <div>
            <label class="block text-sm mb-1">Short professional bio</label>
            <textarea name="short_description" rows="4" class="w-full border p-2">{{ old('short_description', $user->short_description) }}</textarea>
        </div>
        <div>
            <label class="block text-sm mb-1">About / long profile</label>
            <textarea name="long_description" rows="6" class="w-full border p-2">{{ old('long_description', $user->long_description) }}</textarea>
        </div>
        <div>
            <label class="block text-sm mb-1">Experience highlights</label>
            <textarea name="experience" rows="4" class="w-full border p-2">{{ old('experience', $user->experience) }}</textarea>
        </div>

        @php
            $education = old('education', method_exists($user, 'educationList') ? $user->educationList() : []);
            $quals = old('professional_qualifications', method_exists($user, 'professionalQualificationsList') ? $user->professionalQualificationsList() : []);
            $expertise = old('expertise', method_exists($user, 'expertiseList') ? $user->expertiseList() : []);
            if ($education === []) { $education = ['']; }
            if ($quals === []) { $quals = ['']; }
            if ($expertise === []) { $expertise = ['']; }
        @endphp

        <div>
            <label class="block text-sm mb-1">Academic qualifications</label>
            @foreach($education as $edu)
                <input name="education[]" class="w-full border p-2 mb-2" value="{{ $edu }}" placeholder="e.g. MBA">
            @endforeach
            <input name="education[]" class="w-full border p-2" placeholder="Add another">
        </div>
        <div>
            <label class="block text-sm mb-1">Professional qualifications</label>
            @foreach($quals as $q)
                <input name="professional_qualifications[]" class="w-full border p-2 mb-2" value="{{ $q }}">
            @endforeach
            <input name="professional_qualifications[]" class="w-full border p-2" placeholder="Add another">
        </div>
        <div>
            <label class="block text-sm mb-1">Specialisations</label>
            @foreach($expertise as $ex)
                <input name="expertise[]" class="w-full border p-2 mb-2" value="{{ $ex }}">
            @endforeach
            <input name="expertise[]" class="w-full border p-2" placeholder="Add another">
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm mb-1">New password</label>
                <input type="password" name="password" class="w-full border p-2" autocomplete="new-password">
            </div>
            <div>
                <label class="block text-sm mb-1">Confirm password</label>
                <input type="password" name="password_confirmation" class="w-full border p-2" autocomplete="new-password">
            </div>
        </div>

        <button class="bg-[#000435] text-white px-5 py-2">Save profile</button>
        <a href="{{ route('events.speakers.show', $user->id) }}" target="_blank" class="ml-3 text-[#1c5fb8] underline text-sm">View public profile</a>
    </form>
</div>
@endsection
