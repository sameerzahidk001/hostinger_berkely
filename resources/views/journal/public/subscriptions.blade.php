@extends('layouts.app')
@section('title', 'Journal subscriptions')
@section('content')
<div class="container mx-auto px-4 pt-[100px] pb-16 max-w-5xl">
    <h1 class="text-3xl font-bold text-[#000435] mb-4">Journal subscriptions</h1>
    @include('journal.public._subscription-cards', ['cardConfig' => ['title' => '']])
</div>
@endsection
