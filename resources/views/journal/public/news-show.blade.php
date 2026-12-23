@extends('layouts.app')
@section('title', $row->title)
@section('content')
@php
    $bannerData = is_array(optional($banner)->data) ? $banner->data : [];
    $bannerImage = $banner ? cms_banner_image_url($banner) : '';
    $bannerBg = $bannerData['background_color'] ?? '#000435';
    $bannerColor = trim((string) ($bannerData['color'] ?? ''));
    if ($bannerColor === '') {
        $bannerColor = '#ffffff';
    }
@endphp
<style>
    .journal-news-detail {
        width: 100%;
        max-width: 48rem;
        margin: 0 auto;
        box-sizing: border-box;
        padding: 32px 1.5rem 4rem;
    }
</style>
<x-banner
    :id="optional($banner)->id ?: 'journal-news-detail-banner'"
    :breadcrumb="[]"
    :title="$row->title"
    :subtitle="strtoupper((string) $row->type)"
    description=""
    :backgroundColor="$bannerBg"
    :image="$bannerImage"
    :altText="$row->title"
    :color="$bannerColor"
    solidButtonUrl=""
    solidButtonText=""
    solidUrlTarget="1"
    outlineButtonUrl=""
    outlineButtonText=""
    outlineUrlTarget="1"
/>
<article class="journal-news-detail">
    <p class="text-sm text-gray-500 mb-4">Published Date: {{ optional($row->published_at)->format('Y-m-d') ?: '—' }}</p>
    <div class="prose max-w-none">{!! $row->body !!}</div>
    <p class="mt-8 text-sm"><a href="{{ route('journal.news.index') }}" class="text-[#1c5fb8] underline">← News &amp; events</a></p>
</article>
@endsection
