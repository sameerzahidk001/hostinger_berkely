@extends('layouts.app')
@section('title', 'My Events')
@section('content')
@include('events.portal._nav')
<div class="container mx-auto px-4 pb-16" style="padding-top:24px;max-width:1280px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">My Events</h1>
    <p class="text-gray-600 mb-8">Registered events for any participation.</p>

    @if(session('status') || session('success'))
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('status') ?: session('success') }}</div>
    @endif

    @include('events.portal._registration-boxes', ['registrations' => $registrations, 'showWithdraw' => false])
</div>
@endsection
