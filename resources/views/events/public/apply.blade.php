@extends('layouts.app')
@section('title', $typeLabel . ' — ' . $event->title)
@section('content')
<div class="container mx-auto px-4 pt-[100px] pb-16 max-w-2xl">
    <p class="text-sm text-gray-500 mb-3">
        <a href="{{ route('events.show', $event->slug) }}" class="text-[#1c5fb8] underline">{{ $event->title }}</a>
        <span class="mx-1">›</span> {{ $typeLabel }}
    </p>
    <h1 class="text-3xl font-bold text-[#000435] mb-2">{{ $typeLabel }}</h1>
    <p class="text-gray-600 mb-2">{{ $event->eventTypeLabel() }} · {{ $event->dateRangeLabel() }}</p>
    <p class="text-gray-500 mb-6">{{ $event->locationLabel() }}</p>

    @if(session('status'))
        <div class="mb-4 p-3 bg-blue-50 border border-blue-200 text-blue-900">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-800">
            <ul class="mb-0 pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @if($existing && in_array($existing->status, ['pending', 'approved'], true))
        <div class="border border-gray-200 bg-white p-5">
            <p class="mb-2">Your application status: <strong>{{ ucfirst($existing->status) }}</strong></p>
            @if($existing->message)
                <p class="text-sm text-gray-600">{{ $existing->message }}</p>
            @endif
            <a href="{{ route('events.dashboard') }}" class="text-[#1c5fb8] underline text-sm">Back to dashboard</a>
        </div>
    @elseif(! $applicationsOpen)
        <div class="border border-amber-200 bg-amber-50 p-5 text-amber-900">
            Applications are not open for this event right now.
        </div>
    @else
        <form method="POST" action="{{ route('events.apply.store', [$event->slug, $type]) }}" class="border border-gray-200 bg-white p-5 space-y-4">
            @csrf
            <div>
                <label class="block text-sm mb-1">Job title</label>
                <input name="job_title" class="w-full border p-2" value="{{ old('job_title', auth()->user()->eventProfile('job_title') ?? '') }}">
            </div>
            <div>
                <label class="block text-sm mb-1">Organisation</label>
                <input name="organisation" class="w-full border p-2" value="{{ old('organisation', auth()->user()->eventProfile('organisation') ?? '') }}">
            </div>
            <div>
                <label class="block text-sm mb-1">Message / interest note</label>
                <textarea name="message" rows="5" class="w-full border p-2" placeholder="Tell the event manager why you want to {{ strtolower($typeLabel) }}">{{ old('message') }}</textarea>
            </div>
            <button class="bg-[#000435] text-white px-5 py-2">Submit application</button>
            <a href="{{ route('events.show', $event->slug) }}" class="ml-3 text-sm text-[#1c5fb8] underline">Cancel</a>
        </form>
    @endif
</div>
@endsection
