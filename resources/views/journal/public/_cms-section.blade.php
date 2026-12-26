@php
    $journalSectionType = $section->section_type ?? '';
    $journalCardConfig = is_array($section->data ?? null) ? $section->data : [];
@endphp
@if ($journalSectionType === 'journal-cards')
    @include('journal.public._journal-cards', ['cardConfig' => $journalCardConfig])
@elseif ($journalSectionType === 'journal-search')
    <div class="container mx-auto px-4 max-w-4xl">
        @include('journal.public._search-card', [
            'cardConfig' => $journalCardConfig,
            'searchAction' => url()->current(),
        ])
    </div>
@elseif ($journalSectionType === 'journal-news')
    <div class="container mx-auto px-4 max-w-6xl">
        @include('journal.public._news-cards', [
            'cardConfig' => $journalCardConfig,
            'filterAction' => url()->current(),
        ])
    </div>
@elseif ($journalSectionType === 'journal-login')
    <div class="container mx-auto px-4 max-w-xl">
        @include('journal.public._login-card', ['cardConfig' => $journalCardConfig])
    </div>
@elseif ($journalSectionType === 'journal-register')
    <div class="container mx-auto px-4 max-w-3xl">
        @include('journal.public._register-card', ['cardConfig' => $journalCardConfig])
    </div>
@elseif ($journalSectionType === 'journal-contact')
    <div class="container mx-auto px-4 max-w-3xl">
        @include('journal.public._contact-card', ['cardConfig' => $journalCardConfig])
    </div>
@elseif ($journalSectionType === 'journal-publish')
    <div class="container mx-auto px-4 max-w-4xl">
        @include('journal.public._publish-card', ['cardConfig' => $journalCardConfig])
    </div>
@elseif ($journalSectionType === 'journal-subscriptions')
    <div class="container mx-auto px-4 max-w-5xl">
        @include('journal.public._subscription-cards', ['cardConfig' => $journalCardConfig])
    </div>
@elseif ($journalSectionType === 'journal-publishing-packages')
    <div class="container mx-auto px-4 max-w-6xl">
        @include('journal.public._publishing-package-cards', ['cardConfig' => $journalCardConfig])
    </div>
@elseif ($journalSectionType === 'journal-issue-cards')
    <div class="container mx-auto px-4 max-w-6xl">
        @include('journal.public._issue-cards', ['cardConfig' => $journalCardConfig])
    </div>
@elseif ($journalSectionType === 'journal-issue-search')
    <div class="container mx-auto px-4 max-w-6xl">
        @include('journal.public._issue-search', [
            'cardConfig' => $journalCardConfig,
            'searchAction' => url()->current(),
        ])
    </div>
@endif
