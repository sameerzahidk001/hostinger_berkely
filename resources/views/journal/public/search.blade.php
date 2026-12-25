@extends('layouts.app')
@section('title', 'Search articles')
@section('content')
<div class="container mx-auto px-4 pb-16" style="max-width:1280px;padding-top:{{ auth()->check() ? '28px' : '36px' }};">
    @include('journal.public._search-card', ['searchAction' => route('journal.articles.search')])
</div>
@endsection
