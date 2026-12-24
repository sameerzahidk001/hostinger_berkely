@extends('layouts.app')
@section('title', 'My Testimonials')
@section('content')
@include('events.portal._nav')
<div class="container mx-auto px-4 pb-16" style="padding-top:24px;max-width:860px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">My Testimonials</h1>
    <p class="text-gray-600 mb-6">Share a testimonial for an event you registered for. After submit it is locked.</p>
    @if(session('success'))
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('success') }}</div>
    @endif
    @if(session('fail'))
        <div class="mb-6 p-3 bg-red-50 border border-red-200 text-red-800">{{ session('fail') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-6 p-3 bg-red-50 border border-red-200 text-red-800">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('events.testimonials.store') }}" style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:18px;margin-bottom:24px;">
        @csrf
        <label style="display:block;margin-bottom:10px;">
            <span style="display:block;font-weight:700;margin-bottom:4px;">Event</span>
            <select name="event_id" required style="width:100%;border:1px solid #d1d5db;border-radius:8px;padding:9px 12px;">
                <option value="">Select event</option>
                @foreach($events as $event)
                    <option value="{{ $event->id }}" @selected((string) old('event_id') === (string) $event->id)>{{ $event->title }}</option>
                @endforeach
            </select>
        </label>
        <label style="display:block;margin-bottom:10px;">
            <span style="display:block;font-weight:700;margin-bottom:4px;">City</span>
            <input type="text" name="city" value="{{ old('city', auth()->user()->city ?? '') }}" maxlength="120" style="width:100%;border:1px solid #d1d5db;border-radius:8px;padding:9px 12px;">
        </label>
        <label style="display:block;margin-bottom:10px;">
            <span style="display:block;font-weight:700;margin-bottom:4px;">Country</span>
            <input type="text" name="country" value="{{ old('country', method_exists(auth()->user(), 'displayCountryName') && auth()->user()->displayCountryName() !== '—' ? auth()->user()->displayCountryName() : (auth()->user()->country ?? '')) }}" maxlength="120" style="width:100%;border:1px solid #d1d5db;border-radius:8px;padding:9px 12px;">
        </label>
        <label style="display:block;margin-bottom:10px;">
            <span style="display:block;font-weight:700;margin-bottom:4px;">Rating</span>
            <select name="rating" required style="width:100%;border:1px solid #d1d5db;border-radius:8px;padding:9px 12px;">
                @for($i = 5; $i >= 1; $i--)
                    <option value="{{ $i }}" @selected((string) old('rating', '5') === (string) $i)>{{ $i }} / 5</option>
                @endfor
            </select>
        </label>
        <label style="display:block;margin-bottom:10px;">
            <span style="display:block;font-weight:700;margin-bottom:4px;">Testimonial</span>
            <textarea name="text" rows="4" required maxlength="2000" style="width:100%;border:1px solid #d1d5db;border-radius:8px;padding:9px 12px;">{{ old('text') }}</textarea>
        </label>
        <button class="bg-[#000435] text-white px-4 py-2 border-0 cursor-pointer">Submit testimonial</button>
    </form>

    @forelse($rows as $row)
        <article style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;margin-bottom:12px;">
            <p style="margin:0 0 4px;font-weight:700;color:#000435;">{{ optional($row->event)->title ?: 'Event' }}</p>
            <p style="margin:0 0 8px;color:#6b7280;font-size:13px;">{{ $row->rating }}/5 · {{ $row->status === 'show' ? 'On website' : 'Waiting for approval' }} · {{ $row->is_locked ? 'Locked' : 'Open' }}</p>
            <p style="margin:0;white-space:pre-line;">{{ $row->text }}</p>
        </article>
    @empty
        <p class="text-gray-500">No testimonials submitted yet.</p>
    @endforelse
</div>
@endsection
