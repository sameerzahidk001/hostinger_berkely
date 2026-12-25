@php
    $article = $article ?? $row ?? null;
    $articleLocked = $article && function_exists('journal_item_is_locked') && journal_item_is_locked($article);
    $articleCanOpen = ! $articleLocked || (function_exists('journal_can_open_locked') && journal_can_open_locked($article));
    $articleAccess = $articleLocked ? 'Locked Access' : 'Open Access';
    $articleType = $article && method_exists($article, 'articleTypeLabel') ? $article->articleTypeLabel() : 'Research article';
    $articlePublished = optional($article->published_at ?? null)->format('M d, Y');
    $articleAuthor = trim((string) (($article->corresponding_author_name ?? '') ?: optional($article->author ?? null)->name));
    $articleHref = $article ? route('journal.articles.show', $article->slug) : '#';
@endphp
@if($article)
<style>
    .journal-article-listing {
        padding: 18px 0;
        border-bottom: 1px solid #e5e7eb;
    }
    .journal-article-listing-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 0;
        margin: 0 0 10px;
        color: #4b5563;
        font-size: 14px;
        line-height: 1.4;
    }
    .journal-article-listing-access {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: #374151;
        font-weight: 500;
    }
    .journal-article-listing-lock {
        width: 16px;
        height: 16px;
        display: inline-block;
        flex: 0 0 16px;
    }
    .journal-article-listing-sep {
        margin: 0 10px;
        color: #9ca3af;
    }
    .journal-article-listing-title {
        display: inline;
        color: #1c5fb8;
        font-size: 20px;
        line-height: 1.35;
        text-decoration: underline;
        font-weight: 500;
    }
    .journal-article-listing-authors {
        margin: 10px 0 0;
        color: #374151;
        font-size: 15px;
    }
    .journal-article-listing-note {
        margin: 8px 0 0;
        color: #6b7280;
        font-size: 13px;
    }
</style>
<article class="journal-article-listing">
    <p class="journal-article-listing-meta">
        <span class="journal-article-listing-access">
            @if($articleLocked)
                <svg class="journal-article-listing-lock" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#c2410c" d="M17 9h-1V7a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2zm-7-2a2 2 0 1 1 4 0v2h-4V7zm3 9.7V18h-2v-1.3a1.5 1.5 0 1 1 2 0z"/>
                </svg>
            @else
                <svg class="journal-article-listing-lock" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#d97706" d="M17 9h-1V7a4 4 0 0 0-7.7-1.5l1.8.8A2 2 0 0 1 14 7v2H7a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2zm-5 8.7V18h-2v-1.3a1.5 1.5 0 1 1 2 0z"/>
                </svg>
            @endif
            <span>{{ $articleAccess }}</span>
        </span>
        <span class="journal-article-listing-sep">|</span>
        <span>{{ $articleType }}</span>
        @if($articlePublished)
            <span class="journal-article-listing-sep">|</span>
            <span>First published {{ $articlePublished }}</span>
        @endif
    </p>
    <a class="journal-article-listing-title" href="{{ $articleHref }}">{{ $article->title }}</a>
    @if($articleAuthor !== '')
        <p class="journal-article-listing-authors">{{ $articleAuthor }}</p>
    @endif
    @if($articleLocked && ! $articleCanOpen)
        <p class="journal-article-listing-note">Subscribe to open this locked article.</p>
    @endif
</article>
@endif
