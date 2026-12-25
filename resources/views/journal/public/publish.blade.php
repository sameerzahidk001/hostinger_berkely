@extends('layouts.app')
@section('title', 'Publish')
@section('content')
<div class="container mx-auto px-4 pt-[100px] pb-16 max-w-4xl">
    @include('journal.public._publish-card', ['cardConfig' => ['title' => 'Publish'], 'publishShowArticles' => false])
    <h2 class="text-2xl font-bold mb-4">Published articles</h2>
    @forelse($published as $row)
        @include('journal.public._article-listing', ['article' => $row])
    @empty
        <p class="text-gray-500">No published articles yet. Accepted manuscripts appear here after editorial publish.</p>
    @endforelse
    <div class="mt-6">{{ $published->links() }}</div>
</div>
@endsection
