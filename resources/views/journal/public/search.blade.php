@extends('layouts.app')
@section('title', 'Search articles')
@section('content')
<div class="container mx-auto px-4 pb-16 max-w-4xl" style="padding-top:{{ auth()->check() ? '28px' : '36px' }};">
    @include('journal.public._search-card', ['searchAction' => route('journal.articles.search')])
</div>
@endsection
