@extends('layouts.app')
@section('title', 'My Profile')
@section('content')
@php
    $hasPhoto = trim((string) ($user->image ?? '')) !== '';
@endphp
<div class="container mx-auto px-4 pb-16 max-w-3xl" style="padding-top:24px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-1">My Profile</h1>
    <p class="text-gray-600 mb-6">Basic information is required. Name, email, phone, and photo are shared across School, Events, Journal, and Consulting.</p>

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

    <form method="POST" action="{{ route('consulting.profile.update') }}" enctype="multipart/form-data" style="background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 10px 28px rgba(0,4,53,0.08);padding:20px;">
        @csrf
        @method('PUT')

        <h2 style="margin:0 0 14px;color:#000435;font-size:20px;border-bottom:1px solid #e5e7eb;padding-bottom:6px;">Basic information</h2>

        <div style="margin:0 0 14px;">
            <label class="block text-sm mb-1">Full name *</label>
            <input type="text" name="name" class="w-full border p-2" required maxlength="255" value="{{ old('name', $user->name) }}">
        </div>
        <div style="margin:0 0 14px;">
            <label class="block text-sm mb-1">Email *</label>
            <input type="email" name="email" class="w-full border p-2" required maxlength="255" value="{{ old('email', $user->email) }}">
        </div>
        <div style="margin:0 0 14px;">
            <label class="block text-sm mb-1">Phone number *</label>
            <input type="text" name="mobile_number" class="w-full border p-2" required maxlength="20" value="{{ old('mobile_number', $user->mobile_number) }}">
        </div>
        <div style="margin:0 0 14px;">
            <label class="block text-sm mb-1">Profile picture {{ $hasPhoto ? '' : '*' }}</label>
            <input type="hidden" name="current_image" value="{{ old('current_image', $user->image) }}">
            <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" class="w-full border p-2" {{ $hasPhoto ? '' : 'required' }}>
            @if($hasPhoto)
                <img src="{{ function_exists('user_avatar_url') ? user_avatar_url($user) : asset('images/profiles/user.png') }}" alt="{{ $user->name }}" style="display:block;width:96px;height:96px;object-fit:cover;margin-top:8px;border-radius:8px;">
            @endif
        </div>
        <div style="margin:0 0 14px;">
            <label class="block text-sm mb-1">Gender *</label>
            <select name="gender" class="w-full border p-2" required>
                <option value="">Select gender</option>
                <option value="Male" {{ old('gender', $user->gender) === 'Male' ? 'selected' : '' }}>Male</option>
                <option value="Female" {{ old('gender', $user->gender) === 'Female' ? 'selected' : '' }}>Female</option>
                <option value="Other" {{ old('gender', $user->gender) === 'Other' ? 'selected' : '' }}>Other</option>
            </select>
        </div>
        <div style="margin:0 0 14px;">
            <label class="block text-sm mb-1">Date of birth *</label>
            <input type="date" name="date_of_birth" class="w-full border p-2" required value="{{ old('date_of_birth', $user->date_of_birth) }}" max="{{ date('Y-m-d') }}">
        </div>
        <div style="margin:0 0 18px;">
            <label class="block text-sm mb-1">Nationality *</label>
            <input type="text" name="nationality" class="w-full border p-2" required maxlength="255" value="{{ old('nationality', $user->nationality) }}">
        </div>

        <h2 style="margin:8px 0 14px;color:#000435;font-size:20px;border-bottom:1px solid #e5e7eb;padding-bottom:6px;">Address</h2>
        <div style="margin:0 0 14px;">
            <label class="block text-sm mb-1">Address</label>
            <input type="text" name="address" class="w-full border p-2" maxlength="255" value="{{ old('address', $user->address) }}">
        </div>
        <div style="margin:0 0 14px;">
            <label class="block text-sm mb-1">Post code</label>
            <input type="text" name="post_code" class="w-full border p-2" maxlength="20" value="{{ old('post_code', $user->post_code) }}">
        </div>
        <div style="margin:0 0 14px;">
            <label class="block text-sm mb-1">City</label>
            <input type="text" name="city" class="w-full border p-2" maxlength="100" value="{{ old('city', $user->city) }}">
        </div>
        <div style="margin:0 0 18px;">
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

        <button type="submit" class="bg-[#000435] text-white px-5 py-2">Save profile</button>
    </form>
</div>
@endsection
