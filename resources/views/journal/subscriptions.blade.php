@extends('layouts.app')
@section('title', 'Journal subscriptions')
@section('content')
@include('journal.portal._nav')
<div class="container mx-auto px-4 pb-16 max-w-5xl" style="padding-top:28px;">
    <h1 class="text-3xl font-bold text-[#000435] mb-2">My subscriptions</h1>
    <p class="text-gray-600 mb-6">Choose a journal subscription package and pay to activate it.</p>
    @if(session('status'))
        <div class="mb-6 p-3 bg-green-50 border border-green-200 text-green-800">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-6 p-3 bg-red-50 border border-red-200 text-red-800">{{ $errors->first() }}</div>
    @endif
    @if($current->isNotEmpty())
        <div class="mb-8">
            @foreach($current as $row)
                <div class="border border-gray-200 bg-white p-4 mb-3">
                    <strong>{{ optional($row->type)->name ?: 'Subscription' }}</strong>
                    · {{ ucfirst($row->status) }}
                    @if($row->ends_at)
                        · ends {{ $row->ends_at->format('d M Y') }}
                    @endif
                </div>
            @endforeach
        </div>
    @endif
    @include('journal.public._subscription-cards', ['cardConfig' => ['title' => 'Available annual subscriptions']])
</div>
@endsection
