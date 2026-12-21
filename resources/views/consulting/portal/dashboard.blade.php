@extends('layouts.app')
@section('title', 'Consulting')
@section('content')
<div class="container mx-auto px-4 site-content-offset pb-16 max-w-4xl">
    @include('consulting.portal._nav')

    <h1 class="text-3xl font-bold text-[#000435] mb-2">Consulting</h1>
    <p class="text-gray-600 mb-6">Signed in as {{ $user->name }}.</p>

    @if(session('status') || session('success'))
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('status') ?: session('success') }}</div>
    @endif

    <div class="border border-gray-200 bg-white p-5">
        <p class="mb-2">Your consulting session is active. Inner pages will be added here.</p>
        <p class="mb-0 text-sm text-gray-600">Use Payments to see charges already on your account. Top-up will be connected after it is confirmed.</p>
    </div>
</div>
@endsection
