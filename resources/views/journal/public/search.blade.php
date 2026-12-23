@extends('layouts.app')
@section('title', 'Search articles')
@section('content')
<div class="container mx-auto px-4 pt-[100px] pb-16 max-w-4xl">
    @include('journal.public._search-card', ['searchAction' => route('journal.articles.search')])
</div>
@endsection
