@extends('layouts.app')
@section('title', 'Journals')
@section('content')
@php
    $journalBannerSections = collect(optional($page ?? null)->sections)->where('section_type', 'banner');
@endphp
<style>
    .journal-subject-shell {
        width: 100%;
        box-sizing: border-box;
        padding: 28px 1.5rem 4rem;
    }
    .journal-subject-shell.is-offset { padding-top: 96px; }
    @media (min-width: 1200px) {
        .journal-subject-shell { padding-left: 72px; padding-right: 72px; }
    }
    .journal-subject-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
        margin: 0 0 36px;
    }
    @media (min-width: 700px) {
        .journal-subject-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (min-width: 1100px) {
        .journal-subject-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    .journal-subject-card {
        display: block;
        background: #fff;
        border: 1px solid #e5e7eb;
        padding: 18px;
        text-decoration: none;
        color: #1c5fb8;
        font-weight: 600;
        min-height: 72px;
    }
    .journal-subject-card:hover { box-shadow: 0 8px 18px rgba(0, 4, 53, 0.08); }
</style>
@foreach ($journalBannerSections as $section)
    <x-banner
        :id="$section->id"
        :breadcrumb="[]"
        :solidUrlTarget="$section->data['solid_url_target'] ?? '1'"
        :outlineUrlTarget="$section->data['outline_url_target'] ?? '1'"
        :title="trim((string) ($section->data['title'] ?? '')) !== '' ? $section->data['title'] : 'Journals'"
        :subtitle="$section->data['subtitle'] ?? ''"
        :description="$section->data['description'] ?? ''"
        :backgroundColor="$section->data['background_color'] ?? '#000435'"
        :image="cms_banner_image_url($section)"
        :altText="image_alt($section->data['image_alt'] ?? null, $section->data['title'] ?? 'Banner')"
        :color="$section->data['color'] ?? '#ffffff'"
        :solidButtonUrl="$section->data['solid_button_url'] ?? ''"
        :solidButtonText="$section->data['solid_button_text'] ?? ''"
        :outlineButtonUrl="$section->data['outline_button_url'] ?? ''"
        :outlineButtonText="$section->data['outline_button_text'] ?? ''"
    />
@endforeach
@if ($journalBannerSections->isEmpty())
    <x-banner
        id="journal-subjects-banner"
        :breadcrumb="[]"
        title="Journals"
        subtitle=""
        description=""
        backgroundColor="#000435"
        image=""
        altText="Journals"
        color="#ffffff"
        solidButtonUrl=""
        solidButtonText=""
        solidUrlTarget="1"
        outlineButtonUrl=""
        outlineButtonText=""
        outlineUrlTarget="1"
    />
@endif
<section class="journal-subject-shell" aria-label="Journal cards">
    @include('journal.public._search-card', [
        'cardConfig' => ['title' => 'Search journals and articles'],
        'searchAction' => route('journal.articles.search'),
        'searchShowResults' => false,
    ])
    <form method="GET" action="{{ route('journal.journals') }}" class="journal-search-card" style="margin-bottom:24px;">
        <div style="display:grid;grid-template-columns:1fr;gap:10px;">
            <select name="discipline_id" style="width:100%;border:1px solid #d1d5db;padding:8px 10px;background:#fff;">
                <option value="">All disciplines</option>
                @foreach(($disciplines ?? []) as $discipline)
                    <option value="{{ $discipline->id }}" {{ (string) ($disciplineId ?? '') === (string) $discipline->id ? 'selected' : '' }}>{{ $discipline->name }}</option>
                @endforeach
            </select>
            <select name="subject_id" style="width:100%;border:1px solid #d1d5db;padding:8px 10px;background:#fff;">
                <option value="">All subjects</option>
                @foreach(($allSubjects ?? $subjects) as $subjectOption)
                    <option value="{{ $subjectOption->id }}" {{ (string) ($subjectId ?? '') === (string) $subjectOption->id ? 'selected' : '' }}>{{ $subjectOption->name }}</option>
                @endforeach
            </select>
            <button type="submit" style="background:#000435;color:#fff;border:0;padding:10px 16px;">Filter journals</button>
        </div>
    </form>
    <h2 class="text-2xl font-bold mb-4 text-[#000435]">Research journals</h2>
    <div class="journal-subject-grid">
        @forelse($subjects as $subject)
            <a href="{{ route('journal.journals.show', $subject->slug ?: $subject->id) }}" class="journal-subject-card">
                {{ $subject->name }}
                <span style="display:block;margin-top:8px;color:#4b5563;font-size:13px;font-weight:500;">
                    {{ optional($subject->discipline)->name ?: 'Discipline pending' }}
                    · {{ $subject->name }}
                    · {{ method_exists($subject, 'accessLabel') ? $subject->accessLabel() : 'Open access' }}
                </span>
            </a>
        @empty
            <a href="{{ route('journal.articles.search') }}" class="journal-subject-card">All articles</a>
        @endforelse
    </div>

    <h2 class="text-xl font-bold mb-4 text-[#000435]">Most recent</h2>
    @forelse($recent as $article)
        <a href="{{ route('journal.articles.show', $article->slug) }}" class="block border-b border-gray-200 py-3 no-underline">
            <span class="text-lg text-[#1c5fb8] font-semibold">{{ $article->title }}</span>
            <span style="display:block;color:#4b5563;font-size:13px;margin-top:4px;">
                {{ method_exists($article, 'categoryLabel') ? $article->categoryLabel() : '' }}
                · {{ method_exists($article, 'accessLabel') ? $article->accessLabel() : 'Open access' }}
            </span>
        </a>
    @empty
        <p class="text-gray-500">Published articles will appear here.</p>
    @endforelse
</section>
@endsection
