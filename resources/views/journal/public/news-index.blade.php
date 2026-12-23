@extends('layouts.app')
@section('title', 'News & events')
@section('content')
@php
    $cmsSections = collect($cmsSections ?? []);
    $cmsSections = $cmsSections->map(function ($section) {
        if (in_array($section->section_type ?? '', ['banner', 'hero-banner'], true)) {
            $data = is_array($section->data) ? $section->data : [];
            if (trim(strip_tags((string) ($data['title'] ?? ''))) === '') {
                $data['title'] = 'News & events';
                $section->data = $data;
            }
        }
        return $section;
    });
@endphp
<style>
    .journal-news-shell {
        width: 100%;
        box-sizing: border-box;
        padding: 28px 1.5rem 4rem;
    }
    .journal-news-shell.is-offset { padding-top: 96px; }
    @media (min-width: 1200px) {
        .journal-news-shell { padding-left: 72px; padding-right: 72px; }
    }
    .journal-news-filter {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin: 0 0 22px;
    }
    .journal-news-filter label {
        margin: 0;
        font-weight: 600;
        color: #000435;
    }
    .journal-news-filter select {
        min-width: 180px;
        border: 1px solid #d1d5db;
        padding: 8px 10px;
        background: #fff;
    }
    .journal-news-filter button {
        border: 0;
        background: #000435;
        color: #fff;
        padding: 8px 16px;
        cursor: pointer;
    }
    .journal-news-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
    }
    @media (min-width: 700px) {
        .journal-news-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1100px) {
        .journal-news-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    .journal-news-card {
        display: flex;
        flex-direction: column;
        min-height: 100%;
        background: #fff;
        border: 1px solid #e5e7eb;
        padding: 18px;
        text-decoration: none;
        color: inherit;
    }
    .journal-news-card:hover { box-shadow: 0 8px 18px rgba(0, 4, 53, 0.08); }
    .journal-news-card h2 {
        margin: 0 0 10px;
        font-size: 20px;
        line-height: 1.3;
        color: #1c5fb8;
    }
    .journal-news-excerpt {
        margin: 0 0 14px;
        color: #374151;
        font-size: 15px;
        line-height: 1.45;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .journal-news-date {
        margin-top: auto;
        margin-bottom: 0;
        color: #6b7280;
        font-size: 14px;
    }
</style>
@if(!empty($hasCmsBanner))
    @include('events.public._cms-sections', ['cmsSections' => $cmsSections, 'hasCmsBanner' => true])
@else
    <x-banner
        id="journal-news-banner"
        :breadcrumb="[]"
        title="News & events"
        subtitle=""
        description=""
        backgroundColor="#000435"
        image=""
        altText="News and events"
        color="#ffffff"
        solidButtonUrl=""
        solidButtonText=""
        solidUrlTarget="1"
        outlineButtonUrl=""
        outlineButtonText=""
        outlineUrlTarget="1"
    />
    @include('events.public._cms-sections', ['cmsSections' => $cmsSections, 'hasCmsBanner' => true])
@endif
<section class="journal-news-shell" aria-label="News and events cards">
    <h2 class="text-2xl font-bold mb-4 text-[#000435]">News &amp; events</h2>
    <form method="GET" action="{{ route('journal.news.index') }}" class="journal-news-filter">
        <label for="journal-news-type">Filter</label>
        <select id="journal-news-type" name="type">
            <option value="">All</option>
            <option value="news" @selected(($type ?? '') === 'news')>News</option>
            <option value="event" @selected(($type ?? '') === 'event')>Events</option>
        </select>
        <button type="submit">Show</button>
    </form>
    @if($rows->isEmpty())
        <p class="text-gray-500">{{ ($type ?? '') !== '' ? 'No published items match this filter.' : 'No published news or events yet.' }}</p>
    @else
        <div class="journal-news-grid">
            @foreach($rows as $row)
                @php $excerpt = $row->plainBody(); @endphp
                <a href="{{ route('journal.news.show', $row->slug) }}" class="journal-news-card">
                    <h2>{{ $row->title }}</h2>
                    <p class="journal-news-excerpt">{{ $excerpt !== '' ? $excerpt : 'Details will be published soon.' }}</p>
                    <p class="journal-news-date">Published Date: {{ optional($row->published_at)->format('d M Y, H:i') ?: '—' }}</p>
                </a>
            @endforeach
        </div>
        <div class="mt-6">{{ $rows->links() }}</div>
    @endif
</section>
@endsection
