<?php

namespace App\Services;

use App\Models\JournalResearchMethodology;
use App\Models\JournalResearchMethodologyGroup;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JournalMethodologyImportService
{
    public function importOnce(): void
    {
        $path = database_path('data/berkeley-journal-methodologies.php');
        if (! is_file($path)) {
            return;
        }

        $payload = require $path;
        $importKey = (string) ($payload['import_key'] ?? '');
        if ($importKey === '' || empty($payload['groups']) || empty($payload['methodologies'])) {
            return;
        }

        if (! Schema::hasTable('journal_taxonomy_imports')) {
            app(JournalTaxonomyImportService::class)->importOnce();
        }
        if (! Schema::hasTable('journal_taxonomy_imports')) {
            try {
                Schema::create('journal_taxonomy_imports', function (Blueprint $table) {
                    $table->id();
                    $table->string('import_key', 120)->unique();
                    $table->timestamps();
                });
            } catch (\Throwable $e) {
                return;
            }
        }

        if (DB::table('journal_taxonomy_imports')->where('import_key', $importKey)->exists()) {
            return;
        }

        JournalResearchMethodologyGroup::ensureTable();
        JournalResearchMethodology::ensureTable();

        try {
            DB::transaction(function () use ($payload, $importKey) {
                DB::table('journal_taxonomy_imports')->insert([
                    'import_key' => $importKey,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->replaceMethodologies($payload);
            });
        } catch (\Throwable $e) {
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function replaceMethodologies(array $payload): void
    {
        if (Schema::hasTable('journal_research_methodologies')) {
            DB::table('journal_research_methodologies')->delete();
        }
        if (Schema::hasTable('journal_research_methodology_groups')) {
            DB::table('journal_research_methodology_groups')->delete();
        }

        $now = now();
        $groupIds = [];
        $usedGroupSlugs = [];
        foreach (array_values($payload['groups']) as $index => $groupName) {
            $name = trim((string) $groupName);
            if ($name === '') {
                continue;
            }
            $id = DB::table('journal_research_methodology_groups')->insertGetId([
                'name' => $name,
                'slug' => $this->uniqueSlug($name, 'methodology-group', $usedGroupSlugs),
                'is_active' => 1,
                'sort_order' => ($index + 1) * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $groupIds[$name] = $id;
        }

        $usedMethodSlugs = [];
        $hasGroupId = Schema::hasColumn('journal_research_methodologies', 'group_id');
        foreach (array_values($payload['methodologies']) as $index => $method) {
            $name = trim((string) ($method['name'] ?? ''));
            $groupName = trim((string) ($method['group'] ?? ''));
            if ($name === '' || empty($groupIds[$groupName])) {
                continue;
            }
            $row = [
                'name' => $name,
                'slug' => $this->uniqueSlug($name, 'methodology', $usedMethodSlugs),
                'is_active' => 1,
                'sort_order' => ($index + 1) * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($hasGroupId) {
                $row['group_id'] = $groupIds[$groupName];
            }
            if (Schema::hasColumn('journal_research_methodologies', 'manuscript_type_ids')) {
                $row['manuscript_type_ids'] = json_encode([]);
            }
            DB::table('journal_research_methodologies')->insert($row);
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
}
