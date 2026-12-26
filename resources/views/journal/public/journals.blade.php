@extends('layouts.app')
@section('title', 'Journals')
@section('content')
@php
    $journalBannerSections = collect(optional($page ?? null)->sections)->where('section_type', 'banner');
    $journalExtraSections = collect(optional($page ?? null)->sections)->reject(function ($section) {
        return in_array($section->section_type ?? '', ['banner', 'hero-banner', 'journal-search', 'journal-cards'], true);
    })->values();
    $journalCmsCardSections = collect(optional($page ?? null)->sections)->filter(function ($section) {
        return ($section->section_type ?? '') === 'journal-cards';
    })->values();
    $journalHasCmsCards = $journalCmsCardSections->isNotEmpty();
    $cardQuery = array_filter([
        'q' => request('q'),
        'doi' => request('doi'),
        'from' => request('from'),
        'to' => request('to'),
    ], fn ($value) => trim((string) $value) !== '');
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
        border-radius: 16px;
        padding: 18px;
        text-decoration: none;
        color: #1c5fb8;
        font-weight: 600;
        min-height: 72px;
        box-shadow: 0 8px 20px rgba(0, 4, 53, 0.08);
    }
    .journal-subject-card:hover { box-shadow: 0 8px 18px rgba(0, 4, 53, 0.08); }
    .journal-subject-card.is-active {
        border-color: #000435;
        box-shadow: 0 8px 18px rgba(0, 4, 53, 0.12);
    }
    .journal-subject-meta {
        display: block;
        margin-top: 8px;
        color: #4b5563;
        font-size: 13px;
        font-weight: 500;
    }
</style>
@foreach ($journalBannerSections as $section)
    @php
        $journalBannerDescription = (string) ($section->data['description'] ?? '');
        $journalBannerDescription = trim(preg_replace('/(?:\s|&nbsp;|<br\s*\/?>)*PDF download requires sign[\s-]*in\.?/iu', '', $journalBannerDescription));
    @endphp
    <x-banner
        :id="$section->id"
        :breadcrumb="[]"
        :solidUrlTarget="$section->data['solid_url_target'] ?? '1'"
        :outlineUrlTarget="$section->data['outline_url_target'] ?? '1'"
        :title="trim((string) ($section->data['title'] ?? '')) !== '' ? $section->data['title'] : 'Journals'"
        :subtitle="$section->data['subtitle'] ?? ''"
        :description="$journalBannerDescription"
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
@if($journalExtraSections->isNotEmpty())
    @include('events.public._cms-sections', ['cmsSections' => $journalExtraSections, 'hasCmsBanner' => $journalBannerSections->isNotEmpty()])
@endif
<section class="journal-subject-shell" aria-label="Journal cards">
    @include('journal.public._search-card', [
        'cardConfig' => ['title' => 'Search journals and articles'],
        'searchAction' => route('journal.journals'),
        'searchShowResults' => false,
    ])

    @if(!empty($hasArticleFilter))
        <p style="margin:0 0 16px;"><a href="{{ route('journal.journals') }}" style="color:#1c5fb8;">Clear filters</a></p>
        <h2 class="text-xl font-bold mb-2 text-[#000435]">Matching articles</h2>
        <p style="color:#6b7280;font-style:italic;margin:0 0 16px;">Articles that match the selected search and cards.</p>
    @else
        <h2 class="text-xl font-bold mb-2 text-[#000435]">Most recent</h2>
        <p style="color:#6b7280;font-style:italic;margin:0 0 16px;">Articles most recently published online.</p>
    @endif
    <div class="journal-subject-grid">
        @forelse($recent as $article)
            @include('journal.public._article-card', ['article' => $article])
        @empty
            <p class="text-gray-500">Published articles will appear here.</p>
        @endforelse
    </div>
    @if(method_exists($recent, 'hasPages') && $recent->hasPages())
        <div style="margin-top:18px;">{{ $recent->links() }}</div>
    @endif

    @if(!empty($journalHasCmsCards))
        @foreach($journalCmsCardSections as $journalCmsCardSection)
            @include('journal.public._journal-cards', ['cardConfig' => is_array($journalCmsCardSection->data ?? null) ? $journalCmsCardSection->data : []])
        @endforeach
    @else
    <h2 class="text-2xl font-bold mb-4 text-[#000435]">Main Category</h2>
    <div class="journal-subject-grid">
        @forelse($disciplines as $discipline)
            <a href="{{ route('journal.journals', array_merge($cardQuery, ['discipline_id' => $discipline->id])) }}" class="journal-subject-card {{ (string) ($disciplineId ?? '') === (string) $discipline->id ? 'is-active' : '' }}">
                {{ $discipline->name }}
                <span class="journal-subject-meta">Filter articles in this main category</span>
            </a>
        @empty
            <p class="text-gray-500">Main categories will appear here.</p>
        @endforelse
    </div>

    <h2 class="text-2xl font-bold mb-4 text-[#000435]">Subjects</h2>
    <div class="journal-subject-grid">
        @forelse($subjects as $subject)
            <a href="{{ route('journal.journals', array_merge($cardQuery, array_filter(['discipline_id' => $subject->discipline_id ?: $disciplineId, 'subject_id' => $subject->id]))) }}" class="journal-subject-card {{ (string) ($subjectId ?? '') === (string) $subject->id ? 'is-active' : '' }}">
                {{ $subject->name }}
                <span class="journal-subject-meta">{{ optional($subject->discipline)->name ?: 'Main category' }}</span>
            </a>
        @empty
            <p class="text-gray-500">Subjects will appear here.</p>
        @endforelse
    </div>

    <h2 class="text-2xl font-bold mb-4 text-[#000435]">Sub Subjects</h2>
    <div class="journal-subject-grid">
        @if(empty($subjectId))
            <p class="text-gray-500">Select a subject to see its sub-subjects.</p>
        @else
            @forelse($subSubjects as $subSubject)
                <a href="{{ route('journal.journals', array_merge($cardQuery, array_filter(['discipline_id' => $disciplineId, 'subject_id' => $subjectId, 'sub_subject_id' => $subSubject->id]))) }}" class="journal-subject-card {{ (string) ($subSubjectId ?? '') === (string) $subSubject->id ? 'is-active' : '' }}">
                    {{ $subSubject->name }}
                    <span class="journal-subject-meta">{{ optional($subSubject->subject)->name ?: 'Subject' }}</span>
                </a>
            @empty
                <p class="text-gray-500">Sub-subjects will appear here.</p>
            @endforelse
        @endif
    </div>
    @endif

</section>
@endsection
