@extends('layouts.app')
@section('title', $row->title)
@section('sage-body')
    @include('journal.public._article-listing', ['article' => $row])
    @if(!empty($canRead))
        <p style="color:#4b5563;">
            {{ $row->corresponding_author_name ?: optional($row->author)->name }}
            @if($row->orcid) · ORCID {{ $row->orcid }} @endif
            @if($row->doi) · DOI {{ $row->doi }} @endif
            · {{ $row->view_count }} views
        </p>
        <p style="color:#4b5563;font-size:14px;">
            @if($row->manuscript_type){{ $row->manuscript_type }}@endif
            @if($row->methodologyLabel()) · {{ $row->methodologyLabel() }} @endif
            @if($row->language) · {{ $row->language }} @endif
        </p>
        <h2 style="margin:22px 0 8px;color:#000435;font-size:20px;">Abstract</h2>
        <div>{!! function_exists('journal_rich_html') ? journal_rich_html($row->abstract) : e($row->abstract) !!}</div>
        @if($row->html_body)
            <div style="margin:18px 0;">{!! function_exists('journal_rich_html') ? journal_rich_html($row->html_body) : nl2br(e($row->html_body)) !!}</div>
        @endif
        @if($row->references_text)
            <h2 style="margin:22px 0 8px;color:#000435;font-size:20px;">References</h2>
            <div style="font-size:14px;background:#f8fafc;padding:16px;border:1px solid #e5e7eb;">{!! function_exists('journal_rich_html') ? journal_rich_html($row->references_text) : e($row->references_text) !!}</div>
        @endif
        @if($row->pdf_path)
            <a href="{{ route('journal.articles.pdf', $row->slug) }}" style="display:inline-block;background:#000435;color:#fff;padding:8px 16px;text-decoration:none;">Download PDF</a>
        @endif
    @else
        <div style="border:1px solid #fde68a;background:#fffbeb;padding:16px;color:#78350f;margin-top:16px;">
            <p style="margin:0 0 12px;font-weight:600;">This article is Locked Access. Subscribe to open and read it.</p>
            @auth
                <a href="{{ route('journal.subscriptions.index') }}" style="display:inline-block;background:#000435;color:#fff;padding:8px 16px;text-decoration:none;">View subscription packages</a>
            @else
                <a href="{{ path_login_url('journal') }}" style="display:inline-block;background:#000435;color:#fff;padding:8px 16px;text-decoration:none;margin-right:8px;">Sign in to subscribe</a>
                <a href="{{ path_register_url('journal') }}" style="display:inline-block;border:1px solid #000435;color:#000435;padding:8px 16px;text-decoration:none;">Register</a>
            @endauth
        </div>
    @endif
    <p style="margin-top:28px;"><a href="{{ route('journal.articles.search') }}" style="color:#1c5fb8;">← Search</a></p>
@endsection
@section('content')
@include('journal.public._sage-shell', [
    'banner' => $banner ?? null,
    'pageTitle' => $row->title,
    'pageKicker' => method_exists($row, 'accessLabel') ? $row->accessLabel() : 'Open Access',
    'bannerDescription' => trim(implode(' · ', array_filter([
        method_exists($row, 'categoryLabel') ? $row->categoryLabel() : '',
        optional($row->published_at)->format('d M Y'),
    ]))),
    'pageDate' => optional($row->published_at)->format('d M Y') ?: '—',
    'hideBodyHeading' => true,
])
@endsection
