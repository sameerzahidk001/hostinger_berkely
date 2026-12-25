<?php

namespace App\Services;

use App\Models\JournalDiscipline;
use App\Models\JournalSubject;
use App\Models\JournalSubSubject;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JournalTaxonomyImportService
{
    public function importOnce(): void
    {
        $path = database_path('data/berkeley-journal-taxonomy.php');
        if (! is_file($path)) {
            return;
        }

        $payload = require $path;
        $importKey = (string) ($payload['import_key'] ?? '');
        if ($importKey === '' || empty($payload['categories']) || empty($payload['subjects'])) {
            return;
        }

        if (! $this->ensureMarkerTable()) {
            return;
        }

        JournalDiscipline::ensureTable();
        JournalSubject::ensureTable();
        JournalSubSubject::ensureTable();

        if (! DB::table('journal_taxonomy_imports')->where('import_key', $importKey)->exists()) {
            try {
                DB::transaction(function () use ($payload, $importKey) {
                    DB::table('journal_taxonomy_imports')->insert([
                        'import_key' => $importKey,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $this->replaceTaxonomy($payload);
                });
            } catch (\Throwable $e) {
            }
        }

        $this->repairSubjectSlugsOnce($importKey . '-slug-repair');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function replaceTaxonomy(array $payload): void
    {
        $oldSubjects = Schema::hasTable('journal_subjects')
            ? DB::table('journal_subjects')->get(['id', 'name', 'slug', 'access_mode'])
            : collect();
        $oldSubjectByName = [];
        foreach ($oldSubjects as $row) {
            $oldSubjectByName[$this->normalize((string) $row->name)] = $row;
        }

        $oldManuscripts = [];
        if (Schema::hasTable('journal_manuscripts')) {
            $columns = ['id', 'subject_id'];
            if (Schema::hasColumn('journal_manuscripts', 'discipline_id')) {
                $columns[] = 'discipline_id';
            }
            if (Schema::hasColumn('journal_manuscripts', 'sub_subject_id')) {
                $columns[] = 'sub_subject_id';
            }
            if (Schema::hasColumn('journal_manuscripts', 'sub_subject_ids')) {
                $columns[] = 'sub_subject_ids';
            }
            $oldManuscripts = DB::table('journal_manuscripts')->get($columns);
        }

        if (Schema::hasTable('journal_sub_subjects')) {
            DB::table('journal_sub_subjects')->delete();
        }
        if (Schema::hasTable('journal_subjects')) {
            DB::table('journal_subjects')->delete();
        }
        if (Schema::hasTable('journal_disciplines')) {
            DB::table('journal_disciplines')->delete();
        }

        $now = now();
        $usedDisciplineSlugs = [];
        $categoryIds = [];
        foreach (array_values($payload['categories']) as $index => $category) {
            $name = trim((string) ($category['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $id = DB::table('journal_disciplines')->insertGetId([
                'name' => $name,
                'slug' => $this->uniqueSlug($name, 'discipline', $usedDisciplineSlugs),
                'description' => null,
                'is_active' => 1,
                'sort_order' => ($index + 1) * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $categoryIds[(string) ($category['code'] ?? '')] = $id;
        }

        $usedSubjectSlugs = [];
        $subjectIds = [];
        $newSubjectByName = [];
        $hasAccessMode = Schema::hasColumn('journal_subjects', 'access_mode');
        $hasDisciplineId = Schema::hasColumn('journal_subjects', 'discipline_id');
        foreach (array_values($payload['subjects']) as $index => $subject) {
            $name = trim((string) ($subject['name'] ?? ''));
            $categoryCode = (string) ($subject['category_code'] ?? '');
            if ($name === '' || empty($categoryIds[$categoryCode])) {
                continue;
            }
            $old = $oldSubjectByName[$this->normalize($name)] ?? null;
            $expectedSlug = Str::slug($name) ?: 'subject';
            $slug = $old && (string) $old->slug === $expectedSlug && ! isset($usedSubjectSlugs[$old->slug])
                ? (string) $old->slug
                : $this->uniqueSlug($name, 'subject', $usedSubjectSlugs);
            $usedSubjectSlugs[$slug] = true;

            $row = [
                'name' => $name,
                'slug' => $slug,
                'description' => null,
                'is_active' => 1,
                'sort_order' => ($index + 1) * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($hasDisciplineId) {
                $row['discipline_id'] = $categoryIds[$categoryCode];
            }
            if ($hasAccessMode) {
                $row['access_mode'] = $old && ! empty($old->access_mode) ? $old->access_mode : 'open';
            }
            $id = DB::table('journal_subjects')->insertGetId($row);
            $subjectIds[(string) ($subject['code'] ?? '')] = $id;
            $newSubjectByName[$this->normalize($name)] = [
                'id' => $id,
                'discipline_id' => $categoryIds[$categoryCode],
            ];
        }

        $usedSubSlugs = [];
        $subRows = [];
        foreach (array_values($payload['sub_subjects'] ?? []) as $index => $sub) {
            $name = trim((string) ($sub['name'] ?? ''));
            $subjectCode = (string) ($sub['subject_code'] ?? '');
            if ($name === '' || empty($subjectIds[$subjectCode])) {
                continue;
            }
            $subRows[] = [
                'name' => $name,
                'slug' => $this->uniqueSlug($name, 'sub-subject', $usedSubSlugs),
                'subject_id' => $subjectIds[$subjectCode],
                'is_active' => 1,
                'sort_order' => ($index + 1) * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (count($subRows) >= 100) {
                DB::table('journal_sub_subjects')->insert($subRows);
                $subRows = [];
            }
        }
        if ($subRows !== []) {
            DB::table('journal_sub_subjects')->insert($subRows);
        }

        $this->remapManuscripts($oldSubjects, $oldManuscripts, $newSubjectByName);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, object>  $oldSubjects
     * @param  \Illuminate\Support\Collection<int, object>|array<int, object>  $oldManuscripts
     * @param  array<string, array{id:int, discipline_id:int}>  $newSubjectByName
     */
    private function remapManuscripts($oldSubjects, $oldManuscripts, array $newSubjectByName): void
    {
        if (! Schema::hasTable('journal_manuscripts') || $oldManuscripts === []) {
            return;
        }

        $oldNameById = [];
        foreach ($oldSubjects as $row) {
            $oldNameById[(int) $row->id] = $this->normalize((string) $row->name);
        }

        foreach ($oldManuscripts as $manuscript) {
            $oldSubjectId = (int) ($manuscript->subject_id ?? 0);
            $mapped = null;
            if ($oldSubjectId && isset($oldNameById[$oldSubjectId])) {
                $mapped = $newSubjectByName[$oldNameById[$oldSubjectId]] ?? null;
            }

            $update = [
                'subject_id' => $mapped['id'] ?? null,
            ];
            if (Schema::hasColumn('journal_manuscripts', 'discipline_id')) {
                $update['discipline_id'] = $mapped['discipline_id'] ?? null;
            }
            if (Schema::hasColumn('journal_manuscripts', 'sub_subject_id')) {
                $update['sub_subject_id'] = null;
            }
            if (Schema::hasColumn('journal_manuscripts', 'sub_subject_ids')) {
                $update['sub_subject_ids'] = null;
            }
            DB::table('journal_manuscripts')->where('id', $manuscript->id)->update($update);
        }
    }

    private function repairSubjectSlugsOnce(string $repairKey): void
    {
        if (! Schema::hasTable('journal_subjects') || ! $this->ensureMarkerTable()) {
            return;
        }
        if (DB::table('journal_taxonomy_imports')->where('import_key', $repairKey)->exists()) {
            return;
        }

        try {
            $rows = DB::table('journal_subjects')->orderBy('id')->get(['id', 'name', 'slug']);
            $used = [];
            foreach ($rows as $row) {
                $slug = trim((string) $row->slug);
                if ($slug !== '') {
                    $used[$slug] = true;
                }
            }
            foreach ($rows as $row) {
                $name = trim((string) $row->name);
                $expected = Str::slug($name) ?: 'subject';
                $current = trim((string) $row->slug);
                if ($name === '' || $current === $expected) {
                    continue;
                }
                unset($used[$current]);
                $slug = $expected;
                $i = 2;
                while (isset($used[$slug])) {
                    $slug = $expected . '-' . $i++;
                }
                DB::table('journal_subjects')->where('id', $row->id)->update([
                    'slug' => $slug,
                    'updated_at' => now(),
                ]);
                $used[$slug] = true;
            }
            DB::table('journal_taxonomy_imports')->insert([
                'import_key' => $repairKey,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
        }
    }

    private function ensureMarkerTable(): bool
    {
        try {
            if (! Schema::hasTable('journal_taxonomy_imports')) {
                Schema::create('journal_taxonomy_imports', function (Blueprint $table) {
                    $table->id();
                    $table->string('import_key', 120)->unique();
                    $table->timestamps();
                });
            }

            return Schema::hasTable('journal_taxonomy_imports');
        } catch (\Throwable $e) {
            return Schema::hasTable('journal_taxonomy_imports');
        }
    }

    /**
     * @param  array<string, bool>  $used
     */
    private function uniqueSlug(string $name, string $fallback, array &$used): string
    {
        $base = Str::slug($name) ?: $fallback;
        $slug = $base;
        $i = 2;
        while (isset($used[$slug])) {
            $slug = $base . '-' . $i++;
        }
        $used[$slug] = true;

        return $slug;
    }

    private function normalize(string $name): string
    {
        return Str::lower(trim(preg_replace('/\s+/', ' ', $name) ?? $name));
    }
}
