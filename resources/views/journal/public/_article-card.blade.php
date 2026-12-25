@php
    $article = $article ?? $row ?? null;
    $articleLocked = $article && function_exists('journal_item_is_locked') && journal_item_is_locked($article);
    $articleType = $article && method_exists($article, 'articleTypeLabel') ? $article->articleTypeLabel() : 'Research article';
    $articlePublished = optional($article->published_at ?? null)->format('M d, Y');
    $articleAuthor = trim((string) (($article->corresponding_author_name ?? '') ?: optional($article->author ?? null)->name));
    $articleHref = $article ? route('journal.articles.show', $article->slug) : '#';
    $articleCategory = optional($article->discipline ?: optional($article->subject)->discipline)->name;
    $articleSubject = optional($article->subject)->name;
    $articleAbstract = trim(strip_tags((string) ($article->abstract ?? '')));
@endphp
@if($article)
<a href="{{ $articleHref }}" class="journal-article-card" style="display:block;background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:18px;text-decoration:none;color:#000435;box-shadow:0 8px 20px rgba(0,4,53,0.08);min-height:160px;">
    <span style="display:block;color:#6b7280;font-size:13px;margin-bottom:8px;">
        {{ $articleType }}
        @if($articlePublished) · {{ $articlePublished }} @endif
        @if($articleLocked) · Locked Access @endif
    </span>
    <strong style="display:block;color:#1c5fb8;font-size:18px;line-height:1.35;">{{ $article->title }}</strong>
    @if($articleAuthor !== '')
        <span style="display:block;margin-top:8px;color:#374151;font-size:14px;">{{ $articleAuthor }}</span>
    @endif
    @if($articleCategory || $articleSubject)
        <span style="display:block;margin-top:8px;color:#4b5563;font-size:13px;">
            {{ $articleCategory }}@if($articleCategory && $articleSubject) · @endif{{ $articleSubject }}
        </span>
    @endif
    @if($articleAbstract !== '')
        <span style="display:block;margin-top:10px;color:#4b5563;font-size:14px;line-height:1.45;">{{ \Illuminate\Support\Str::limit($articleAbstract, 160) }}</span>
    @endif
</a>
@endif
