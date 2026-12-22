<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\DynamicLabels;
use App\Models\MediaAsset;
use App\Models\User;
use App\Models\PageSection;
use App\Models\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        try {
            app(\App\Services\LibraryCompressReplaceService::class)->run(3);
        } catch (\Throwable $e) {
            // Media list still loads if a replace pass is incomplete.
        }
        try {
            // Tiny background bite only — long compress runs cause Hostinger 504s.
            app(\App\Services\OversizedImageCompressService::class)->run(4, 4);
        } catch (\Throwable $e) {
            // Listing still works if GD/compress is unavailable.
        }
        MediaAsset::ensureTable();

        $search = trim((string) $request->input('search', ''));
        $source = strtolower(trim((string) $request->input('source', 'all')));
        if (! in_array($source, ['all', 'public', 'admin', 'pages', 'courses'], true)) {
            $source = 'all';
        }
        $unusedOnly = $request->boolean('unused');
        $perPage = 30;
        $page = max(1, (int) $request->input('page', 1));
        $sort = strtolower(trim((string) $request->input('sort', 'uploaded')));
        if (! in_array($sort, ['uploaded', 'name', 'size', 'alt', 'title', 'caption', 'description'], true)) {
            $sort = 'uploaded';
        }
        $dir = strtolower(trim((string) $request->input('dir', 'desc'))) === 'asc' ? 'asc' : 'desc';

        $files = $this->collapseDuplicateImages($this->cachedImageFiles());
        // Drop files Media already deleted (deploy/persistent restore must not resurrect them).
        $files = array_values(array_filter($files, function ($file) {
            foreach (($file['variants'] ?? [$file]) as $variant) {
                $rel = MediaAsset::normalizePath((string) ($variant['rel'] ?? ''));
                if ($rel === '') {
                    continue;
                }
                if (function_exists('is_media_deleted_path') && is_media_deleted_path($rel)) {
                    if (function_exists('forget_public_upload')) {
                        forget_public_upload($rel);
                    }
                    return false;
                }
            }

            return true;
        }));
        $publicCount = 0;
        $adminCount = 0;
        $pageCount = 0;
        $courseCount = 0;
        foreach ($files as $file) {
            $vis = MediaAsset::visibility($file['rel'] ?? '');
            if ($vis === 'admin') {
                $adminCount++;
            } else {
                $publicCount++;
            }
            $kind = MediaAsset::contentSource($file['rel'] ?? '');
            if ($kind === 'courses') {
                $courseCount++;
            } elseif ($kind === 'pages') {
                $pageCount++;
            }
        }
        if ($source === 'public') {
            $files = array_values(array_filter($files, function ($file) {
                return MediaAsset::visibility($file['rel'] ?? '') === 'public';
            }));
        } elseif ($source === 'admin') {
            $files = array_values(array_filter($files, function ($file) {
                return MediaAsset::visibility($file['rel'] ?? '') === 'admin';
            }));
        } elseif ($source === 'pages' || $source === 'courses') {
            $files = array_values(array_filter($files, function ($file) use ($source) {
                return MediaAsset::contentSource($file['rel'] ?? '') === $source;
            }));
        }
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $files = array_values(array_filter($files, function ($file) use ($needle) {
                foreach (($file['variants'] ?? [$file]) as $variant) {
                    $hay = mb_strtolower(($variant['rel'] ?? '') . ' ' . ($variant['name'] ?? ''));
                    if (str_contains($hay, $needle)) {
                        return true;
                    }
                }

                return false;
            }));
        }

        // Prefer stable DB upload times (filemtime changes when compress/deploy restores files).
        $files = $this->attachStableUploadTimes($files);

        // Same order on every tab. Meta sorts use media_assets so Alt/Title/etc work library-wide.
        $metaSortMap = [];
        if (in_array($sort, ['alt', 'title', 'caption', 'description'], true) && MediaAsset::ensureTable()) {
            $paths = [];
            foreach ($files as $file) {
                foreach (($file['variants'] ?? [$file]) as $variant) {
                    $n = MediaAsset::normalizePath((string) ($variant['rel'] ?? ''));
                    if ($n !== '') {
                        $paths[] = $n;
                    }
                }
            }
            $paths = array_values(array_unique($paths));
            foreach (array_chunk($paths, 500) as $chunk) {
                foreach (MediaAsset::query()->whereIn('path', $chunk)->get(['path', 'alt', 'title', 'caption', 'description']) as $row) {
                    $metaSortMap[strtolower((string) $row->path)] = [
                        'alt' => trim((string) ($row->alt ?? '')),
                        'title' => trim((string) ($row->title ?? '')),
                        'caption' => trim((string) ($row->caption ?? '')),
                        'description' => trim((string) ($row->description ?? '')),
                    ];
                }
            }
        }

        usort($files, function ($a, $b) use ($sort, $dir, $metaSortMap) {
            $ta = (int) ($a['uploaded_at'] ?? $a['mtime'] ?? 0);
            $tb = (int) ($b['uploaded_at'] ?? $b['mtime'] ?? 0);
            $na = mb_strtolower((string) ($a['name'] ?? ''));
            $nb = mb_strtolower((string) ($b['name'] ?? ''));
            $sa = (int) ($a['size'] ?? 0);
            $sb = (int) ($b['size'] ?? 0);

            if ($sort === 'name') {
                $cmp = $na <=> $nb;
            } elseif ($sort === 'size') {
                $cmp = $sa <=> $sb;
            } elseif (in_array($sort, ['alt', 'title', 'caption', 'description'], true)) {
                $va = '';
                $vb = '';
                foreach (($a['variants'] ?? [$a]) as $variant) {
                    $key = strtolower(MediaAsset::normalizePath((string) ($variant['rel'] ?? '')));
                    $candidate = (string) (($metaSortMap[$key] ?? [])[$sort] ?? '');
                    if ($candidate !== '') {
                        $va = mb_strtolower($candidate);
                        break;
                    }
                }
                foreach (($b['variants'] ?? [$b]) as $variant) {
                    $key = strtolower(MediaAsset::normalizePath((string) ($variant['rel'] ?? '')));
                    $candidate = (string) (($metaSortMap[$key] ?? [])[$sort] ?? '');
                    if ($candidate !== '') {
                        $vb = mb_strtolower($candidate);
                        break;
                    }
                }
                // Empty meta sorts last in both directions so filled rows stay useful.
                if ($va === '' && $vb !== '') {
                    $cmp = 1;
                } elseif ($va !== '' && $vb === '') {
                    $cmp = -1;
                } else {
                    $cmp = $va <=> $vb;
                }
            } else {
                $cmp = $ta <=> $tb;
            }

            if ($cmp === 0) {
                $cmp = $ta <=> $tb;
            }
            if ($cmp === 0) {
                $cmp = $na <=> $nb;
            }

            return $dir === 'asc' ? $cmp : -$cmp;
        });

        // Full-library unused scans time out (2000+ files × content LIKE). Only run
        // them for a filename search that already narrowed the set.
        $unusedSkipped = null;
        if ($unusedOnly) {
            if ($search === '' || count($files) > 40) {
                $unusedOnly = false;
                $unusedSkipped = 'Unused only was skipped so this page can load. Search a filename (40 matches or fewer), then tick Unused only again.';
            } elseif ($this->capDbStatement(8)) {
                try {
                    $files = $this->filterUnusedGroups($files);
                } catch (\Throwable $e) {
                    $unusedOnly = false;
                    $unusedSkipped = 'Unused check timed out. Narrow the filename search and try again.';
                } finally {
                    $this->clearDbStatementCap();
                }
            } else {
                $unusedOnly = false;
                $unusedSkipped = 'Unused only was skipped so this page can load. Search a filename, then tick Unused only again.';
            }
        }

        $total = count($files);
        $lastPage = max(1, (int) ceil(($total ?: 1) / $perPage));
        if ($page > $lastPage) {
            $page = $lastPage;
        }
        $slice = array_slice($files, ($page - 1) * $perPage, $perPage);
        $lookup = [];
        foreach ($slice as $file) {
            foreach (($file['variants'] ?? [$file]) as $variant) {
                $lookup[] = $variant;
            }
        }
        $metaByPath = $this->metaIndex(array_column($lookup, 'rel'));
        // Page/course alt text lives on the CMS record; restore into Media when media_assets is empty.
        $linkedMeta = [];
        if ($lookup !== [] && $this->capDbStatement(8)) {
            try {
                $linkedMeta = $this->linkedMetaIndex($lookup);
            } catch (\Throwable $e) {
                $linkedMeta = [];
            } finally {
                $this->clearDbStatementCap();
            }
        }

        $rows = [];
        foreach ($slice as $file) {
            $rel = str_replace('\\', '/', $file['rel']);
            $variants = $file['variants'] ?? [$file];
            $meta = [];
            $also = [];
            foreach ($variants as $variant) {
                $vRel = strtolower(str_replace('\\', '/', (string) ($variant['rel'] ?? '')));
                $stored = $metaByPath[$vRel] ?? [];
                $linked = $linkedMeta[$vRel] ?? [];
                $meta = MediaAsset::mergeDisplayMeta($meta === [] ? $stored : $meta, $stored);
                $meta = MediaAsset::mergeDisplayMeta($meta, $linked);
                if (strcasecmp((string) ($variant['name'] ?? ''), (string) ($file['name'] ?? '')) !== 0) {
                    $also[] = $variant['name'];
                }
            }
            // Soft-backfill empty Media library fields from the linked page/course alt.
            if ($meta !== [] && MediaAsset::ensureTable()) {
                $fill = [];
                foreach (['alt', 'title', 'caption', 'description'] as $field) {
                    $have = false;
                    foreach ($variants as $variant) {
                        $vRel = strtolower(str_replace('\\', '/', (string) ($variant['rel'] ?? '')));
                        if (trim((string) (($metaByPath[$vRel] ?? [])[$field] ?? '')) !== '') {
                            $have = true;
                            break;
                        }
                    }
                    if (! $have && trim((string) ($meta[$field] ?? '')) !== '') {
                        $fill[$field] = $meta[$field];
                    }
                }
                if ($fill !== []) {
                    foreach ($variants as $variant) {
                        $vRel = MediaAsset::normalizePath((string) ($variant['rel'] ?? ''));
                        if ($vRel !== '') {
                            MediaAsset::upsertForPath($vRel, $fill);
                        }
                    }
                }
            }
            $bytes = (int) ($file['size'] ?? 0);
            $mtime = (int) ($file['uploaded_at'] ?? 0);
            if ($mtime <= 0) {
                $mtime = (int) ($file['mtime'] ?? 0);
                foreach ($variants as $variant) {
                    $vm = (int) ($variant['mtime'] ?? 0);
                    if ($vm > 0 && ($mtime <= 0 || $vm < $mtime)) {
                        $mtime = $vm;
                    }
                }
            }
            $uploaded = $mtime > 0 ? Carbon::createFromTimestamp($mtime, config('app.timezone')) : null;
            $rows[] = [
                'rel' => $rel,
                'url' => asset($rel),
                'name' => $file['name'],
                'mtime' => $mtime,
                'uploaded_date' => $uploaded ? $uploaded->format('d M Y') : '—',
                'uploaded_time' => $uploaded ? $uploaded->format('H:i') : '',
                'size' => $bytes,
                'valid' => $bytes >= 24,
                'width' => 0,
                'height' => 0,
                'links' => [],
                'links_known' => false,
                'variant_rels' => array_values(array_unique(array_filter(array_map(static function ($variant) {
                    return str_replace('\\', '/', (string) ($variant['rel'] ?? ''));
                }, $variants)))),
                'also_on_disk' => implode(', ', $also),
                'source' => MediaAsset::contentSource($rel),
                'visibility' => MediaAsset::visibility($rel),
                'alt' => $meta['alt'] ?? null,
                'title' => $meta['title'] ?? null,
                'caption' => $meta['caption'] ?? null,
                'description' => $meta['description'] ?? null,
            ];
        }

        $pager = new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => collect($request->query())->except('page')->all(),
            ]
        );

        return view('admin.media.index', [
            'rows' => $pager,
            'search' => $search,
            'source' => $source,
            'mediaSource' => $source,
            'sort' => $sort,
            'dir' => $dir,
            'rowsTotal' => $total,
            'publicImageCount' => $publicCount,
            'adminImageCount' => $adminCount,
            'pageImageCount' => $pageCount,
            'courseImageCount' => $courseCount,
            'unusedOnly' => $unusedOnly,
            'unusedSkipped' => $unusedSkipped,
            'mediaLinksUrl' => route('admin.media.links'),
        ]);
    }

    public function links(Request $request)
    {
        @set_time_limit(20);
        $rels = $request->input('rel', []);
        if (! is_array($rels)) {
            $rels = [$rels];
        }
        $files = [];
        foreach (array_slice($rels, 0, 8) as $rel) {
            $n = MediaAsset::normalizePath((string) $rel);
            if ($n === '' || str_contains($n, '..')) {
                continue;
            }
            $root = strtolower(explode('/', $n)[0] ?? '');
            if (! in_array($root, ['images', 'uploads'], true)) {
                if (str_contains($n, '/')) {
                    continue;
                }
                $n = 'images/library/' . $n;
            }
            $files[] = ['rel' => $n, 'name' => basename($n)];
        }

        $usages = ['by_path' => [], 'by_name' => []];
        if ($files !== []) {
            try {
                $usages = $this->usageIndexLite($files);
            } catch (\Throwable $e) {
                $usages = ['by_path' => [], 'by_name' => []];
            }
        }

        return response()->json([
            'usages' => $usages,
            'complete' => true,
        ]);
    }

    public function upload(Request $request)
    {
        MediaAsset::ensureTable();

        $metaMax = $this->clampSeoImageMeta($request);

        $request->validate([
            'image' => lms_image_upload_rule('required'),
            'alt' => 'nullable|string|max:' . $metaMax['alt'],
            'title' => 'nullable|string|max:' . $metaMax['title'],
            'caption' => 'nullable|string|max:' . $metaMax['caption'],
            'description' => 'nullable|string|max:' . $metaMax['description'],
        ], [
            'image.required' => 'Choose an image to upload.',
            'image.mimes' => 'Allowed types: JPG, PNG, GIF, WebP, SVG.',
            'image.max' => 'Image must be ' . lms_image_upload_max_kb() . ' KB or smaller.',
        ]);

        $file = $request->file('image');
        $original = pathinfo((string) $file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $safe = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $original) ?: 'image';
        $safe = trim($safe, '-') ?: 'image';
        $fileName = strtolower($safe) . '-' . substr(uniqid('', true), -8) . '.' . $ext;

        $destDir = public_path('images/library');
        if (! File::isDirectory($destDir)) {
            File::makeDirectory($destDir, 0755, true);
        }

        if (function_exists('public_upload_move')) {
            public_upload_move($file, $destDir, $fileName);
        } else {
            $file->move($destDir, $fileName);
            if (function_exists('persist_moved_upload')) {
                persist_moved_upload($destDir, $fileName);
            }
        }

        try {
            app(\App\Services\ImageOptimizationService::class)->optimizeExistingPath($destDir . DIRECTORY_SEPARATOR . $fileName);
        } catch (\Throwable $e) {
            // Upload still succeeds if optimize fails.
        }
        if (function_exists('persist_moved_upload')) {
            persist_moved_upload($destDir, $fileName);
        }

        $rel = 'images/library/' . $fileName;
        $this->forgetImageCache();
        MediaAsset::upsertForPath($rel, [
            'alt' => $request->input('alt'),
            'title' => $request->input('title'),
            'caption' => $request->input('caption'),
            'description' => $request->input('description'),
            'uploaded_at' => now(),
        ]);

        $url = asset($rel);

        return redirect()
            ->route('admin.media.index', ['search' => $fileName])
            ->with('success', 'Image uploaded. Full URL ready to copy.')
            ->with('uploaded_url', $url);
    }

    public function updateMeta(Request $request)
    {
        MediaAsset::ensureTable();

        $metaMax = $this->clampSeoImageMeta($request);

        $request->validate([
            'path' => 'required|string|max:500',
            'filename' => 'nullable|string|max:255',
            'alt' => 'nullable|string|max:' . $metaMax['alt'],
            'title' => 'nullable|string|max:' . $metaMax['title'],
            'caption' => 'nullable|string|max:' . $metaMax['caption'],
            'description' => 'nullable|string|max:' . $metaMax['description'],
            'sync_linked' => 'nullable|boolean',
        ]);

        $rel = MediaAsset::normalizePath($request->input('path'));
        if ($rel === '' || str_contains($rel, '..')) {
            return back()->with('fail', 'Invalid image path.');
        }

        $root = strtolower(explode('/', $rel)[0] ?? '');
        if (! in_array($root, ['images', 'uploads'], true)) {
            return back()->with('fail', 'Only images under images/ or uploads/ can be updated.');
        }

        $full = $this->mediaDiskPath($rel);
        if (! File::exists($full) || ! File::isFile($full)) {
            return back()->with('fail', 'File not found.');
        }

        $renamed = false;
        $oldRel = $rel;
        $filenameInput = trim((string) $request->input('filename', ''));
        if ($filenameInput !== '') {
            $renameResult = $this->renameMediaFile($rel, $filenameInput);
            if (isset($renameResult['error'])) {
                return back()->with('fail', $renameResult['error']);
            }
            if (! empty($renameResult['rel']) && $renameResult['rel'] !== $rel) {
                $rel = $renameResult['rel'];
                $renamed = true;
                $this->forgetImageCache();
            }
        }

        $alt = trim((string) $request->input('alt', ''));
        $title = trim((string) $request->input('title', ''));
        $caption = trim((string) $request->input('caption', ''));
        $description = trim((string) $request->input('description', ''));

        if ($renamed && MediaAsset::ensureTable()) {
            MediaAsset::query()->where('path', MediaAsset::normalizePath($oldRel))->delete();
        }

        MediaAsset::upsertForPath($rel, [
            'alt' => $alt !== '' ? $alt : null,
            'title' => $title !== '' ? $title : null,
            'caption' => $caption !== '' ? $caption : null,
            'description' => $description !== '' ? $description : null,
        ]);

        $synced = 0;
        // Filename changes must always rewrite linked references or pages break.
        if ($renamed) {
            $synced += $this->rewritePathInLinked($oldRel, $rel);
        }
        $synced += $this->syncMetaToLinked($rel, $alt, $title, $caption, $description);

        $msg = 'Image metadata saved.';
        if ($renamed) {
            $msg = 'Filename updated and metadata saved.';
        }
        if ($synced > 0) {
            $msg .= ' Updated ' . $synced . ' linked page/course reference' . ($synced === 1 ? '' : 's') . '.';
        }

        return back()->with('success', $msg);
    }

    public function downloadImagesZip()
    {
        $root = public_path('images');
        if (! File::isDirectory($root)) {
            return back()->with('fail', 'Images folder not found.');
        }

        $tmp = storage_path('app/tmp');
        if (! File::isDirectory($tmp)) {
            File::makeDirectory($tmp, 0755, true);
        }

        $zipPath = $tmp . DIRECTORY_SEPARATOR . 'eduberkeley-images-' . date('Ymd-His') . '.zip';
        if (File::exists($zipPath)) {
            File::delete($zipPath);
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->with('fail', 'Could not create zip file.');
        }

        $rootNorm = rtrim(str_replace('\\', '/', $root), '/');
        foreach (File::allFiles($root) as $file) {
            $full = str_replace('\\', '/', $file->getPathname());
            $local = ltrim(substr($full, strlen($rootNorm)), '/');
            if ($local === '') {
                continue;
            }
            $zip->addFile($file->getPathname(), 'images/' . $local);
        }
        $zip->close();

        if (! File::exists($zipPath) || File::size($zipPath) < 32) {
            return back()->with('fail', 'Zip is empty or failed to build.');
        }

        return response()->download($zipPath, 'eduberkeley-images.zip')->deleteFileAfterSend(true);
    }

    public function downloadCourseImagesZip()
    {
        $tmp = storage_path('app/tmp');
        if (! File::isDirectory($tmp)) {
            File::makeDirectory($tmp, 0755, true);
        }

        $zipPath = $tmp . DIRECTORY_SEPARATOR . 'eduberkeley-course-images-' . date('Ymd-His') . '.zip';
        if (File::exists($zipPath)) {
            File::delete($zipPath);
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return back()->with('fail', 'Could not create zip file.');
        }

        $added = 0;
        $seen = [];
        foreach ([
            public_path('images/courses') => 'images/courses',
            public_path('admin/courses') => 'admin/courses',
        ] as $dir => $prefix) {
            if (! File::isDirectory($dir)) {
                continue;
            }
            $rootNorm = rtrim(str_replace('\\', '/', $dir), '/');
            foreach (File::allFiles($dir) as $file) {
                $ext = strtolower((string) $file->getExtension());
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true)) {
                    continue;
                }
                $full = str_replace('\\', '/', $file->getPathname());
                $local = ltrim(substr($full, strlen($rootNorm)), '/');
                if ($local === '') {
                    continue;
                }
                $entry = $prefix . '/' . $local;
                $key = strtolower($entry);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $zip->addFile($file->getPathname(), $entry);
                $added++;
            }
        }
        $zip->close();

        if ($added < 1 || ! File::exists($zipPath) || File::size($zipPath) < 32) {
            return back()->with('fail', 'No course images were found to download.');
        }

        return response()->download($zipPath, 'eduberkeley-course-images.zip')->deleteFileAfterSend(true);
    }

    /**
     * Token-gated JSON tick so oversized images can be compressed remotely
     * in short batches without the Media UI timing out.
     */
    public function compressTick(Request $request)
    {
        $token = (string) $request->query('token', '');
        // Disabled after image compress finished — set COMPRESS_TICK_TOKEN in .env to re-enable.
        $expected = (string) env('COMPRESS_TICK_TOKEN', '');
        if ($expected === '' || ! hash_equals($expected, $token)) {
            abort(404);
        }

        if ($request->boolean('reset')) {
            @unlink(storage_path('app/oversized-compress-state.json'));
        }

        if ($request->boolean('probe')) {
            $probe = [];
            foreach (['images/banners', 'images/library', 'images/profiles', 'images/courses', 'admin/courses'] as $dir) {
                $abs = public_path($dir);
                $n = 0;
                $over = 0;
                $sample = [];
                if (is_dir($abs)) {
                    foreach (scandir($abs) ?: [] as $name) {
                        if ($name === '.' || $name === '..') {
                            continue;
                        }
                        $full = $abs . DIRECTORY_SEPARATOR . $name;
                        if (! is_file($full)) {
                            continue;
                        }
                        $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
                        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                            continue;
                        }
                        $n++;
                        $sz = (int) (@filesize($full) ?: 0);
                        if ($sz > 200000) {
                            $over++;
                            if (count($sample) < 5) {
                                $sample[] = ['name' => $name, 'bytes' => $sz];
                            }
                        }
                    }
                }
                $probe[$dir] = [
                    'exists' => is_dir($abs),
                    'files' => $n,
                    'over_200kb' => $over,
                    'sample' => $sample,
                    'public_path' => $abs,
                ];
            }

            return response()->json($probe);
        }

        @set_time_limit(60);
        @ini_set('memory_limit', '512M');
        try {
            $only = (string) $request->query('only', '');
            // Clear soft-skips so JPEG-as-PNG leftovers get another pass.
            if ($request->boolean('retry') || $only !== '') {
                @unlink(storage_path('app/oversized-compress-state.json'));
            }
            $result = app(\App\Services\OversizedImageCompressService::class)->run(25, 15, $only);
            if (($result['compressed'] ?? 0) > 0) {
                $this->forgetImageCache();
            }
            // Flush only smaller/optimized bytes into persistent-uploads each batch
            // so the next Hostinger deploy cannot restore multi‑MB originals.
            if (($result['compressed'] ?? 0) > 0 && function_exists('persist_smaller_public_uploads')) {
                try {
                    persist_smaller_public_uploads();
                } catch (\Throwable $e) {
                    // ignore
                }
            }
            if (! empty($result['complete']) && function_exists('persist_public_uploads_tree')) {
                try {
                    persist_public_uploads_tree();
                } catch (\Throwable $e) {
                    // ignore
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $result = [
                'scanned' => 0,
                'compressed' => 0,
                'already_ok' => 0,
                'failed' => 1,
                'skipped' => 0,
                'remaining' => -1,
                'complete' => false,
                'error' => 'compress_exception',
            ];
        }

        return response()->json($result);
    }

    public function compressOversized(Request $request)
    {
        // Hostinger nginx 504s around ~60s — keep each click under ~20s.
        @set_time_limit(25);
        $pass = max(1, (int) $request->input('pass', 1));
        $result = app(\App\Services\OversizedImageCompressService::class)->run(12, 12);
        $compressed = (int) ($result['compressed'] ?? 0);
        $failed = (int) ($result['failed'] ?? 0);
        $remaining = (int) ($result['remaining'] ?? 0);
        $complete = ! empty($result['complete']);
        $this->forgetImageCache();

        if ($complete && $compressed === 0 && $failed === 0) {
            return redirect()
                ->route('admin.media.index')
                ->with('success', 'All library and course images are already under 200 KB.');
        }

        $msg = 'Pass ' . $pass . ': compressed ' . $compressed . ' image' . ($compressed === 1 ? '' : 's') . '.';
        if ($remaining > 0) {
            $msg .= ' ' . $remaining . ' left over 200 KB.';
        } elseif ($complete) {
            $msg .= ' Done — none left over 200 KB.';
        }
        if ($failed > 0) {
            $msg .= ' ' . $failed . ' skipped after retries.';
        }

        // Auto-continue for a while, then pause so the browser/tab stays stable.
        $autoContinue = $remaining > 0 && ! $complete && $pass < 40;
        if ($autoContinue) {
            $msg .= ' Continuing automatically…';
        } elseif ($remaining > 0) {
            $msg .= ' Click Compress again to continue.';
        }

        return redirect()
            ->route('admin.media.index')
            ->with('success', $msg)
            ->with('media_compress_continue', $autoContinue)
            ->with('media_compress_pass', $pass + 1);
    }

    public function destroy(Request $request)
    {
        $rel = str_replace('\\', '/', ltrim((string) $request->input('path'), '/'));
        if ($rel === '' || str_contains($rel, '..')) {
            return back()->with('fail', 'Invalid image path.');
        }

        $root = strtolower(explode('/', $rel)[0] ?? '');
        if (! in_array($root, ['images', 'uploads'], true)) {
            return back()->with('fail', 'Only uploaded images in images/ or uploads/ can be deleted.');
        }

        $full = $this->mediaDiskPath($rel);
        if (! File::exists($full) || ! File::isFile($full)) {
            return back()->with('fail', 'File not found.');
        }

        $links = $this->exactUsageTokens($rel);
        if ($links !== []) {
            $first = explode('|', $links[0], 2);
            $where = trim($first[0] ?: 'a page/course/user');
            // Course banner/section images are stored on Course Labels, not the main Course thumbnail field.
            if (str_starts_with($where, 'Course labels')) {
                return back()->with('fail', 'This image is still linked to ' . $where . ' (banner/section image). Open that course, clear the image there, then delete.');
            }

            return back()->with('fail', 'This image is still linked to ' . $where . '. Remove that link first, then delete.');
        }

        $variantRels = $request->input('variant_rels', []);
        if (! is_array($variantRels)) {
            $variantRels = [];
        }
        $toForget = array_values(array_unique(array_filter(array_merge([$rel], $variantRels))));

        $gone = false;
        foreach ($toForget as $forgetRel) {
            $forgetRel = MediaAsset::normalizePath((string) $forgetRel);
            if ($forgetRel === '') {
                continue;
            }
            if (function_exists('forget_public_upload')) {
                $gone = forget_public_upload($forgetRel) || $gone;
            } else {
                $gone = File::delete($this->mediaDiskPath($forgetRel)) || $gone;
            }
            if (MediaAsset::ensureTable()) {
                MediaAsset::query()->where('path', $forgetRel)->delete();
            }
        }
        if (! $gone && File::exists($full)) {
        File::delete($full);
        }
        if (File::exists($full)) {
            return back()->with('fail', 'The Media list was updated but the file could not be removed from disk.');
        }
        $this->forgetImageCache();

        return back()->with('success', 'Unused image deleted.');
    }

    /**
     * @param  array<int, string|null>  $rels
     * @return array<string, array{alt:?string,title:?string,caption:?string,description:?string}>
     */
    private function metaIndex(array $rels): array
    {
        if (! MediaAsset::ensureTable()) {
            return [];
        }

        $normalized = [];
        foreach ($rels as $rel) {
            $n = MediaAsset::normalizePath((string) $rel);
            if ($n !== '') {
                $normalized[] = $n;
            }
        }
        if ($normalized === []) {
            return [];
        }

        $out = [];
        foreach (MediaAsset::query()->whereIn('path', $normalized)->get() as $row) {
            $out[strtolower($row->path)] = [
                'alt' => $row->alt,
                'title' => $row->title,
                'caption' => $row->caption,
                'description' => $row->description ?? null,
            ];
        }

        return $out;
    }

    /**
     * Pull Alternative Text / Title / Caption / Description already stored on linked pages & courses.
     *
     * @param  array<int, array{rel:string,name:string}>  $files
     * @return array<string, array{alt:?string,title:?string,caption:?string,description:?string}>
     */
    private function linkedMetaIndex(array $files): array
    {
        $out = [];
        if ($files === []) {
            return $out;
        }

        $setIfEmpty = function (string $key, string $field, ?string $value) use (&$out) {
            $value = trim((string) $value);
            if ($value === '') {
                return;
            }
            if (! isset($out[$key])) {
                $out[$key] = ['alt' => null, 'title' => null, 'caption' => null, 'description' => null];
            }
            if (trim((string) ($out[$key][$field] ?? '')) === '') {
                $out[$key][$field] = $value;
            }
        };

        $needles = array_values(array_filter(array_map(function ($file) {
            return str_replace('\\', '/', (string) ($file['rel'] ?? ''));
        }, $files)));

        if (class_exists(PageSection::class) && Schema::hasTable('page_sections')) {
            $q = PageSection::query();
            $q->where(function ($outer) use ($needles) {
                foreach ($needles as $rel) {
                    $outer->orWhere('data', 'like', '%' . addcslashes($rel, '%_\\') . '%');
                    $outer->orWhere('data', 'like', '%' . addcslashes(basename($rel), '%_\\') . '%');
                }
            });
            foreach ($q->limit(300)->get() as $section) {
                $data = $section->data;
                if (is_string($data)) {
                    $decoded = json_decode($data, true);
                    $data = is_array($decoded) ? $decoded : null;
                }
                if (! is_array($data)) {
                    continue;
                }
                foreach ($files as $file) {
                    $rel = str_replace('\\', '/', $file['rel']);
                    $key = strtolower($rel);
                    $base = basename($rel);
                    if ($this->pathMatches($data['image'] ?? null, $rel, $base)) {
                        $setIfEmpty($key, 'alt', $data['image_alt'] ?? null);
                        $setIfEmpty($key, 'title', $data['image_title'] ?? null);
                        $setIfEmpty($key, 'caption', $data['image_caption'] ?? null);
                        $setIfEmpty($key, 'description', $data['image_description'] ?? null);
                    }
                    if ($this->pathMatches($data['icon'] ?? null, $rel, $base)) {
                        $setIfEmpty($key, 'alt', $data['icon_alt'] ?? null);
                    }
                    if (! empty($data['cards']) && is_array($data['cards'])) {
                        foreach ($data['cards'] as $card) {
                            if (! is_array($card)) {
                                continue;
                            }
                            if ($this->pathMatches($card['image'] ?? null, $rel, $base)) {
                                $setIfEmpty($key, 'alt', $card['image_alt'] ?? null);
                                $setIfEmpty($key, 'title', $card['image_title'] ?? null);
                                $setIfEmpty($key, 'caption', $card['image_caption'] ?? null);
                                $setIfEmpty($key, 'description', $card['image_description'] ?? null);
                            }
                            if ($this->pathMatches($card['icon'] ?? null, $rel, $base)) {
                                $setIfEmpty($key, 'alt', $card['icon_alt'] ?? null);
                            }
                        }
                    }
                }
            }
        }

        if (class_exists(Course::class) && Schema::hasTable('courses') && Schema::hasColumn('courses', 'image_alts')) {
            $imgCols = [];
            foreach (['thumbnail', 'post_image', 'overview_img', 'image_text_2col_card'] as $col) {
                if (Schema::hasColumn('courses', $col)) {
                    $imgCols[] = $col;
                }
            }
            if ($imgCols !== []) {
                $q = Course::query()->select(array_merge(['id', 'image_alts'], $imgCols));
                $q->where(function ($outer) use ($needles, $imgCols) {
                    foreach ($needles as $rel) {
                        $like = '%' . addcslashes($rel, '%_\\') . '%';
                        $likeBase = '%' . addcslashes(basename($rel), '%_\\') . '%';
                        foreach ($imgCols as $col) {
                            $outer->orWhere($col, 'like', $like)->orWhere($col, 'like', $likeBase);
                        }
                    }
                });
                foreach ($q->limit(200)->get() as $course) {
                    $map = is_array($course->image_alts) ? $course->image_alts : [];
                    foreach ($files as $file) {
                        $rel = str_replace('\\', '/', $file['rel']);
                        $key = strtolower($rel);
                        $base = basename($rel);
                        $pairs = [
                            'overview_img' => $course->overview_img ?? null,
                            'thumbnail' => $course->thumbnail ?? null,
                            'post_image' => $course->post_image ?? null,
                        ];
                        foreach ($pairs as $altKey => $path) {
                            if ($this->pathMatches($path, $rel, $base) && ! empty($map[$altKey])) {
                                $setIfEmpty($key, 'alt', $map[$altKey]);
                            }
                        }
                        $twoCol = $course->image_text_2col_card ?? null;
                        if (is_string($twoCol)) {
                            $decoded = json_decode($twoCol, true);
                            $twoCol = is_array($decoded) ? $decoded : null;
                        }
                        if (is_array($twoCol) && $this->pathMatches($twoCol['image'] ?? null, $rel, $base) && ! empty($map['image_text_2col'])) {
                            $setIfEmpty($key, 'alt', $map['image_text_2col']);
                        }
                    }
                }
            }
        }

        if (class_exists(DynamicLabels::class) && Schema::hasTable('course_dynamic_labels') && Schema::hasColumn('course_dynamic_labels', 'image_alts')) {
            $labelCols = [
                'banner_image', 'who_can_do_img', 'lectures_img', 'practice_session_img',
                'mock_examination_img', 'career_path_section_img', 'exam_information_section_img',
                'learner_stories_img', 'what_you_earn_img',
            ];
            $existing = [];
            foreach ($labelCols as $col) {
                if (Schema::hasColumn('course_dynamic_labels', $col)) {
                    $existing[] = $col;
                }
            }
            if ($existing !== []) {
                $q = DynamicLabels::query()->select(array_merge(['id', 'image_alts'], $existing));
                $q->where(function ($outer) use ($needles, $existing) {
                    foreach ($needles as $rel) {
                        $like = '%' . addcslashes($rel, '%_\\') . '%';
                        $likeBase = '%' . addcslashes(basename($rel), '%_\\') . '%';
                        foreach ($existing as $col) {
                            $outer->orWhere($col, 'like', $like)->orWhere($col, 'like', $likeBase);
                        }
                    }
                });
                foreach ($q->limit(200)->get() as $label) {
                    $map = is_array($label->image_alts) ? $label->image_alts : [];
                    foreach ($files as $file) {
                        $rel = str_replace('\\', '/', $file['rel']);
                        $key = strtolower($rel);
                        $base = basename($rel);
                        foreach ($existing as $col) {
                            if ($this->pathMatches($label->{$col} ?? null, $rel, $base) && ! empty($map[$col])) {
                                $setIfEmpty($key, 'alt', $map[$col]);
                            }
                        }
                    }
                }
            }
        }

        return $out;
    }

    /**
     * @return array{rel?:string,error?:string}
     */
    private function renameMediaFile(string $rel, string $filenameInput): array
    {
        $rel = MediaAsset::normalizePath($rel);
        $dir = trim(str_replace('\\', '/', dirname($rel)), '.');
        if ($dir === '' || $dir === '/') {
            return ['error' => 'Invalid image directory.'];
        }

        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        $name = pathinfo($filenameInput, PATHINFO_FILENAME);
        $inputExt = strtolower((string) pathinfo($filenameInput, PATHINFO_EXTENSION));
        if ($inputExt !== '' && in_array($inputExt, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true)) {
            $ext = $inputExt;
        }
        $safe = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) $name) ?: '';
        $safe = strtolower(trim($safe, '-'));
        if ($safe === '' || $ext === '') {
            return ['error' => 'Invalid filename. Use letters, numbers, dashes, or underscores.'];
        }

        $newRel = $dir . '/' . $safe . '.' . $ext;
        if (strcasecmp($newRel, $rel) === 0) {
            return ['rel' => $rel];
        }

        $oldFull = $this->mediaDiskPath($rel);
        $newFull = $this->mediaDiskPath($newRel);
        if (str_starts_with(MediaAsset::normalizePath($rel), 'images/courses/') && ! File::exists($newFull)) {
            $newFull = public_path($newRel);
            $newDir = dirname($newFull);
            if (! is_dir($newDir)) {
                @mkdir($newDir, 0755, true);
            }
        }
        if (! File::exists($oldFull)) {
            return ['error' => 'File not found.'];
        }
        if (File::exists($newFull)) {
            return ['error' => 'A file with that name already exists.'];
        }

        if (! File::move($oldFull, $newFull)) {
            return ['error' => 'Could not rename the file.'];
        }

        return ['rel' => $newRel];
    }

    private function rewritePathInLinked(string $oldRel, string $newRel): int
    {
        $synced = 0;
        $oldRel = MediaAsset::normalizePath($oldRel);
        $newRel = MediaAsset::normalizePath($newRel);
        $oldBase = basename($oldRel);
        $newBase = basename($newRel);

        $replaceIn = function ($value) use ($oldRel, $newRel, $oldBase, $newBase) {
            if ($value === null || $value === '') {
                return [$value, false];
            }

            $wasArray = is_array($value);
            if ($wasArray || is_object($value)) {
                $blob = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                if (! is_string($blob) || $blob === '') {
                    return [$value, false];
                }
            } elseif (is_string($value)) {
                $blob = $value;
            } else {
                return [$value, false];
            }

            $changed = false;
            $next = $blob;
            if (stripos($next, $oldRel) !== false) {
                $next = str_ireplace($oldRel, $newRel, $next);
                $changed = true;
            }
            // Replace basename only when it appears as a path segment / filename token.
            if (preg_match('/(^|[\\/])' . preg_quote($oldBase, '/') . '($|[?"\'\\s\\]\\},])/i', $next)) {
                $next = preg_replace('/' . preg_quote($oldBase, '/') . '/i', $newBase, $next);
                $changed = true;
            }

            if (! $changed) {
                return [$value, false];
            }

            if ($wasArray || is_object($value)) {
                $decoded = json_decode($next, true);

                return [is_array($decoded) ? $decoded : $value, is_array($decoded)];
            }

            return [$next, true];
        };

        if (class_exists(PageSection::class) && Schema::hasTable('page_sections')) {
            $q = PageSection::query();
            $q->where(function ($outer) use ($oldRel, $oldBase) {
                $outer->where('data', 'like', '%' . addcslashes($oldRel, '%_\\') . '%')
                    ->orWhere('data', 'like', '%' . addcslashes($oldBase, '%_\\') . '%');
            });
            foreach ($q->limit(300)->get() as $section) {
                $raw = $section->data;
                $isString = is_string($raw);
                $blob = $isString ? $raw : json_encode($raw);
                [$next, $changed] = $replaceIn((string) $blob);
                if ($changed) {
                    $decoded = json_decode($next, true);
                    $section->data = is_array($decoded) ? $decoded : $next;
                    $section->save();
                    $synced++;
                }
            }
        }

        if (class_exists(Course::class) && Schema::hasTable('courses')) {
            $imgCols = [];
            foreach (['thumbnail', 'post_image', 'overview_img', 'banner_section', 'image_text_2col_card'] as $col) {
                if (Schema::hasColumn('courses', $col)) {
                    $imgCols[] = $col;
                }
            }
            if ($imgCols !== []) {
                $q = Course::query()->select(array_merge(['id'], $imgCols));
                $q->where(function ($outer) use ($oldRel, $oldBase, $imgCols) {
                    foreach ($imgCols as $col) {
                        $outer->orWhere($col, 'like', '%' . addcslashes($oldRel, '%_\\') . '%')
                            ->orWhere($col, 'like', '%' . addcslashes($oldBase, '%_\\') . '%');
                    }
                });
                foreach ($q->limit(200)->get() as $course) {
                    $dirty = false;
                    foreach ($imgCols as $col) {
                        [$next, $changed] = $replaceIn($course->{$col} ?? null);
                        if ($changed) {
                            $course->{$col} = $next;
                            $dirty = true;
                        }
                    }
                    if ($dirty) {
                        $course->save();
                        $synced++;
                    }
                }
            }
        }

        if (class_exists(DynamicLabels::class) && Schema::hasTable('course_dynamic_labels')) {
            $labelCols = [
                'banner_image', 'who_can_do_img', 'lectures_img', 'practice_session_img',
                'mock_examination_img', 'career_path_section_img', 'exam_information_section_img',
                'learner_stories_img', 'what_you_earn_img',
            ];
            $existing = [];
            foreach ($labelCols as $col) {
                if (Schema::hasColumn('course_dynamic_labels', $col)) {
                    $existing[] = $col;
                }
            }
            if ($existing !== []) {
                $q = DynamicLabels::query()->select(array_merge(['id'], $existing));
                $q->where(function ($outer) use ($oldRel, $oldBase, $existing) {
                    foreach ($existing as $col) {
                        $outer->orWhere($col, 'like', '%' . addcslashes($oldRel, '%_\\') . '%')
                            ->orWhere($col, 'like', '%' . addcslashes($oldBase, '%_\\') . '%');
                    }
                });
                foreach ($q->limit(200)->get() as $label) {
                    $dirty = false;
                    foreach ($existing as $col) {
                        [$next, $changed] = $replaceIn($label->{$col} ?? null);
                        if ($changed) {
                            $label->{$col} = $next;
                            $dirty = true;
                        }
                    }
                    if ($dirty) {
                        $label->save();
                        $synced++;
                    }
                }
            }
        }

        return $synced;
    }

    /**
     * PNG + WebP (or JPG) copies of the same filename are one image.
     * Keep the compressed WebP/AVIF when present.
     *
     * @param  array<int, array{rel:string,name:string,mtime?:int,size?:int}>  $files
     * @return array<int, array{rel:string,name:string,mtime?:int,size?:int,variants:array}>
     */
    private function collapseDuplicateImages(array $files): array
    {
        $groups = [];
        foreach ($files as $file) {
            $rel = str_replace('\\', '/', (string) ($file['rel'] ?? ''));
            $name = (string) ($file['name'] ?? basename($rel));
            $dir = strtolower(trim(str_replace('\\', '/', dirname($rel)), '/.'));
            $stem = strtolower((string) pathinfo($name, PATHINFO_FILENAME));
            $groups[$dir . '|' . $stem][] = $file;
        }

        $rank = static function (array $file): array {
            $ext = strtolower((string) pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
            $pref = ['webp' => 0, 'avif' => 1, 'jpg' => 2, 'jpeg' => 3, 'png' => 4, 'gif' => 5, 'svg' => 6];

            return [$pref[$ext] ?? 9, (int) ($file['size'] ?? PHP_INT_MAX)];
        };

        $out = [];
        foreach ($groups as $group) {
            usort($group, static function ($a, $b) use ($rank) {
                return $rank($a) <=> $rank($b);
            });
            $primary = $group[0];
            $primary['variants'] = $group;
            $out[] = $primary;
        }

        return $out;
    }

    /**
     * Attach a stable uploaded_at (unix) per image group and persist it once in media_assets.
     *
     * @param  array<int, array{rel:string,name:string,mtime?:int,size?:int,variants?:array}>  $files
     * @return array<int, array{rel:string,name:string,mtime?:int,size?:int,variants?:array,uploaded_at?:int}>
     */
    private function attachStableUploadTimes(array $files): array
    {
        if ($files === [] || ! MediaAsset::ensureTable() || ! Schema::hasColumn('media_assets', 'uploaded_at')) {
            return $files;
        }

        $paths = [];
        foreach ($files as $file) {
            foreach (($file['variants'] ?? [$file]) as $variant) {
                $n = MediaAsset::normalizePath((string) ($variant['rel'] ?? ''));
                if ($n !== '') {
                    $paths[] = $n;
                }
            }
        }
        $paths = array_values(array_unique($paths));
        if ($paths === []) {
            return $files;
        }

        $stored = [];
        foreach (array_chunk($paths, 500) as $chunk) {
            foreach (MediaAsset::query()->whereIn('path', $chunk)->whereNotNull('uploaded_at')->get(['path', 'uploaded_at']) as $row) {
                $key = strtolower((string) $row->path);
                $ts = $row->uploaded_at ? $row->uploaded_at->getTimestamp() : 0;
                if ($ts > 0) {
                    $stored[$key] = $ts;
                }
            }
        }

        foreach ($files as $i => $file) {
            $variants = $file['variants'] ?? [$file];
            $known = [];
            $diskOldest = 0;
            $nameTs = 0;
            foreach ($variants as $variant) {
                $rel = MediaAsset::normalizePath((string) ($variant['rel'] ?? ''));
                $key = strtolower($rel);
                if ($rel !== '' && isset($stored[$key])) {
                    $known[] = $stored[$key];
                }
                $vm = (int) ($variant['mtime'] ?? 0);
                if ($vm > 0 && ($diskOldest <= 0 || $vm < $diskOldest)) {
                    $diskOldest = $vm;
                }
                // favicon_1739636918.jpg → original upload unix time in the filename
                $base = (string) pathinfo((string) ($variant['name'] ?? basename($rel)), PATHINFO_FILENAME);
                if (preg_match('/(?:^|[_-])(1[5-9]\d{8}|20\d{8})(?:$|[_-])/', $base, $m)) {
                    $ts = (int) $m[1];
                    if ($ts > 946684800 && $ts < time() + 86400 && ($nameTs <= 0 || $ts < $nameTs)) {
                        $nameTs = $ts;
                    }
                }
            }

            // Prefer DB, then filename timestamp, then disk mtime (mtime often equals restore/delete time).
            if ($known !== []) {
                $uploadTs = min($known);
            } elseif ($nameTs > 0) {
                $uploadTs = $nameTs;
            } else {
                $uploadTs = $diskOldest;
            }
            $files[$i]['uploaded_at'] = $uploadTs;

            // Seed once so later compress/deploy cannot rewrite this date.
            if ($known === [] && $uploadTs > 0) {
                $when = Carbon::createFromTimestamp($uploadTs, config('app.timezone'));
                foreach ($variants as $variant) {
                    $rel = MediaAsset::normalizePath((string) ($variant['rel'] ?? ''));
                    if ($rel !== '') {
                        MediaAsset::rememberUploadedAt($rel, $when);
                    }
                }
            }
        }

        return $files;
    }

    /**
     * @param  array<int, array{rel:string,name:string,variants?:array}>  $files
     * @return array<int, array{rel:string,name:string,variants?:array}>
     */
    private function filterUnusedGroups(array $files): array
    {
        if ($files === []) {
            return [];
        }

        $unused = [];
        foreach (array_chunk($files, 15) as $chunk) {
            $lookup = [];
            foreach ($chunk as $file) {
                foreach (($file['variants'] ?? [$file]) as $variant) {
                    $lookup[] = $variant;
                }
            }
            $usages = $this->usageIndex($lookup, true);
            foreach ($chunk as $file) {
                $linked = false;
                foreach (($file['variants'] ?? [$file]) as $variant) {
                    $key = strtolower(str_replace('\\', '/', (string) ($variant['rel'] ?? '')));
                    $base = strtolower((string) ($variant['name'] ?? ''));
                    if (($usages['by_path'][$key] ?? []) !== [] || ($usages['by_name'][$base] ?? []) !== []) {
                        $linked = true;
                        break;
                    }
                }
                if (! $linked) {
                    $unused[] = $file;
                }
            }
        }

        return $unused;
    }

    /**
     * @param  array<int, array{rel:string,name:string}>  $files
     * @return array<int, array{rel:string,name:string,mtime?:int,size?:int}>
     */
    private function filterUnused(array $files): array
    {
        if ($files === []) {
            return [];
        }

        $chunkSize = 40;
        $unused = [];
        foreach (array_chunk($files, $chunkSize) as $chunk) {
            $usages = $this->usageIndex($chunk);
            foreach ($chunk as $file) {
                $rel = str_replace('\\', '/', $file['rel']);
                $key = strtolower($rel);
                $base = strtolower($file['name']);
                $links = array_merge($usages['by_path'][$key] ?? [], $usages['by_name'][$base] ?? []);
                if ($links === []) {
                    $unused[] = $file;
                }
            }
        }

        return $unused;
    }

    private function syncMetaToLinked(string $rel, string $alt, string $title, string $caption, string $description = ''): int
    {
        $synced = 0;
        $norm = MediaAsset::normalizePath($rel);
        $base = basename($norm);

        if (class_exists(PageSection::class) && Schema::hasTable('page_sections')) {
            $q = PageSection::query()->with('page:id,page_name');
            $q->where(function ($outer) use ($norm, $base) {
                $outer->where('data', 'like', '%' . addcslashes($norm, '%_\\') . '%')
                    ->orWhere('data', 'like', '%' . addcslashes($base, '%_\\') . '%');
            });
            foreach ($q->limit(300)->get() as $section) {
                $data = $section->data;
                if (is_string($data)) {
                    $decoded = json_decode($data, true);
                    $data = is_array($decoded) ? $decoded : null;
                }
                if (! is_array($data)) {
                    continue;
                }
                $changed = $this->patchSectionMeta($data, $norm, $base, $alt, $title, $caption, $description);
                if ($changed) {
                    $section->data = $data;
                    $section->save();
                    $synced++;
                }
            }
        }

        if (class_exists(Course::class) && Schema::hasTable('courses')) {
            $synced += $this->syncCourseMeta($norm, $base, $alt);
        }

        return $synced;
    }

    private function seoImageMetaLimits(): array
    {
        $limits = function_exists('seo_field_limits') ? seo_field_limits() : [];

        return [
            'alt' => (int) ($limits['image_alt_max'] ?? 125),
            'title' => (int) ($limits['image_title_max'] ?? 60),
            'caption' => (int) ($limits['image_caption_max'] ?? 125),
            'description' => (int) ($limits['image_description_max'] ?? 160),
        ];
    }

    private function clampSeoImageMeta(Request $request): array
    {
        $max = $this->seoImageMetaLimits();
        $request->merge([
            'alt' => Str::limit(trim((string) $request->input('alt')), $max['alt'], ''),
            'title' => Str::limit(trim((string) $request->input('title')), $max['title'], ''),
            'caption' => Str::limit(trim((string) $request->input('caption')), $max['caption'], ''),
            'description' => Str::limit(trim((string) $request->input('description')), $max['description'], ''),
        ]);

        return $max;
    }

    private function pathMatches(?string $stored, string $norm, string $base): bool
    {
        $storedNorm = MediaAsset::normalizePath((string) $stored);
        if ($storedNorm === '') {
            return false;
        }
        if (strcasecmp($storedNorm, $norm) === 0) {
            return true;
        }
        if (strcasecmp(basename($storedNorm), $base) === 0 && (
            str_ends_with(strtolower($norm), '/' . strtolower($base))
            || str_ends_with(strtolower($storedNorm), '/' . strtolower($base))
        )) {
            // Filename match when one side is library filename-only
            return str_contains(strtolower($norm), 'images/library/')
                || str_contains(strtolower($storedNorm), 'images/library/')
                || ! str_contains($storedNorm, '/');
        }

        // Treat compress variants as the same asset: foo.webp ↔ foo-card.webp ↔ foo-thumb.webp
        $storedStem = (string) pathinfo(basename($storedNorm), PATHINFO_FILENAME);
        $normStem = (string) pathinfo($base, PATHINFO_FILENAME);
        $canon = static function (string $stem): string {
            return strtolower((string) preg_replace('/-(card|thumb|sm|md|lg|xl)$/i', '', $stem));
        };
        if ($canon($storedStem) !== '' && $canon($storedStem) === $canon($normStem)) {
            $storedDir = strtolower(trim(str_replace('\\', '/', dirname($storedNorm)), '/.'));
            $normDir = strtolower(trim(str_replace('\\', '/', dirname($norm)), '/.'));

            return $storedDir === $normDir;
        }

        return false;
    }

    private function patchSectionMeta(array &$data, string $norm, string $base, string $alt, string $title, string $caption, string $description = ''): bool
    {
        $changed = false;

        $max = $this->seoImageMetaLimits();

        if ($this->pathMatches($data['image'] ?? null, $norm, $base)) {
            if ($alt !== '') {
                $data['image_alt'] = Str::limit($alt, $max['alt'], '');
                $changed = true;
            }
            if ($title !== '') {
                $data['image_title'] = Str::limit($title, $max['title'], '');
                $changed = true;
            }
            if ($caption !== '') {
                $data['image_caption'] = Str::limit($caption, $max['caption'], '');
                $changed = true;
            }
            if ($description !== '') {
                $data['image_description'] = Str::limit($description, $max['description'], '');
                $changed = true;
            }
        }

        if ($this->pathMatches($data['icon'] ?? null, $norm, $base)) {
            if ($alt !== '') {
                $data['icon_alt'] = Str::limit($alt, $max['alt'], '');
                $changed = true;
            }
        }

        if (! empty($data['cards']) && is_array($data['cards'])) {
            foreach ($data['cards'] as $key => $card) {
                if (! is_array($card)) {
                    continue;
                }
                if ($this->pathMatches($card['image'] ?? null, $norm, $base)) {
                    if ($alt !== '') {
                        $data['cards'][$key]['image_alt'] = Str::limit($alt, $max['alt'], '');
                        $changed = true;
                    }
                    if ($title !== '') {
                        $data['cards'][$key]['image_title'] = Str::limit($title, $max['title'], '');
                        $changed = true;
                    }
                    if ($caption !== '') {
                        $data['cards'][$key]['image_caption'] = Str::limit($caption, $max['caption'], '');
                        $changed = true;
                    }
                    if ($description !== '') {
                        $data['cards'][$key]['image_description'] = Str::limit($description, $max['description'], '');
                        $changed = true;
                    }
                }
                if ($this->pathMatches($card['icon'] ?? null, $norm, $base) && $alt !== '') {
                    $data['cards'][$key]['icon_alt'] = Str::limit($alt, $max['alt'], '');
                    $changed = true;
                }
            }
        }

        return $changed;
    }

    private function syncCourseMeta(string $norm, string $base, string $alt): int
    {
        if ($alt === '') {
            return 0;
        }
        $synced = 0;
        $altLimited = Str::limit($alt, $this->seoImageMetaLimits()['alt'], '');

        $imgCols = [];
        foreach (['thumbnail', 'post_image', 'overview_img', 'image_text_2col_card'] as $col) {
            if (Schema::hasColumn('courses', $col)) {
                $imgCols[] = $col;
            }
        }

        if ($imgCols !== []) {
            $q = Course::query()->select(array_merge(['id', 'title', 'image_alts'], $imgCols));
            $q->where(function ($outer) use ($norm, $base, $imgCols) {
                $likePath = '%' . addcslashes($norm, '%_\\') . '%';
                $likeBase = '%' . addcslashes($base, '%_\\') . '%';
                foreach ($imgCols as $col) {
                    $outer->orWhere($col, 'like', $likePath)->orWhere($col, 'like', $likeBase);
                }
            });
            foreach ($q->limit(200)->get() as $course) {
                $map = is_array($course->image_alts) ? $course->image_alts : [];
                $dirty = false;
                if ($this->pathMatches($course->overview_img ?? null, $norm, $base)) {
                    $map['overview_img'] = $altLimited;
                    $dirty = true;
                }
                if ($this->pathMatches($course->thumbnail ?? null, $norm, $base)) {
                    $map['thumbnail'] = $altLimited;
                    $dirty = true;
                }
                if ($this->pathMatches($course->post_image ?? null, $norm, $base)) {
                    $map['post_image'] = $altLimited;
                    $dirty = true;
                }
                $twoCol = $course->image_text_2col_card ?? null;
                if (is_string($twoCol)) {
                    $decoded = json_decode($twoCol, true);
                    $twoCol = is_array($decoded) ? $decoded : null;
                }
                if (is_array($twoCol) && $this->pathMatches($twoCol['image'] ?? null, $norm, $base)) {
                    $map['image_text_2col'] = $altLimited;
                    $dirty = true;
                }
                if ($dirty && Schema::hasColumn('courses', 'image_alts')) {
                    $course->image_alts = $map;
                    $course->save();
                    $synced++;
                }
            }
        }

        if (class_exists(DynamicLabels::class) && Schema::hasTable('course_dynamic_labels')) {
            $labelCols = [
                'banner_image', 'who_can_do_img', 'lectures_img', 'practice_session_img',
                'mock_examination_img', 'career_path_section_img', 'exam_information_section_img',
                'learner_stories_img', 'what_you_earn_img',
            ];
            $existing = [];
            foreach ($labelCols as $col) {
                if (Schema::hasColumn('course_dynamic_labels', $col)) {
                    $existing[] = $col;
                }
            }
            if ($existing !== []) {
                $q = DynamicLabels::query()->select(array_merge(['id', 'course_id', 'image_alts'], $existing));
                $q->where(function ($outer) use ($norm, $base, $existing) {
                    $likePath = '%' . addcslashes($norm, '%_\\') . '%';
                    $likeBase = '%' . addcslashes($base, '%_\\') . '%';
                    foreach ($existing as $col) {
                        $outer->orWhere($col, 'like', $likePath)->orWhere($col, 'like', $likeBase);
                    }
                });
                foreach ($q->limit(200)->get() as $label) {
                    $map = is_array($label->image_alts) ? $label->image_alts : [];
                    $dirty = false;
                    foreach ($existing as $col) {
                        if ($this->pathMatches($label->{$col} ?? null, $norm, $base)) {
                            $map[$col] = $altLimited;
                            $dirty = true;
                        }
                    }
                    if ($dirty) {
                        $label->image_alts = $map;
                        $label->save();
                        $synced++;
                    }
                }
            }
        }

        return $synced;
    }

    private function imageCachePath(): string
    {
        return storage_path('app/media-library-index-v3.json');
    }

    /** @return array<int, array{rel:string,name:string,mtime:int,size:int}> */
    private function cachedImageFiles(): array
    {
        $path = $this->imageCachePath();
        $metaPath = $path . '.meta';
        $cacheTtlSeconds = 30;
        if (is_file($path) && is_file($metaPath)) {
            $builtAt = (int) trim((string) @file_get_contents($metaPath));
            if ($builtAt > 0 && (time() - $builtAt) <= $cacheTtlSeconds) {
                $decoded = json_decode((string) @file_get_contents($path), true);
                if (is_array($decoded) && $decoded !== []) {
                    // File Manager overwrites do not clear this cache — refresh size/mtime from disk.
                    return $this->refreshCachedImageStats($decoded);
                }
            }
        }

        $files = $this->imageFiles();
        $this->writeImageCache($files);

        return $files;
    }

    /**
     * Keep the Media list honest after Hostinger File Manager replaces files in place.
     *
     * @param  array<int, array{rel:string,name:string,mtime:int,size:int}>  $files
     * @return array<int, array{rel:string,name:string,mtime:int,size:int}>
     */
    private function refreshCachedImageStats(array $files): array
    {
        $changed = false;
        foreach ($files as $i => $file) {
            $rel = (string) ($file['rel'] ?? '');
            if ($rel === '') {
                continue;
            }
            $full = $this->mediaDiskPath($rel);
            if (! is_file($full)) {
                continue;
            }
            $size = (int) (@filesize($full) ?: 0);
            $mtime = (int) (@filemtime($full) ?: 0);
            if ((int) ($file['size'] ?? 0) !== $size || (int) ($file['mtime'] ?? 0) !== $mtime) {
                $files[$i]['size'] = $size;
                $files[$i]['mtime'] = $mtime;
                $changed = true;
            }
        }
        if ($changed) {
            $this->writeImageCache($files);
        }

        return $files;
    }

    /** @param array<int, array{rel:string,name:string,mtime:int,size:int}> $files */
    private function writeImageCache(array $files): void
    {
        $path = $this->imageCachePath();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $tmp = $path . '.tmp';
        if (@file_put_contents($tmp, json_encode($files)) === false) {
            return;
        }
        @rename($tmp, $path);
        @file_put_contents($path . '.meta', (string) time());
    }

    private function forgetImageCache(): void
    {
        $path = $this->imageCachePath();
        if (is_file($path)) {
            @unlink($path);
        }
        if (is_file($path . '.meta')) {
            @unlink($path . '.meta');
        }
        try {
            app(\App\Services\MediaLinkIndexService::class)->forget();
        } catch (\Throwable $e) {
            @unlink(storage_path('app/media-link-index.json'));
        }
    }

    /**
     * Abort long content searches before nginx returns 504.
     * Returns false when the server does not allow a statement time limit.
     */
    private function capDbStatement(int $seconds): bool
    {
        $seconds = max(1, $seconds);
        try {
            DB::statement('SET SESSION max_statement_time=' . $seconds);

            return true;
        } catch (\Throwable $e) {
            try {
                DB::statement('SET SESSION MAX_EXECUTION_TIME=' . ($seconds * 1000));

                return true;
            } catch (\Throwable $e2) {
                return false;
            }
        }
    }

    private function clearDbStatementCap(): void
    {
        try {
            DB::statement('SET SESSION max_statement_time=0');
        } catch (\Throwable $e) {
            try {
                DB::statement('SET SESSION MAX_EXECUTION_TIME=0');
            } catch (\Throwable $e2) {
                // Ignore — the request is ending or the variable is unsupported.
            }
        }
    }

    private function imageFiles(): array
    {
        $out = [];
        $path = public_path('images');
        if (is_dir($path)) {
            $this->collectImageFiles($path, 'images', $out, []);
        }

        $legacy = public_path('admin/courses');
        if (is_dir($legacy)) {
            $legacyFiles = [];
            $this->collectImageFiles($legacy, 'admin/courses', $legacyFiles, []);
            $seen = [];
            foreach ($out as $file) {
                $seen[strtolower(str_replace('\\', '/', (string) ($file['rel'] ?? '')))] = true;
            }
            foreach ($legacyFiles as $file) {
                $rel = str_replace('\\', '/', (string) ($file['rel'] ?? ''));
                if (str_starts_with($rel, 'admin/courses/')) {
                    $file['rel'] = 'images/courses/' . substr($rel, strlen('admin/courses/'));
                }
                $key = strtolower($file['rel']);
                if (isset($seen[$key])) {
                continue;
            }
                $seen[$key] = true;
                $out[] = $file;
            }
        }

        return $out;
    }

    private function mediaFileSource(string $rel): string
    {
        $rel = strtolower(str_replace('\\', '/', ltrim($rel, '/')));

        return MediaAsset::contentSource($rel);
    }

    private function mediaDiskPath(string $rel): string
    {
        $rel = MediaAsset::normalizePath($rel);
        $primary = public_path($rel);
        if (is_file($primary)) {
            return $primary;
        }
        if (str_starts_with($rel, 'images/courses/')) {
            $legacy = public_path('admin/courses/' . substr($rel, strlen('images/courses/')));
            if (is_file($legacy)) {
                return $legacy;
            }
        }

        return $primary;
    }

    /**
     * List image files without walking document/PDF trees (those made File::allFiles exceed the gateway timeout).
     *
     * @param  array<int, array{rel:string,name:string,mtime:int,size:int}>  $out
     * @param  array<string, bool>  $skipDirs
     */
    private function collectImageFiles(string $dir, string $relPrefix, array &$out, array $skipDirs): void
    {
        if (isset($skipDirs[strtolower($relPrefix)])) {
            return;
        }

        $items = @scandir($dir);
        if ($items === false) {
            return;
        }

        $exts = ['jpg' => true, 'jpeg' => true, 'png' => true, 'gif' => true, 'webp' => true, 'svg' => true];
        foreach ($items as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $full = $dir . DIRECTORY_SEPARATOR . $name;
            $rel = $relPrefix . '/' . $name;
            if (is_dir($full)) {
                $this->collectImageFiles($full, $rel, $out, $skipDirs);
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (! isset($exts[$ext])) {
                continue;
            }
                    $out[] = [
                'rel' => str_replace('\\', '/', $rel),
                'name' => $name,
                'mtime' => (int) (@filemtime($full) ?: 0),
                'size' => (int) (@filesize($full) ?: 0),
            ];
        }
    }

    /**
     * @return array{valid:bool,width:int,height:int}
     */
    private function probeImageFile(string $path): array
    {
        $empty = ['valid' => false, 'width' => 0, 'height' => 0];
        try {
            if (! is_file($path)) {
                return $empty;
            }
            $size = @filesize($path);
            if ($size === false || $size < 24) {
                return $empty;
            }

            $ext = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
            if ($ext === 'svg') {
                $head = @file_get_contents($path, false, null, 0, 512);
                if (! is_string($head) || stripos($head, '<svg') === false) {
                    return $empty;
                }

                return ['valid' => true, 'width' => 0, 'height' => 0];
            }

            $info = @getimagesize($path);
            if (! is_array($info) || empty($info[0]) || empty($info[1])) {
                return $empty;
            }

            return [
                'valid' => true,
                'width' => (int) $info[0],
                'height' => (int) $info[1],
            ];
        } catch (\Throwable $e) {
            return $empty;
        }
    }

    /**
     * Default avatars used by many accounts — do not treat as a unique user link.
     *
     * @return array<int, string>
     */
    private function genericProfileNames(): array
    {
        return ['user.png', 'user.jpg', 'user.jpeg', 'user.webp', 'logo.png', 'default.png', 'placeholder.png'];
    }

    /**
     * @param  array<string, array<int, array{rel?:string,name?:string}>>  $groups
     * @return array<string, array<int, string>>
     */
    private function userImageTokensByGroup(array $groups): array
    {
        $out = [];
        foreach (array_keys($groups) as $stem) {
            $out[$stem] = [];
        }
        if ($groups === [] || ! class_exists(User::class) || ! Schema::hasTable('users')) {
            return $out;
        }
        $cols = array_values(array_filter(
            ['image', 'avatar', 'photo', 'profile_image'],
            fn ($col) => Schema::hasColumn('users', $col)
        ));
        if ($cols === []) {
        return $out;
    }

        $generics = $this->genericProfileNames();
        $select = array_merge(['id', 'name', 'email'], $cols);
        if (Schema::hasColumn('users', 'role')) {
            $select[] = 'role';
        }

        $needles = [];
        foreach ($groups as $stem => $group) {
            $name = strtolower((string) ($group[0]['name'] ?? ''));
            if ($stem === '' || in_array($name, $generics, true) || in_array((string) $stem, ['user', 'logo', 'default', 'placeholder'], true)) {
                continue;
            }
            $needles[] = (string) $stem;
        }
        if ($needles === []) {
            return $out;
        }

        $q = User::query()->select($select);
        $q->where(function ($outer) use ($needles, $cols) {
            foreach ($needles as $stem) {
                $like = '%' . addcslashes($stem, '%_\\') . '%';
                foreach ($cols as $col) {
                    $outer->orWhere($col, 'like', $like);
                }
            }
        });

        foreach ($q->limit(250)->get() as $user) {
            $hay = strtolower(implode(' ', array_map(fn ($col) => (string) ($user->{$col} ?? ''), $cols)));
            $token = $this->userImageLinkToken($user);
            if ($token === '') {
                continue;
            }
            foreach ($groups as $stem => $_group) {
                if ($stem !== '' && str_contains($hay, strtolower((string) $stem))) {
                    $out[$stem][] = $token;
                }
            }
        }

        foreach ($out as $stem => $tokens) {
            $out[$stem] = array_values(array_unique($tokens));
        }

        return $out;
    }

    /**
     * @param  callable(string,string,string):void  $add
     * @param  array<int, array{rel?:string,name?:string}>  $files
     */
    private function addUserImageUsages(callable $add, array $files): void
    {
        if ($files === [] || ! class_exists(User::class) || ! Schema::hasTable('users')) {
            return;
        }
        $cols = array_values(array_filter(
            ['image', 'avatar', 'photo', 'profile_image'],
            fn ($col) => Schema::hasColumn('users', $col)
        ));
        if ($cols === []) {
            return;
        }
        $select = array_merge(['id', 'name', 'email'], $cols);
        if (Schema::hasColumn('users', 'role')) {
            $select[] = 'role';
        }
        $generics = $this->genericProfileNames();
        $needles = [];
        foreach ($files as $file) {
            $name = strtolower((string) ($file['name'] ?? basename((string) ($file['rel'] ?? ''))));
            $stem = strtolower((string) pathinfo($name, PATHINFO_FILENAME));
            if ($name === '' || in_array($name, $generics, true) || in_array($stem, ['user', 'logo', 'default', 'placeholder'], true)) {
                continue;
            }
            $needles[] = $name;
        }
        $needles = array_values(array_unique(array_filter($needles)));
        if ($needles === []) {
            return;
        }

        $q = User::query()->select($select);
        $q->where(function ($outer) use ($needles, $cols) {
            foreach ($needles as $needle) {
                $like = '%' . addcslashes($needle, '%_\\') . '%';
                foreach ($cols as $col) {
                    $outer->orWhere($col, 'like', $like);
                }
            }
        });

        foreach ($q->limit(250)->get() as $user) {
            $token = $this->userImageLinkToken($user);
            if ($token === '') {
                continue;
            }
            [$label, $url] = array_pad(explode('|', $token, 2), 2, '');
            $blob = strtolower(implode(' ', array_map(fn ($col) => (string) ($user->{$col} ?? ''), $cols)));
            $add($blob, $label, $url);
        }
    }

    private function userImageLinkToken($user): string
    {
        $id = (int) ($user->id ?? 0);
        if ($id < 1) {
            return '';
        }
        $name = trim((string) ($user->name ?? '')) ?: ('User #' . $id);
        $email = trim((string) ($user->email ?? ''));
        $role = trim((string) ($user->role ?? ''));
        $kind = $role !== '' ? ucfirst(str_replace('_', ' ', $role)) : 'User';
        $label = $kind . ': ' . $name . ($email !== '' ? ' (' . $email . ')' : '');

        return $label . '|' . $this->mediaNamedUrl('users.edit', $id, url('/admin/user/' . $id . '/edit'));
    }

    /**
     * Block delete only when the full path or filename is stored on a page, course, or user.
     *
     * @return array<int, string>
     */
    private function exactUsageTokens(string $rel): array
    {
        $rel = strtolower(str_replace('\\', '/', ltrim($rel, '/')));
        $name = strtolower(basename($rel));
        if ($rel === '' || $name === '') {
            return [];
        }

        $usages = $this->usageIndex([['rel' => $rel, 'name' => $name]], true);
        $keys = [$rel, $name];
        if (str_starts_with($rel, 'images/courses/')) {
            $keys[] = 'admin/courses/' . substr($rel, strlen('images/courses/'));
        }
        $links = [];
        foreach ($keys as $key) {
            foreach (array_merge($usages['by_path'][$key] ?? [], $usages['by_name'][$key] ?? []) as $token) {
                $links[] = $token;
            }
        }

        return array_values(array_unique($links));
    }

    private function mediaNamedUrl(string $name, mixed $params, string $fallback): string
    {
        try {
            return route($name, $params);
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    /**
     * Linked-page lookup for the current Media table page only (a few files).
     *
     * @param  array<int, array{rel:string,name:string}>  $files
     * @return array{by_path: array<string, array<int, string>>, by_name: array<string, array<int, string>>}
     */
    private function usageIndexLite(array $files): array
    {
        $byPath = [];
        $byName = [];
        $put = function (array $group, array $tokens) use (&$byPath, &$byName) {
            $tokens = array_values(array_unique(array_filter($tokens)));
            if ($tokens === []) {
                foreach ($group as $file) {
                    $rel = strtolower(str_replace('\\', '/', (string) ($file['rel'] ?? '')));
                    $name = strtolower((string) ($file['name'] ?? basename($rel)));
                    $stem = strtolower((string) pathinfo($name, PATHINFO_FILENAME));
                    if ($rel !== '' && ! isset($byPath[$rel])) {
                        $byPath[$rel] = [];
                    }
                    if ($name !== '' && ! isset($byName[$name])) {
                        $byName[$name] = [];
                    }
                    if (strlen($stem) >= 8 && ! isset($byName[$stem])) {
                        $byName[$stem] = [];
                    }
                }

                return;
            }
            foreach ($group as $file) {
                $rel = strtolower(str_replace('\\', '/', (string) ($file['rel'] ?? '')));
                $name = strtolower((string) ($file['name'] ?? basename($rel)));
                $stem = strtolower((string) pathinfo($name, PATHINFO_FILENAME));
                if ($rel !== '') {
                    $byPath[$rel] = array_values(array_unique(array_merge($byPath[$rel] ?? [], $tokens)));
                }
                if ($name !== '') {
                    $byName[$name] = array_values(array_unique(array_merge($byName[$name] ?? [], $tokens)));
                }
                if (strlen($stem) >= 8) {
                    $byName[$stem] = array_values(array_unique(array_merge($byName[$stem] ?? [], $tokens)));
                }
            }
        };

        $groups = [];
        foreach ($files as $file) {
            $name = strtolower((string) ($file['name'] ?? basename((string) ($file['rel'] ?? ''))));
            if ($name === '') {
                continue;
            }
            $groups[$name][] = $file;
        }

        if (Schema::hasTable('page_sections') && Schema::hasTable('pages')) {
            foreach ($groups as $stem => $group) {
                $like = '%' . addcslashes((string) $stem, '%_\\') . '%';
                try {
                    $pages = DB::table('page_sections as s')
                        ->join('pages as p', 'p.id', '=', 's.page_id')
                        ->where('s.data', 'like', $like)
                        ->select('p.id', 'p.page_name')
                        ->distinct()
                        ->limit(20)
                        ->get();
                } catch (\Throwable $e) {
                    $pages = collect();
                }
                $tokens = [];
                foreach ($pages as $page) {
                    $label = trim((string) ($page->page_name ?? '')) ?: ('Page #' . $page->id);
                    $tokens[] = $label . '|' . $this->mediaNamedUrl(
                        'pages.edit',
                        $page->id,
                        url('/admin/pages/' . $page->id . '/edit')
                    );
                }
                $put($group, $tokens);
            }
        }

        try {
            if (class_exists(Course::class) && Schema::hasTable('courses')) {
                $cols = array_values(array_filter(
                    ['thumbnail', 'post_image', 'overview_img', 'banner_section', 'image_text_2col_card'],
                    fn ($col) => Schema::hasColumn('courses', $col)
                ));
                if ($cols !== []) {
                    foreach ($groups as $stem => $group) {
                        $like = '%' . addcslashes((string) $stem, '%_\\') . '%';
                        $q = Course::query()->select(array_merge(['id', 'title'], $cols));
                        $q->where(function ($outer) use ($like, $cols) {
                            foreach ($cols as $col) {
                                $outer->orWhere($col, 'like', $like);
                            }
                        });
                        $tokens = [];
                        foreach ($q->limit(20)->get() as $course) {
                            $label = 'Course: ' . trim((string) ($course->title ?: ('#' . $course->id)));
                            $tokens[] = $label . '|' . $this->mediaNamedUrl(
                                'course.edit',
                                $course->id,
                                url('/admin/course/' . $course->id . '/edit')
                            );
                        }
                        $put($group, $tokens);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Pages still show if course columns differ.
        }

        // Must match destroy()/usageIndex: course banner & section images live on dynamic labels.
        try {
            if (class_exists(DynamicLabels::class) && Schema::hasTable('course_dynamic_labels')) {
                $labelCols = [
                    'banner_image', 'who_can_do_img', 'lectures_img', 'practice_session_img',
                    'mock_examination_img', 'career_path_section_img', 'exam_information_section_img',
                    'learner_stories_img', 'what_you_earn_img',
                ];
                $existing = array_values(array_filter(
                    $labelCols,
                    fn ($col) => Schema::hasColumn('course_dynamic_labels', $col)
                ));
                if ($existing !== []) {
                    foreach ($groups as $stem => $group) {
                        $like = '%' . addcslashes((string) $stem, '%_\\') . '%';
                        $q = DynamicLabels::query()->select(array_merge(['id', 'course_id'], $existing));
                        $q->where(function ($outer) use ($like, $existing) {
                            foreach ($existing as $col) {
                                $outer->orWhere($col, 'like', $like);
                            }
                        });
                        $tokens = [];
                        foreach ($q->limit(20)->get() as $labelRow) {
                            $courseId = (int) $labelRow->course_id;
                            $courseTitle = '';
                            if ($courseId > 0 && class_exists(Course::class)) {
                                $courseTitle = trim((string) (Course::query()->where('id', $courseId)->value('title') ?? ''));
                            }
                            $label = $courseTitle !== ''
                                ? ('Course labels: ' . $courseTitle)
                                : ($courseId > 0 ? ('Course labels #' . $courseId) : 'Course labels');
                            $url = $courseId > 0
                                ? $this->mediaNamedUrl('course.edit', $courseId, url('/admin/course/' . $courseId . '/edit'))
                                : '#';
                            $tokens[] = $label . '|' . $url;
                        }
                        $put($group, $tokens);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Courses/pages still show if labels table differs.
        }

        try {
            $userTokens = $this->userImageTokensByGroup($groups);
            foreach ($groups as $stem => $group) {
                $put($group, $userTokens[$stem] ?? []);
            }
        } catch (\Throwable $e) {
            // Profile photos still list if the users table differs.
        }

        return ['by_path' => $byPath, 'by_name' => $byName];
    }

    /**
     * @param  array<int, array{rel:string,name:string}>  $files
     */
    private function usageIndex(array $files, bool $matchBasename = true): array
    {
        $byPath = [];
        $byName = [];
        if ($files === []) {
            return ['by_path' => [], 'by_name' => []];
        }

        $add = function (string $blob, string $label, string $url) use (&$byPath, &$byName, $files) {
            if ($blob === '' || $url === '') {
                return;
            }
            $hay = strtolower(str_replace('\\', '', $blob));
            foreach ($files as $file) {
                $rel = strtolower(str_replace('\\', '/', (string) ($file['rel'] ?? '')));
                $name = strtolower((string) ($file['name'] ?? ''));
                $stem = strtolower((string) pathinfo($name, PATHINFO_FILENAME));
                if ($rel === '' && $name === '') {
                    continue;
                }
                $relKey = str_replace('\\', '', $rel);
                $nameKey = str_replace('\\', '', $name);
                $matched = ($relKey !== '' && str_contains($hay, $relKey))
                    || ($nameKey !== '' && str_contains($hay, $nameKey));
                if (! $matched) {
                    continue;
                }
                if ($rel !== '') {
                    $byPath[$rel][$url] = $label;
                }
                if ($name !== '') {
                    $byName[$name][$url] = $label;
                }
                if (strlen($stem) >= 8) {
                    $byName[$stem][$url] = $label;
                }
            }
        };

        $terms = [];
        foreach ($files as $file) {
            $rel = str_replace('\\', '/', (string) ($file['rel'] ?? ''));
            $base = (string) ($file['name'] ?? basename($rel));
            if ($rel !== '') {
                $terms[$rel] = true;
                if (str_starts_with($rel, 'images/courses/')) {
                    $terms['admin/courses/' . substr($rel, strlen('images/courses/'))] = true;
                }
            }
            if ($matchBasename && $base !== '') {
                $terms[$base] = true;
            }
        }
        $terms = array_keys($terms);

        try {
            if (class_exists(PageSection::class) && Schema::hasTable('page_sections') && $terms !== []) {
                $q = PageSection::query()->select(['id', 'page_id', 'data'])->with('page:id,page_name');
                $q->where(function ($outer) use ($terms) {
                    $stems = [];
                    foreach ($terms as $term) {
                        $stem = (string) pathinfo((string) $term, PATHINFO_FILENAME);
                        if (strlen($stem) >= 8) {
                            $stems[$stem] = true;
                        }
                    }
                    foreach (array_keys($stems) as $stem) {
                        $like = '%' . addcslashes($stem, '%_\\') . '%';
                        $outer->orWhereRaw('`data` LIKE ?', [$like]);
                    }
                });
                foreach ($q->orderByDesc('id')->limit(400)->get() as $section) {
                $page = $section->page;
                if (! $page) {
                    continue;
                }
                $label = $page->page_name ?: ('Page #' . $page->id);
                $data = $section->data;
                    $blob = is_string($data) ? $data : (string) json_encode($data, JSON_UNESCAPED_SLASHES);
                    $add($blob, $label, $this->mediaNamedUrl(
                        'pages.edit',
                        $page->id,
                        url('/admin/pages/' . $page->id . '/edit')
                    ));
                }
            }
        } catch (\Throwable $e) {
            // Keep other sources even if page JSON search fails.
        }

        try {
        if (class_exists(Course::class) && Schema::hasTable('courses')) {
            $imgCols = [];
            foreach (['thumbnail', 'post_image', 'overview_img', 'banner_section', 'image_text_2col_card'] as $col) {
                if (Schema::hasColumn('courses', $col)) {
                    $imgCols[] = $col;
                }
            }
            if ($imgCols !== []) {
                $q = Course::query()->select(array_merge(['id', 'title'], $imgCols));
                    if ($terms !== []) {
                        $q->where(function ($outer) use ($terms, $imgCols) {
                            foreach ($terms as $term) {
                                $like = '%' . addcslashes((string) $term, '%_\\') . '%';
                        foreach ($imgCols as $col) {
                            $outer->orWhere($col, 'like', $like);
                        }
                    }
                });
                    }
                    foreach ($q->limit(400)->get() as $course) {
                    $label = 'Course: ' . ($course->title ?: ('#' . $course->id));
                        $add(json_encode($course->getAttributes()), $label, $this->mediaNamedUrl(
                            'course.edit',
                            $course->id,
                            url('/admin/course/' . $course->id . '/edit')
                        ));
                    }
                }
            }
        } catch (\Throwable $e) {
            // Keep page links even if course lookup fails.
        }

        try {
            if (class_exists(DynamicLabels::class) && Schema::hasTable('course_dynamic_labels')) {
                $labelCols = [
                    'banner_image', 'who_can_do_img', 'lectures_img', 'practice_session_img',
                    'mock_examination_img', 'career_path_section_img', 'exam_information_section_img',
                    'learner_stories_img', 'what_you_earn_img',
                ];
                $existing = [];
                foreach ($labelCols as $col) {
                    if (Schema::hasColumn('course_dynamic_labels', $col)) {
                        $existing[] = $col;
                    }
                }
                if ($existing !== []) {
                    $q = DynamicLabels::query()->select(array_merge(['id', 'course_id'], $existing));
                    if ($terms !== []) {
                        $q->where(function ($outer) use ($terms, $existing) {
                            foreach ($terms as $term) {
                                $like = '%' . addcslashes((string) $term, '%_\\') . '%';
                                foreach ($existing as $col) {
                                    $outer->orWhere($col, 'like', $like);
                                }
                            }
                        });
                    }
                    foreach ($q->limit(400)->get() as $labelRow) {
                        $courseId = (int) $labelRow->course_id;
                        $courseTitle = '';
                        if ($courseId > 0 && class_exists(Course::class)) {
                            $courseTitle = trim((string) (Course::query()->where('id', $courseId)->value('title') ?? ''));
                        }
                        $label = $courseTitle !== ''
                            ? ('Course labels: ' . $courseTitle)
                            : ($courseId > 0 ? ('Course labels #' . $courseId) : 'Course labels');
                        $url = $courseId > 0
                            ? $this->mediaNamedUrl('course.edit', $courseId, url('/admin/course/' . $courseId . '/edit'))
                            : '#';
                        $add(json_encode($labelRow->getAttributes()), $label, $url);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Ignore labels source.
        }

        try {
        if (class_exists(SiteSettings::class) && Schema::hasTable('site_settings')) {
            $settings = SiteSettings::query()->first();
            if ($settings) {
                    $add(
                        json_encode($settings->toArray()),
                        'Site Settings',
                        $this->mediaNamedUrl('site-settings.index', [], url('/admin/site-settings'))
                    );
                }
            }
        } catch (\Throwable $e) {
            // Ignore settings source.
        }

        try {
            $this->addUserImageUsages($add, $files);
        } catch (\Throwable $e) {
            // Pages/courses still count if user photos cannot be scanned.
        }

        $flatten = function (array $map) {
            $out = [];
            foreach ($map as $key => $pairs) {
                $out[$key] = [];
                foreach ($pairs as $url => $label) {
                    $out[$key][] = $label . '|' . $url;
                }
            }

            return $out;
        };

        return [
            'by_path' => $flatten($byPath),
            'by_name' => $flatten($byName),
        ];
    }
}
