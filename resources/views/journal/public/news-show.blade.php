@extends('layouts.app')
@section('title', $row->title)
@section('sage-body')
    {!! $row->body !!}
    <p style="margin-top:28px;"><a href="{{ route('journal.news.index') }}" style="color:#1c5fb8;">← News &amp; events</a></p>
@endsection
@section('content')
@php
    $newsBannerImage = method_exists($row, 'bannerImageUrl') ? $row->bannerImageUrl() : '';
    $newsDate = method_exists($row, 'publishedAtLabel') ? $row->publishedAtLabel() : (optional($row->published_at)->format('d M Y, H:i') ?: '—');
@endphp
@include('journal.public._sage-shell', [
    'banner' => $banner ?? null,
    'pageTitle' => $row->title,
    'pageKicker' => strtoupper((string) $row->type),
    'pageDate' => $newsDate,
    'bannerDescription' => $newsDate !== '—' ? $newsDate : '',
    'bannerImageOverride' => $newsBannerImage,
    'hideBodyHeading' => true,
])
@endsection
