@php
    $cardConfig = is_array($cardConfig ?? null) ? $cardConfig : [];
    $journalHeading = trim((string) ($cardConfig['title'] ?? 'Journals'));
    $journalIntro = trim((string) ($cardConfig['description'] ?? ''));
    $cardList = (string) ($cardConfig['card_list'] ?? 'all');
    if (! in_array($cardList, ['all', 'main', 'subjects', 'sub_subjects'], true)) {
        $cardList = 'all';
    }
    $filterDisciplineId = $cardConfig['discipline_id'] ?? request('discipline_id');
    $filterSubjectId = $cardConfig['subject_id'] ?? request('subject_id');
    $filterSubSubjectId = $cardConfig['sub_subject_id'] ?? request('sub_subject_id');
    $journalDisciplines = collect();
    $journalSubjects = collect();
    $journalSubSubjects = collect();
    try {
        if (class_exists(\App\Models\JournalDiscipline::class) && \App\Models\JournalDiscipline::ensureTable()) {
            $disciplineQuery = \App\Models\JournalDiscipline::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name');
            if ($filterDisciplineId) {
                $disciplineQuery->where('id', (int) $filterDisciplineId);
            }
            $journalDisciplines = $disciplineQuery->get();
        }
        if (class_exists(\App\Models\JournalSubject::class) && \App\Models\JournalSubject::ensureTable()) {
            $subjectQuery = \App\Models\JournalSubject::query()->where('is_active', true)->orderBy('name');
            if (\Illuminate\Support\Facades\Schema::hasTable('journal_disciplines')) {
                $subjectQuery->with('discipline');
            }
            if ($filterDisciplineId && \Illuminate\Support\Facades\Schema::hasColumn('journal_subjects', 'discipline_id')) {
                $subjectQuery->where('discipline_id', (int) $filterDisciplineId);
            }
            if ($filterSubjectId) {
                $subjectQuery->where('id', (int) $filterSubjectId);
            }
            $journalSubjects = $subjectQuery->get();
        }
        if (class_exists(\App\Models\JournalSubSubject::class) && \App\Models\JournalSubSubject::ensureTable()) {
            $subQuery = \App\Models\JournalSubSubject::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->with('subject');
            if ($filterSubjectId) {
                $subQuery->where('subject_id', (int) $filterSubjectId);
            } elseif ($filterDisciplineId) {
                $subjectIds = $journalSubjects->pluck('id')->all();
                $subQuery->whereIn('subject_id', $subjectIds !== [] ? $subjectIds : [0]);
            }
            if ($filterSubSubjectId) {
                $subQuery->where('id', (int) $filterSubSubjectId);
            }
            $journalSubSubjects = $subQuery->get();
        }
    } catch (\Throwable $e) {
        $journalDisciplines = collect();
        $journalSubjects = collect();
        $journalSubSubjects = collect();
    }
    $showMain = in_array($cardList, ['all', 'main'], true);
    $showSubjects = in_array($cardList, ['all', 'subjects'], true);
    $showSubSubjects = in_array($cardList, ['all', 'sub_subjects'], true);
    $cardQuery = array_filter([
        'q' => request('q'),
        'doi' => request('doi'),
        'from' => request('from'),
        'to' => request('to'),
    ], fn ($value) => trim((string) $value) !== '');
@endphp
@if(($showMain && $journalDisciplines->isNotEmpty()) || ($showSubjects && $journalSubjects->isNotEmpty()) || ($showSubSubjects && $journalSubSubjects->isNotEmpty()) || $journalHeading !== '' || $journalIntro !== '')
    <style>
        .journal-cards-shell { width:100%; box-sizing:border-box; padding:0 1.5rem 2.5rem; }
        @media (min-width: 1200px) {
            .journal-cards-shell { padding-left:72px; padding-right:72px; }
        }
        .journal-cards-grid {
            display:grid;
            grid-template-columns:1fr;
            gap:16px;
            margin:0 0 28px;
        }
        @media (min-width: 700px) {
            .journal-cards-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        }
        @media (min-width: 1100px) {
            .journal-cards-grid { grid-template-columns:repeat(3, minmax(0, 1fr)); }
        }
        .journal-cards-item {
            display:block;
            background:#fff;
            border:1px solid #e5e7eb;
            border-radius:16px;
            padding:18px;
            text-decoration:none;
            color:#000435;
            font-weight:700;
            min-height:72px;
            box-shadow:0 8px 20px rgba(0,4,53,0.08);
        }
        .journal-cards-meta {
            display:block;
            margin-top:8px;
            color:#4b5563;
            font-size:13px;
            font-weight:500;
        }
        .journal-cards-heading {
            color:#000435;
            font-size:22px;
            font-weight:700;
            margin:0 0 14px;
        }
    </style>
    <div class="journal-cards-shell">
        @if($journalHeading !== '')
            <h2 class="text-xl font-semibold text-[#000435] mb-4">{{ $journalHeading }}</h2>
        @endif
        @if($journalIntro !== '')
            <div class="mb-4 text-gray-600">{!! function_exists('render_cms_html') ? render_cms_html($journalIntro) : e($journalIntro) !!}</div>
        @endif
        @if($showMain)
            <h3 class="journal-cards-heading">Main Category</h3>
            <div class="journal-cards-grid">
                @forelse($journalDisciplines as $journalDiscipline)
                    <a href="{{ route('journal.journals', array_merge($cardQuery, ['discipline_id' => $journalDiscipline->id])) }}" class="journal-cards-item">
                        {{ $journalDiscipline->name }}
                        <span class="journal-cards-meta">Filter articles in this main category</span>
                    </a>
                @empty
                    <p class="text-gray-500">Main categories will appear here.</p>
                @endforelse
            </div>
        @endif
        @if($showSubjects)
            <h3 class="journal-cards-heading">Subjects</h3>
            <div class="journal-cards-grid">
                @forelse($journalSubjects as $journalSubject)
                    <a href="{{ route('journal.journals', array_merge($cardQuery, array_filter(['discipline_id' => $journalSubject->discipline_id ?: $filterDisciplineId, 'subject_id' => $journalSubject->id]))) }}" class="journal-cards-item">
                        {{ $journalSubject->name }}
                        <span class="journal-cards-meta">{{ optional($journalSubject->discipline)->name ?: 'Main category' }}</span>
                    </a>
                @empty
                    <p class="text-gray-500">Subjects will appear here.</p>
                @endforelse
            </div>
        @endif
        @if($showSubSubjects)
            <h3 class="journal-cards-heading">Sub Subjects</h3>
            <div class="journal-cards-grid">
                @if(empty($filterSubjectId) && $cardList === 'all')
                    <p class="text-gray-500">Select a subject to see its sub-subjects.</p>
                @else
                    @forelse($journalSubSubjects as $journalSubSubject)
                        <a href="{{ route('journal.journals', array_merge($cardQuery, array_filter(['discipline_id' => $filterDisciplineId ?: optional($journalSubSubject->subject)->discipline_id, 'subject_id' => $journalSubSubject->subject_id, 'sub_subject_id' => $journalSubSubject->id]))) }}" class="journal-cards-item">
                            {{ $journalSubSubject->name }}
                            <span class="journal-cards-meta">{{ optional($journalSubSubject->subject)->name ?: 'Subject' }}</span>
                        </a>
                    @empty
                        <p class="text-gray-500">Sub-subjects will appear here.</p>
                    @endforelse
                @endif
            </div>
        @endif
    </div>
@endif
