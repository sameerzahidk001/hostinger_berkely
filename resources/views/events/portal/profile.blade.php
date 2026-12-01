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
<div class="container mx-auto px-4 pt-[100px] pb-16 max-w-3xl">
    @include('events.portal._nav')

    <h1 class="text-3xl font-bold text-[#000435] mb-2">My Events profile</h1>
    <p class="text-gray-600 mb-6">
        One profile for Berkeley Events — used when you attend, speak, sponsor, exhibit, or are nominated.
        Fill what applies; leave the rest blank.
    </p>

    @if(session('success'))<div class="mb-4 p-3 bg-green-50 border border-green-200">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">
            <ul class="mb-0 pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('events.profile.update') }}" enctype="multipart/form-data" class="space-y-8 border border-gray-200 bg-white p-5">
        @csrf @method('PUT')

        <section>
            <h2 class="text-lg font-semibold text-[#000435] mb-3 border-b pb-2">Contact</h2>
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
                    <label class="block text-sm mb-1">Profile photo</label>
                    <input type="file" name="image" accept="image/*" class="w-full border p-2">
                    @if($user->image)
                        <p class="text-xs text-gray-500 mt-1">Current photo on file.</p>
                    @endif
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
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#000435] mb-3 border-b pb-2">Professional identity</h2>
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm mb-1">Job title / role</label>
                    <input name="job_title" class="w-full border p-2" value="{{ old('job_title', $eventProfile['job_title'] ?? '') }}" placeholder="e.g. CFO, Partner, Director">
                </div>
                <div>
                    <label class="block text-sm mb-1">Organisation / company</label>
                    <input name="organisation" class="w-full border p-2" value="{{ old('organisation', $eventProfile['organisation'] ?? '') }}">
                </div>
                <div>
                    <label class="block text-sm mb-1">Website</label>
                    <input name="website_url" class="w-full border p-2" value="{{ old('website_url', $eventProfile['website_url'] ?? '') }}" placeholder="https://">
                </div>
                <div>
                    <label class="block text-sm mb-1">LinkedIn</label>
                    <input type="url" name="linkedin" class="w-full border p-2" value="{{ old('linkedin', $user->linkedin) }}" placeholder="https://linkedin.com/in/…">
                </div>
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#000435] mb-3 border-b pb-2">Public bio</h2>
            <div class="mb-4">
                <label class="block text-sm mb-1">Short bio <span class="text-gray-400">(listing cards)</span></label>
                <textarea name="short_description" rows="3" class="w-full border p-2" maxlength="500" placeholder="2–3 lines for event pages and directories…">{{ old('short_description', $user->short_description) }}</textarea>
            </div>
            <div>
                <label class="block text-sm mb-1">Full profile <span class="text-gray-400">(public speaker / participant page)</span></label>
                <textarea name="long_description" rows="6" class="w-full border p-2" placeholder="Longer introduction for your public Events profile…">{{ old('long_description', $user->long_description) }}</textarea>
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#000435] mb-3 border-b pb-2">Industry &amp; conference focus</h2>
            <div class="mb-4">
                <label class="block text-sm mb-1">Industry / career highlights</label>
                <textarea name="executive_experience" rows="4" class="w-full border p-2" placeholder="Roles, sectors, and achievements relevant to conferences and networking…">{{ old('executive_experience', $user->executive_experience) }}</textarea>
            </div>
            <div class="mb-4">
                <label class="block text-sm mb-1">Credentials &amp; certifications</label>
                <p class="text-xs text-gray-500 mb-2">Professional designations only (e.g. CFA, ACCA, PMP) — not school degrees.</p>
                @foreach($quals as $q)
                    <input name="professional_qualifications[]" class="w-full border p-2 mb-2" value="{{ $q }}" placeholder="e.g. CFA, ACCA">
                @endforeach
                <input name="professional_qualifications[]" class="w-full border p-2" placeholder="Add another">
            </div>
            <div>
                <label class="block text-sm mb-1">Topics &amp; focus areas</label>
                <p class="text-xs text-gray-500 mb-2">What you speak on, sponsor, or care about at events.</p>
                @foreach($topics as $ex)
                    <input name="expertise[]" class="w-full border p-2 mb-2" value="{{ $ex }}" placeholder="e.g. Treasury, HR transformation, CMA">
                @endforeach
                <input name="expertise[]" class="w-full border p-2" placeholder="Add another">
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold text-[#000435] mb-3 border-b pb-2">Password</h2>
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
        </section>

        <div class="pt-2">
            <button class="bg-[#000435] text-white px-5 py-2">Save profile</button>
            <a href="{{ route('events.speakers.show', $user->id) }}" target="_blank" class="ml-3 text-[#1c5fb8] underline text-sm">View public profile</a>
        </div>
    </form>
</div>
@endsection
