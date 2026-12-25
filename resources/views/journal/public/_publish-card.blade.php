@php
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $heading = trim((string) ($cardConfig['title'] ?? 'Publish with us'));
    $publishNote = trim((string) ($cardConfig['description'] ?? $cardConfig['subtitle'] ?? 'Submit a manuscript for peer review.'));
    $publishShowArticles = $publishShowArticles ?? true;
    $canSubmit = auth()->check();
    $submitUrl = $canSubmit ? route('journal.manuscripts.create') : (function_exists('path_register_url') ? path_register_url('journal') : url('/journal/register'));
    $published = collect();
    try {
        if (class_exists(\App\Models\JournalManuscript::class)) {
            $published = \App\Models\JournalManuscript::query()
                ->with(['author'])
                ->where('status', 'published')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(8)
                ->get();
        }
    } catch (\Throwable $e) {
        $published = collect();
    }
@endphp
@include('journal.public._form-card-styles')
<div class="journal-form-shell">
    <div class="journal-form-card">
        @if($heading !== '')
            <h2>{{ $heading }}</h2>
        @endif
        @if($publishNote !== '')
            <div class="journal-form-note">{!! function_exists('render_cms_html') ? render_cms_html($publishNote) : e($publishNote) !!}</div>
        @endif
        <a class="journal-form-btn" href="{{ $submitUrl }}">{{ $canSubmit ? 'Submit manuscript' : 'Register / sign in to submit' }}</a>
        @if($canSubmit)
            <a href="{{ route('journal.manuscripts.index') }}" style="margin-left:12px;color:#1c5fb8;">My manuscripts</a>
        @endif
    </div>
    @if($publishShowArticles && $published->isNotEmpty())
        <div style="display:grid;grid-template-columns:1fr;gap:14px;">
            @foreach($published as $row)
                @include('journal.public._article-card', ['article' => $row])
            @endforeach
        </div>
    @endif
</div>
