@extends('layouts.app')
@section('title', 'Journal profile')
@section('content')
@include('journal.portal._nav')
<div class="container mx-auto px-4 pb-16 max-w-3xl" style="padding-top:28px;">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-3xl font-bold text-[#000435] mb-1">My profile</h1>
            <p class="text-gray-600 mb-0">Update your photo, name, email, and phone. These details are shared across School, Events, and Journal.</p>
        </div>
        <a href="{{ route('journal.dashboard') }}" class="border border-[#000435] text-[#000435] px-4 py-2 no-underline text-sm">Journal Dashboard</a>
    </div>
    <div class="flex flex-wrap items-center justify-end gap-2 mb-6 pt-3" style="border-top:1px solid #e5e7eb;">
        @include('layouts.partials.portal-dashboard-links', ['portalShow' => ['school', 'events'], 'portalNewTab' => true, 'portalSwitchLabel' => true, 'portalSwitchHeading' => 'SWITCH TO:', 'portalSwitchLabelStyle' => 'font-size:12px;font-weight:700;letter-spacing:.06em;color:#b8860b;align-self:center;', 'portalItemLabels' => ['school' => 'School', 'events' => 'Events'], 'portalLinkInline' => 'border:1px solid #000435;color:#000435;padding:8px 16px;text-decoration:none;font-size:14px;'])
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
    <form method="POST" action="{{ route('journal.profile.update') }}" enctype="multipart/form-data" class="journal-form-card space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-sm mb-1">Full name *</label>
            <input name="name" class="w-full border p-2" required value="{{ old('name', $user->name) }}">
        </div>
        <div>
            <label class="block text-sm mb-1">Email *</label>
            <input type="email" name="email" class="w-full border p-2" required value="{{ old('email', $user->email) }}">
        </div>
        <div>
            <label class="block text-sm mb-1">Phone number *</label>
            <input name="mobile_number" class="w-full border p-2" required value="{{ old('mobile_number', $user->mobile_number) }}">
        </div>
        <div>
            <label class="block text-sm mb-1">Profile picture</label>
            <input type="hidden" name="current_image" value="{{ old('current_image', $user->image) }}">
            <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" class="w-full border p-2">
            @if(trim((string) $user->image) !== '')
                <img src="{{ user_avatar_url($user) }}" alt="{{ $user->name }}" style="display:block;width:96px;height:96px;object-fit:cover;margin-top:8px;border-radius:8px;">
            @endif
        </div>
        <button type="submit" class="bg-[#000435] text-white px-5 py-2">Save contact details</button>
    </form>
</div>
@endsection
