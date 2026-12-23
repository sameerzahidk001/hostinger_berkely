@extends('layouts.app')
@section('title', $row->title)
@section('sage-body')
    {!! $row->body !!}
    <p style="margin-top:28px;"><a href="{{ route('journal.news.index') }}" style="color:#1c5fb8;">← News &amp; events</a></p>
@endsection
@section('content')
@include('journal.public._sage-shell', [
    'banner' => $banner ?? null,
    'pageTitle' => $row->title,
    'pageKicker' => strtoupper((string) $row->type),
    'pageDate' => optional($row->published_at)->format('d M Y, H:i') ?: '—',
])
@endsection
