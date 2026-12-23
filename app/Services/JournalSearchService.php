<?php

namespace App\Services;

use App\Models\JournalManuscript;
use App\Models\JournalSubject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class JournalSearchService
{
    /**
     * @return array<string, mixed>
     */
    public function results(Request $request): array
    {
        JournalSubject::ensureTable();
        JournalManuscript::ensureTable();

        $q = trim((string) $request->query('q', ''));
        $subjectId = $request->query('subject_id');
        $doi = trim((string) $request->query('doi', ''));
        $from = $request->query('from');
        $to = $request->query('to');
        $sort = trim((string) $request->query('sort', 'date'));
        if (! in_array($sort, ['date', 'title', 'name'], true)) {
            $sort = 'date';
        }

        $subjects = JournalSubject::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $journals = $this->publicJournals($q, $subjectId, $doi, $from, $to, $sort);
        $articles = $this->publicArticles($q, $subjectId, $doi, $from, $to, $sort);

        return [
            'q' => $q,
            'subjectId' => $subjectId,
            'doi' => $doi,
            'from' => $from,
            'to' => $to,
            'sort' => $sort,
            'subjects' => $subjects,
            'journals' => $journals,
            'articles' => $articles,
        ];
    }

    private function publicJournals(string $q, mixed $subjectId, string $doi, mixed $from, mixed $to, string $sort): Collection
    {
        if ($doi !== '' || $from || $to) {
            return collect();
        }

        $query = JournalSubject::query()->where('is_active', true);

        if ($subjectId) {
            $query->where('id', (int) $subjectId);
        }
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', '%' . $q . '%')
                    ->orWhere('description', 'like', '%' . $q . '%');
            });
        }

        $journals = $query->get();
        $stats = $this->journalStats($journals->pluck('id')->all());

        $journals = $journals->map(function (JournalSubject $journal) use ($stats) {
            $row = $stats[$journal->id] ?? ['count' => 0, 'latest' => null];
            $journal->published_count = (int) $row['count'];
            $journal->latest_published_at = $row['latest'];

            return $journal;
        });

        if ($sort === 'title' || $sort === 'name') {
            return $journals->sortBy(fn ($journal) => mb_strtolower((string) $journal->name), SORT_NATURAL)->values();
        }

        return $journals->sortByDesc(function ($journal) {
            return optional($journal->latest_published_at)->timestamp ?? 0;
        })->values();
    }

    private function publicArticles(string $q, mixed $subjectId, string $doi, mixed $from, mixed $to, string $sort): LengthAwarePaginator
    {
        $query = JournalManuscript::query()
            ->with(['subject', 'author'])
            ->where('status', 'published')
            ->where(function ($w) {
                $w->whereNull('subject_id')
                    ->orWhereHas('subject', fn ($subject) => $subject->where('is_active', true));
            });

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('title', 'like', '%' . $q . '%')
                    ->orWhere('abstract', 'like', '%' . $q . '%')
                    ->orWhere('keywords', 'like', '%' . $q . '%')
                    ->orWhere('corresponding_author_name', 'like', '%' . $q . '%');
            });
        }
        if ($subjectId) {
            $query->where('subject_id', (int) $subjectId);
        }
        if ($doi !== '') {
            $query->where('doi', 'like', '%' . $doi . '%');
        }
        if ($from) {
            $query->whereDate('published_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('published_at', '<=', $to);
        }

        if ($sort === 'title') {
            $query->orderBy('title')->orderByDesc('id');
        } else {
            $query->orderByDesc('published_at')->orderByDesc('id');
        }

        return $query->paginate(10)->withQueryString();
    }

    /**
     * @param  list<int>  $subjectIds
     * @return array<int, array{count: int, latest: mixed}>
     */
    private function journalStats(array $subjectIds): array
    {
        if ($subjectIds === []) {
            return [];
        }

        $rows = JournalManuscript::query()
            ->selectRaw('subject_id, COUNT(*) as published_count, MAX(published_at) as latest_published_at')
            ->where('status', 'published')
            ->whereIn('subject_id', $subjectIds)
            ->groupBy('subject_id')
            ->get();

        $stats = [];
        foreach ($rows as $row) {
            $stats[(int) $row->subject_id] = [
                'count' => (int) $row->published_count,
                'latest' => $row->latest_published_at ? \Illuminate\Support\Carbon::parse($row->latest_published_at) : null,
            ];
        }

        return $stats;
    }
}
