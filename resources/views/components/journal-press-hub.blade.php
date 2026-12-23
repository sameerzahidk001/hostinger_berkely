@php
    use App\Models\JournalManuscript;
    use App\Models\JournalSubject;

    $recent = collect();
    $subjects = collect();
    try {
        if (class_exists(JournalManuscript::class)) {
            $recent = JournalManuscript::query()
                ->with('subject')
                ->where('status', 'published')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(6)
                ->get();
        }
        if (class_exists(JournalSubject::class)) {
            $subjects = JournalSubject::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->limit(40)
                ->get();
        }
    } catch (\Throwable $e) {
        $recent = collect();
        $subjects = collect();
    }

    $aboutCards = [
        [
            'title' => 'Science that inspires',
            'body' => 'We publish research across disciplines to advance discovery, drive innovation, and help solve our greatest challenges.',
            'href' => url('/journal/about'),
        ],
        [
            'title' => 'The right home for your research',
            'body' => 'We support authors and streamline publication so you can find the right home for your work.',
            'href' => url('/journal/for-authors'),
        ],
        [
            'title' => 'Real-world impact',
            'body' => 'Meeting the world’s challenges means science that builds confidence, shares ideas, and gives researchers a voice.',
            'href' => url('/journal/about'),
        ],
    ];

    $journalNav = [
        ['label' => 'Journal Home', 'href' => url('/journal')],
        ['label' => 'Journals', 'href' => route('journal.journals')],
        ['label' => 'Publish', 'href' => route('journal.publish')],
        ['label' => 'News & events', 'href' => route('journal.news.index')],
        ['label' => 'Table of Contents', 'href' => route('journal.articles.search')],
        ['label' => 'Submit', 'href' => auth()->check() ? route('journal.manuscripts.create') : path_register_url('journal')],
    ];
@endphp

{{-- Self-contained CSS: do not rely on Tailwind sm:w-36 / max-w-6xl (can be purged). --}}
<style>
    .jph { background: #f5f5f5; padding: 2.5rem 1rem; width: 100%; max-width: 100%; box-sizing: border-box; overflow-x: hidden; }
    @media (min-width: 768px) { .jph { padding: 3.5rem 2rem; } }
    @media (min-width: 1200px) { .jph { padding-left: 72px; padding-right: 72px; } }
    .jph-inner { width: 100%; max-width: 72rem; margin: 0 auto; box-sizing: border-box; }
    .jph-card {
        background: #fff; border: 1px solid #e5e7eb; border-radius: 2px;
        padding: 1rem; margin-bottom: 2rem; display: flex; flex-direction: column; gap: 1rem;
        width: 100%; max-width: 100%; box-sizing: border-box; overflow: hidden;
    }
    @media (min-width: 640px) {
        .jph-card { flex-direction: row; align-items: stretch; padding: 1.5rem; gap: 1.5rem; }
    }
    .jph-mark {
        width: 100%; max-width: 100%; height: 9rem; flex: 0 0 auto;
        background: #000435; color: #fff; display: flex; align-items: center; justify-content: center;
        border-radius: 2px; box-sizing: border-box;
    }
    @media (min-width: 640px) {
        .jph-mark { width: 9rem; max-width: 9rem; flex: 0 0 9rem; }
    }
    .jph-mark span { font-weight: 700; text-align: center; line-height: 1.25; padding: 0 0.5rem; }
    .jph-nav { min-width: 0; flex: 1 1 auto; }
    .jph-nav h2 { font-size: 1.25rem; font-weight: 700; color: #000435; margin: 0 0 0.75rem; }
    @media (min-width: 768px) { .jph-nav h2 { font-size: 1.5rem; } }
    .jph-nav ul { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 0.5rem; }
    .jph-nav a { color: #1c5fb8; font-weight: 500; text-decoration: none; }
    .jph-nav a:hover { text-decoration: underline; }
    .jph-nav p { font-size: 0.75rem; color: #6b7280; margin: 0.75rem 0 0; }
    .jph-title { font-size: 1.5rem; font-weight: 700; color: #222; margin: 0 0 1.25rem; }
    @media (min-width: 768px) { .jph-title { font-size: 1.875rem; } }
    .jph-list { display: flex; flex-direction: column; gap: 1rem; margin-bottom: 3rem; }
    .jph-article {
        background: #fff; border: 1px solid #e5e7eb; border-radius: 2px; padding: 1rem 1.25rem;
        display: flex; gap: 1rem; text-decoration: none; color: inherit; box-sizing: border-box; max-width: 100%;
    }
    .jph-article:hover { box-shadow: 0 4px 12px rgba(0,0,0,.08); }
    .jph-article h3 { font-size: 1.125rem; font-weight: 600; color: #1c5fb8; margin: 0 0 0.25rem; line-height: 1.35; }
    .jph-article .meta { font-size: 0.875rem; color: #6b7280; font-style: italic; margin: 0; }
    .jph-article-thumb {
        display: none; width: 6rem; height: 6rem; flex: 0 0 6rem; background: #eef2f7; color: #000435;
        align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 700; text-align: center; padding: 0.5rem;
    }
    @media (min-width: 640px) { .jph-article-thumb { display: flex; } }
    .jph-empty { background: #fff; border: 1px solid #e5e7eb; border-radius: 2px; padding: 1.25rem; color: #4b5563; }
    .jph-about { display: grid; gap: 1.5rem; margin-bottom: 3rem; }
    @media (min-width: 768px) { .jph-about { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .jph-about-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 2px; padding: 1.25rem 1.5rem; box-sizing: border-box; }
    .jph-about-card h3 { font-size: 1.25rem; font-weight: 700; color: #222; margin: 0 0 0.75rem; }
    .jph-about-card p { color: #4b5563; font-size: 15px; line-height: 1.6; margin: 0 0 1rem; }
    .jph-about-card a { display: inline-flex; align-items: center; gap: 0.5rem; color: #1c5fb8; font-weight: 600; text-decoration: none; }
    .jph-about-card a span { display: inline-flex; width: 1.5rem; height: 1.5rem; align-items: center; justify-content: center; background: #1c5fb8; color: #fff; font-size: 0.875rem; }
    .jph-explore { background: #fff; border: 1px solid #e5e7eb; border-radius: 2px; padding: 1.25rem 1.5rem; box-sizing: border-box; max-width: 100%; }
    @media (min-width: 768px) { .jph-explore { padding: 2rem; } }
    .jph-explore-grid { display: grid; grid-template-columns: 1fr; gap: 12px; }
    @media (min-width: 640px) { .jph-explore-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (min-width: 1100px) { .jph-explore-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    .jph-explore-grid a {
        display: block;
        color: #1c5fb8;
        text-decoration: none;
        font-weight: 600;
        background: #fff;
        border: 1px solid #e5e7eb;
        padding: 14px 16px;
    }
    .jph-explore-grid a:hover { box-shadow: 0 8px 18px rgba(0, 4, 53, 0.08); }
    .jph-explore-note { font-size: 0.875rem; color: #6b7280; margin: 1.5rem 0 0; }
</style>

<section class="jph journal-press-hub" aria-label="Berkeley Press journal hub">
    <div class="jph-inner">
        <div class="jph-card">
            <div class="jph-mark" aria-hidden="true">
                <span>Berkeley<br>Press</span>
            </div>
            <div class="jph-nav">
                <h2>Current journal</h2>
                <ul>
                    @foreach($journalNav as $item)
                        <li><a href="{{ $item['href'] }}">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
                <p>Browse freely. PDF downloads require sign in / register.</p>
            </div>
        </div>

        <h2 class="jph-title">Most recent</h2>
        <div class="jph-list">
            @forelse($recent as $article)
                <a href="{{ route('journal.articles.show', $article->slug) }}" class="jph-article">
                    <div style="min-width:0;flex:1;">
                        <h3>{{ $article->title }}</h3>
                        <p class="meta">{{ optional($article->subject)->name ?: 'Berkeley Press' }}</p>
                    </div>
                    <div class="jph-article-thumb">Article</div>
                </a>
            @empty
                <div class="jph-empty">
                    Published articles will appear here. Until then, explore About and For Authors, or
                    <a href="{{ route('journal.articles.search') }}" style="color:#1c5fb8;text-decoration:underline;">search journals</a>.
                </div>
            @endforelse
        </div>

        <div class="jph-about">
            @foreach($aboutCards as $card)
                <div class="jph-about-card">
                    <h3>{{ $card['title'] }}</h3>
                    <p>{{ $card['body'] }}</p>
                    <a href="{{ $card['href'] }}">
                        <span>›</span>
                        Learn more
                    </a>
                </div>
            @endforeach
        </div>

        <div class="jph-explore">
            <h2 class="jph-title">Explore journals</h2>
            <div style="text-align:center;margin-bottom:1.5rem;">
                <div style="display:inline-flex;width:3rem;height:3.5rem;border:2px solid #9ca3af;border-radius:2px;align-items:center;justify-content:center;color:#6b7280;margin-bottom:0.5rem;">☰</div>
                <div style="font-weight:700;color:#333;">Research journals</div>
            </div>
            <div class="jph-explore-grid">
                @if($subjects->isNotEmpty())
                    @foreach($subjects as $subject)
                        <a href="{{ route('journal.articles.search', ['subject_id' => $subject->id]) }}">{{ $subject->name }}</a>
                    @endforeach
                @else
                    @foreach(['Life Sciences', 'Physical Sciences', 'Medical Research', 'Environmental Science', 'Engineering', 'Social Sciences'] as $label)
                        <a href="{{ route('journal.articles.search', ['q' => $label]) }}">{{ $label }}</a>
                    @endforeach
                @endif
            </div>
            <p class="jph-explore-note">
                All journals are visible. To download full PDFs,
                <a href="{{ path_register_url('journal') }}" style="color:#1c5fb8;text-decoration:underline;">create an account</a>
                or <a href="{{ path_login_url('journal') }}" style="color:#1c5fb8;text-decoration:underline;">sign in</a>.
            </p>
        </div>
    </div>
</section>
