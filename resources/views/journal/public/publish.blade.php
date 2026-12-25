@extends('layouts.app')
@section('title', 'Publish')
@section('content')
<div class="container mx-auto px-4 pt-[100px] pb-16 max-w-4xl">
    @include('journal.public._publish-card', ['cardConfig' => ['title' => 'Publish'], 'publishShowArticles' => false])
    <h2 class="text-2xl font-bold mb-4">Published articles</h2>
    @forelse($published as $row)
        <a href="{{ route('journal.articles.show', $row->slug) }}" class="block mb-3 no-underline" style="background:#fff;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 8px 20px rgba(0,4,53,0.08);padding:18px;">
            <h3 class="text-lg font-semibold mb-1" style="color:#1c5fb8;">{{ $row->title }}</h3>
            <p class="text-sm text-gray-500 mb-0">Published Date: {{ optional($row->published_at)->format('d M Y, H:i') ?: '—' }}</p>
        </a>
    @empty
        <p class="text-gray-500">No published articles yet. Accepted manuscripts appear here after editorial publish.</p>
    @endforelse
    <div class="mt-6">{{ $published->links() }}</div>
</div>
@endsection
