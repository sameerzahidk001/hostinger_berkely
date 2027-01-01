<?php

namespace App\Http\Controllers\Admin;

use App\Models\Page;
use App\Models\School;
use App\Models\PagesSEO;
use App\Models\Category;
use App\Models\PageSection;
use Illuminate\Support\Str;
use App\Models\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use App\Services\PageDuplicationService;
use App\Services\SeoAnalyzerService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class PagesController extends Controller
{
    public function __construct()
    {
        $this->middleware('long.running')->only(['store', 'update', 'duplicate']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $data['categories'] = Category::orderBy('name', 'asc')->get();
        $data['category_page_id'] = SiteSettings::pluck('categories')->first();
        $data['categories_pages_slug_base'] = SiteSettings::pluck('category_perma')->first();
        $data['pagesStatusEnabled'] = pages_status_enabled();
        Page::ensureVerifyCertificatePage();
        Page::ensureEventsVerifyCertificatePage();

        $section = cms_page_section_key($request->query('section'));
        $data['pageSection'] = $section;
        $data['pageSectionLabel'] = cms_page_section_label($section);
        $data['defaultParentId'] = cms_page_hub_id($section);
        $status = $data['pagesStatusEnabled'] ? 1 : null;
        $data['pages'] = $this->pagesForSection($section, $status);
        $data['parentPages'] = $this->pagesForSection($section, null);

        return view('admin.pages.index')->with($data);
    }

    public function disabledPages(Request $request)
    {
        $section = cms_page_section_key($request->query('section'));
        if (! pages_status_enabled()) {
            return redirect()
                ->route('pages.index', ['section' => $section === 'school' ? null : $section])
                ->with('error', 'Page disable is not active on the database yet. Run database/sql/add-pages-status-column.sql on the server, then try again.');
        }

        $data['categories'] = Category::orderBy('name', 'asc')->get();
        $data['category_page_id'] = SiteSettings::pluck('categories')->first();
        $data['categories_pages_slug_base'] = SiteSettings::pluck('category_perma')->first();
        $data['pagesStatusEnabled'] = true;
        $data['pageSection'] = $section;
        $data['pageSectionLabel'] = cms_page_section_label($section);
        $data['pages'] = $this->pagesForSection($section, 0);

        return view('admin.pages.disabled-pages')->with($data);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Page>
     */
    private function pagesForSection(string $section, ?int $status)
    {
        $section = cms_page_section_key($section);
        $query = Page::with(['parent', 'seo', 'faqs', 'createdBy', 'updatedBy']);
        if ($status !== null) {
            $query->where('status', $status);
        }

        $analyzer = app(SeoAnalyzerService::class);
        $lookup = Page::query()->get(['id', 'parent_id', 'url'])->keyBy('id');

        return $query
            ->orderByDesc('created_at')
            ->get()
            ->each(function (Page $page) use ($analyzer) {
                if ($page->seo) {
                    $page->seo_analysis = $analyzer->analyzeForTables($page->seo);
                }
            })
            ->filter(fn (Page $page) => cms_page_section($page, $lookup) === $section)
            ->values();
    }

    public function updateStatus(Request $request, $id)
    {
        if (! pages_status_enabled()) {
            return response()->json([
                'error' => 'Page disable is not active on the database yet. Run database/sql/add-pages-status-column.sql on the server.',
            ], 500);
        }

        $page = Page::findOrFail($id);
        $status = normalize_page_status($request->input('status'));
        $page->status = $status;
        $page->save();

        touch_content_audit($page);
        record_panel_activity(
            $status ? 'Page Enabled' : 'Page Disabled',
            ($page->page_name ?: $page->url) . ' — Status: ' . ($status ? 'Active' : 'Disable'),
            route('pages.edit', $page->id),
            $request
        );

        return response()->json(['success' => 'Page status updated successfully!']);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->normalizePageUrlInput($request);
        $validator = Validator::make($request->all(), [
            'page_name' => 'required|string|max:255',
            'url' => [
                'required',
                'regex:/^[a-z0-9-]+$/', // Only allows lowercase letters, numbers, and hyphens
                'max:255',
                Rule::unique('pages')->where(function ($query) use ($request) {
                    return $query->where('parent_id', $request->parent_id);
                }),
            ],
            'parent_id' => 'nullable|integer|exists:pages,id',
            'category_id' => 'nullable|integer|exists:categories,id',
            'status' => 'required|in:0,1',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $request->except('_token');
        $status = normalize_page_status($request->input('status'));
        $section = cms_page_section_key($request->input('page_section'));
        unset($data['status'], $data['page_section']);
        if ($section !== 'school' && empty($data['parent_id'])) {
            $hubId = cms_page_hub_id($section);
            if ($hubId) {
                $data['parent_id'] = $hubId;
            }
        }

        if (empty($data['url']) && ! empty($data['page_name'])) {
            $data['url'] = Page::slugFromName($data['page_name']);
        }

        $url = $data['url'];
        $baseUrl = $url;
        $suffix = 1;
        while (Page::where('url', $url)->where('parent_id', $data['parent_id'] ?? null)->exists()) {
            $url = $baseUrl . '-' . $suffix++;
        }
        $data['url'] = $url;

        $pageCreated = Page::create($data);
        assign_column_if_exists($pageCreated, 'status', $status);
        if ($pageCreated->isDirty()) {
            $pageCreated->save();
        }

        if ($pageCreated && ! pages_status_enabled()) {
            session()->flash('error', 'Page was created, but Active/Disabled status is not saved until database/sql/add-pages-status-column.sql is run on the server.');
        }

        if ($pageCreated) {
            save_editor_robots_for($pageCreated, $request, true);
            session()->flash('success', 'Page created. Add content sections and save.');
            record_panel_activity(
                'Page Created',
                $pageCreated->page_name ?: $pageCreated->url,
                route('pages.edit', $pageCreated->id),
                $request
            );
        } else {
            session()->flash('error', 'Failed to insert record!');
        }

        return redirect()->route('pages.edit', $pageCreated->id);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */

    public function edit($id)
    {
        $category_page_id = SiteSettings::pluck('categories')->first();

        $allpages = Page::whereNull('parent_id')->get();
        $page = Page::with('sections')->findOrFail($id);

        $page->sections = $page->sections
            ->sortBy('order')
            ->values()
            ->map(function ($section) {
                $raw = $section->data;
                $data = is_string($raw)
                    ? (json_decode($raw, true) ?? [])
                    : (is_array($raw) ? $raw : []);
                $data = strip_waf_captcha_html($data);
                if (! is_array($data)) {
                    $data = [];
                }

                if (empty($data['section_type']) && ! empty($section->section_type)) {
                    $data['section_type'] = $section->section_type;
                }
                $type = normalize_section_type_key((string) ($data['section_type'] ?? $section->section_type ?? ''))
                    ?? (string) ($data['section_type'] ?? $section->section_type ?? '');
                $section->section_type = $type;
                $data['section_type'] = $type;
                $section->data = $data;

                return $section;
            });

        // Same dedupe as the public homepage — editor was still loading duplicate Clients cards.
        if (function_exists('dedupe_cms_page_sections')) {
            $beforeIds = $page->sections->pluck('id')->filter()->all();
            $page->sections = dedupe_cms_page_sections($page->sections);
            $keepIds = $page->sections->pluck('id')->filter()->all();
            $dropIds = array_values(array_diff($beforeIds, $keepIds));
            // Drop only extra Clients / client-logo duplicates so one save does not leave ghosts.
            if ($dropIds !== []) {
                $extraClients = PageSection::query()
                    ->whereIn('id', $dropIds)
                    ->get()
                    ->filter(function ($section) {
                        $type = normalize_section_type_key((string) ($section->section_type ?? ''))
                            ?? (string) ($section->section_type ?? '');
                        if ($type === 'clients') {
                            return true;
                        }
                        $raw = $section->data;
                        $data = is_string($raw)
                            ? (json_decode($raw, true) ?? [])
                            : (is_array($raw) ? $raw : []);
                        $section->data = $data;
                        $section->section_type = $type;

                        return cms_section_looks_like_client_logos($section);
                    });
                if ($extraClients->isNotEmpty()) {
                    PageSection::whereIn('id', $extraClients->pluck('id')->all())->delete();
                }
            }
        }

        $meta = PagesSEO::where('page_id', $id)->first();

        $schools = School::orderBy('name', 'asc')->get();
        $categories = Category::orderBy('name', 'asc')->get();

        return view('admin.pages.edit', compact('page', 'meta', 'schools', 'categories', 'allpages', 'category_page_id'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $page = Page::findOrFail($id);
        $this->mergeSectionsPayload($request);
        $this->normalizePageUrlInput($request);

        $validator = Validator::make($request->all(), [
            'page_name' => 'required|string|max:255',
            'url' => [
                'required',
                'regex:/^[a-z0-9-]+$/', // Only allows lowercase letters, numbers, and hyphens
                'max:255',
                Rule::unique('pages', 'url')
                    ->ignore($id) // Ignore current page ID while checking uniqueness
                    ->where(function ($query) use ($request) {
                        return $query->where('parent_id', $request->parent_id);
                    }),
            ],
            'parent_id' => 'nullable|integer|exists:pages,id',
            'category_id' => 'nullable|integer|exists:categories,id',
            'status' => 'required|in:0,1',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $page->page_name = $request->input('page_name');
        $page->url = $request->input('url');
        $page->category_id = $request->input('category_id');
        $page->parent_id = $request->input('parent_id');

        if (pages_status_enabled()) {
            $page->status = normalize_page_status($request->input('status'));
        }

        if ($page->category_id) {
            $page->parent_id = null;
        }
        $page->save();
        save_editor_robots_for($page, $request, true);

        if (! pages_status_enabled()) {
            session()->flash('error', 'Page content saved, but Active/Disabled status is not saved until database/sql/add-pages-status-column.sql is run on the server.');
        }

        $page->load('sections');
        $existingSections = $page->sections->keyBy('id');
        $newSectionIds = [];

        if (! $request->has('sections')) {
            return redirect()->back()
                ->with('fail', 'Section data was not received. Please try saving again. If it keeps failing, contact support to raise post_max_size on the server.')
                ->withInput();
        }

        $sections = $request->input('sections');
        if (! is_array($sections)) {
            return redirect()->back()
                ->with('fail', 'Invalid section data received. Existing sections were kept unchanged.')
                ->withInput();
        }

        // Form keys must map to visual order (0, 1, 2...), not stale array indexes.
        $sections = array_values($sections);

        foreach ($sections as $order => $section) {
            if (! is_array($section)) {
                continue;
            }

            // Get the existing section based on ID (if available)
            $sectionId = $section['section_id'] ?? $section['id'] ?? null;
            $existingSection = null;
            if ($sectionId !== null && $sectionId !== '') {
                $existingSection = $existingSections->get($sectionId)
                    ?? $existingSections->get((int) $sectionId);
            }
            $oldData = $this->decodeSectionData($existingSection?->data);

            if (empty($section['section_type'])) {
                $section['section_type'] = $existingSection->section_type
                    ?? ($oldData['section_type'] ?? null);
            }

            $section['section_type'] = normalize_section_type_key($section['section_type'] ?? '')
                ?? ($section['section_type'] ?? null);

            // Preserve media from the submitted payload first, then fall back to stored data.
            // (Do not rely only on oldData — duplicated/reordered sections can miss a lookup.)
            if (isset($section['cards']) && is_array($section['cards'])) {
                foreach ($section['cards'] as $cardIndex => $card) {
                    if (! is_array($card)) {
                        continue;
                    }

                    $section['cards'][$cardIndex]['icon'] = $this->resolveMediaField(
                        $request,
                        "sections.{$order}.cards.{$cardIndex}.icon",
                        (string) ($card['icon_source'] ?? ''),
                        $card['icon'] ?? null,
                        $oldData['cards'][$cardIndex]['icon'] ?? null
                    );
                    $section['cards'][$cardIndex]['image'] = $this->resolveMediaField(
                        $request,
                        "sections.{$order}.cards.{$cardIndex}.image",
                        (string) ($card['image_source'] ?? ''),
                        $card['image'] ?? null,
                        $oldData['cards'][$cardIndex]['image'] ?? null
                    );
                }
            }

            if (isset($section['list_items']) && is_array($section['list_items'])) {
                foreach ($section['list_items'] as $itemIndex => $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $section['list_items'][$itemIndex]['icon'] = $this->resolveMediaField(
                        $request,
                        "sections.{$order}.list_items.{$itemIndex}.icon",
                        (string) ($item['icon_source'] ?? ''),
                        $item['icon'] ?? null,
                        $oldData['list_items'][$itemIndex]['icon'] ?? null
                    );
                }
            }

            $section['image'] = $this->resolveMediaField(
                $request,
                "sections.{$order}.image",
                (string) ($section['image_source'] ?? ''),
                $section['image'] ?? null,
                $oldData['image'] ?? null
            );
            $section['icon'] = $this->resolveMediaField(
                $request,
                "sections.{$order}.icon",
                (string) ($section['icon_source'] ?? ''),
                $section['icon'] ?? null,
                $oldData['icon'] ?? null
            );

            foreach (['image_alt', 'icon_alt'] as $altField) {
                if (trim((string) ($section[$altField] ?? '')) === '' && ! empty($oldData[$altField])) {
                    $section[$altField] = $oldData[$altField];
                }
            }

            if (isset($section['cards'])) {
                foreach ($section['cards'] as $cardIndex => $card) {
                    foreach (['image_alt', 'icon_alt'] as $altField) {
                        $submitted = trim((string) ($section['cards'][$cardIndex][$altField] ?? ''));
                        $previous = $oldData['cards'][$cardIndex][$altField] ?? null;
                        if ($submitted === '' && ! empty($previous)) {
                            $section['cards'][$cardIndex][$altField] = $previous;
                        }
                    }
                }
            }

            // Reverse-sync Alternative Text / Title / Caption / Description into Media library.
            if (function_exists('sync_media_asset_from_path')) {
                if (! empty($section['image'])) {
                    sync_media_asset_from_path($section['image'], [
                        'alt' => $section['image_alt'] ?? null,
                        'title' => $section['image_title'] ?? null,
                        'caption' => $section['image_caption'] ?? null,
                        'description' => $section['image_description'] ?? null,
                    ]);
                }
                if (! empty($section['icon']) && ! empty($section['icon_alt'])) {
                    sync_media_asset_from_path($section['icon'], [
                        'alt' => $section['icon_alt'],
                    ]);
                }
                if (! empty($section['cards']) && is_array($section['cards'])) {
                    foreach ($section['cards'] as $card) {
                        if (! is_array($card)) {
                            continue;
                        }
                        if (! empty($card['image'])) {
                            sync_media_asset_from_path($card['image'], [
                                'alt' => $card['image_alt'] ?? null,
                                'title' => $card['image_title'] ?? null,
                                'caption' => $card['image_caption'] ?? null,
                                'description' => $card['image_description'] ?? null,
                            ]);
                        }
                        if (! empty($card['icon']) && ! empty($card['icon_alt'])) {
                            sync_media_asset_from_path($card['icon'], [
                                'alt' => $card['icon_alt'],
                            ]);
                        }
                    }
                }
            }

            if (empty($section['section_type'])) {
                continue;
            }

            $section = normalize_section_backgrounds(strip_waf_captcha_html($section));
            if (($section['section_type'] ?? '') === 'event-cards') {
                $section['default_types'] = $this->normalizeEventCardChoices($section['default_types'] ?? []);
                $section['default_topics'] = $this->normalizeEventCardChoices($section['default_topics'] ?? []);
            }

            $sectionPayload = [
                'order' => $order,
                'section_type' => $section['section_type'],
                'data' => json_encode($section, JSON_PRETTY_PRINT),
            ];

            if ($sectionId) {
                $savedSection = PageSection::updateOrCreate(
                    ['id' => $sectionId, 'page_id' => $id],
                    $sectionPayload
                );
            } else {
                $savedSection = PageSection::create(array_merge(['page_id' => $id], $sectionPayload));
            }

            // Track updated sections
            $newSectionIds[] = $savedSection->id;
        }

        // Delete removed sections. Trust the editor when it sends the full remaining list.
        $sectionsToDelete = $existingSections->keys()->diff($newSectionIds);
        $existingCount = $existingSections->count();
        $incomingCount = count($newSectionIds);
        $visibleCount = (int) $request->input('sections_visible_count', -1);
        $editorComplete = $request->boolean('sections_editor_complete');
        $payloadTrusted = $editorComplete && $visibleCount >= 0 && $incomingCount === $visibleCount;

        if ($sectionsToDelete->isNotEmpty() && $existingCount > 0 && ! $payloadTrusted) {
            $wouldDeleteCount = $sectionsToDelete->count();
            $looksLikePartialSave = $incomingCount < $existingCount
                && ($wouldDeleteCount > 1 || $incomingCount < (int) ceil($existingCount * 0.5));

            if ($looksLikePartialSave) {
                return redirect()->back()
                    ->with(
                        'fail',
                        'Save blocked to protect page content. The editor only sent '
                        . $incomingCount . ' of ' . $existingCount
                        . ' sections (missing sections were not deleted). Refresh the page, confirm all sections are visible, then save again.'
                    )
                    ->withInput();
            }
        }

        PageSection::whereIn('id', $sectionsToDelete)->delete();

        $page->refresh();
        touch_content_audit($page);
        record_panel_activity(
            'Page Updated',
            $page->page_name ?: $page->url,
            route('pages.edit', $page->id),
            $request
        );

        return redirect()
            ->route('pages.edit', $page->id)
            ->with('success', 'Page saved successfully.');
    }

    private function normalizePageUrlInput(Request $request): void
    {
        $url = strtolower(trim((string) $request->input('url')));
        $url = trim(str_replace('\\', '/', $url), '/');
        if (str_contains($url, '/')) {
            $url = (string) basename($url);
        }
        $url = Str::slug($url);
        $request->merge(['url' => $url]);
    }

    private function mergeSectionsPayload(Request $request): void
    {
        $sections = $this->decodeSectionsPayload((string) $request->input('sections_payload', ''));
        if ($sections === null) {
            return;
        }

        $request->merge(['sections' => $sections]);
    }

    /**
     * @return list<string>
     */
    private function normalizeEventCardChoices(mixed $raw): array
    {
        if (is_string($raw) && trim($raw) !== '') {
            $raw = preg_split('/\s*,\s*/', $raw) ?: [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $values = [];
        foreach ($raw as $value) {
            if (is_array($value)) {
                continue;
            }
            $value = trim((string) $value);
            if ($value !== '') {
                $values[] = $value;
            }
        }

        return array_values(array_unique($values));
    }

    private function decodeSectionData(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Keep existing media unless the editor explicitly removes it or uploads a replacement.
     */
    private function resolveMediaField(
        Request $request,
        string $fileKey,
        string $source,
        mixed $submitted,
        mixed $previous
    ): ?string {
        if ($source === 'remove') {
            return null;
        }

        // Save the uploaded file even if the editor radio did not arrive with the payload.
        if ($request->hasFile($fileKey)) {
            $uploadedFile = $request->file($fileKey);
            if ($uploadedFile && $uploadedFile->isValid()) {
                $filename = generateFileName($uploadedFile);
                public_upload_move($uploadedFile, public_path('images/library'), $filename);

                return $filename;
            }
        }

        return $this->preferMediaValue($submitted, $previous);
    }

    private function preferMediaValue(mixed $submitted, mixed $previous): ?string
    {
        foreach ([$submitted, $previous] as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }
            $value = trim($candidate);
            if ($value !== '' && strtolower($value) !== 'null') {
                return $value;
            }
        }

        return null;
    }

    private function decodeSectionsPayload(string $payload): ?array
    {
        if ($payload === '') {
            return null;
        }

        // URL-encoded form posts turn base64 "+" into spaces — restore before decode.
        $normalized = strtr(str_replace(' ', '+', $payload), '-_', '+/');
        $padding = strlen($normalized) % 4;
        if ($padding > 0) {
            $normalized .= str_repeat('=', 4 - $padding);
        }

        $json = base64_decode($normalized, true);
        if ($json === false) {
            return null;
        }

        $sections = json_decode($json, true);

        return is_array($sections) ? $sections : null;
    }


    public function duplicate(string $id, PageDuplicationService $duplicator)
    {
        $source = Page::findOrFail($id);
        $copy = $duplicator->duplicate($source);

        session()->flash(
            'success',
            'Page duplicated as a draft: "' . $copy->page_name . '". Original page was not changed.'
        );

        return redirect()->route('pages.edit', $copy->id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $page = Page::findOrFail($id);
        $pageLabel = $page->page_name ?: $page->url;
        $wasDisabled = pages_status_enabled() && (int) ($page->status ?? 1) === 0;
        $section = function_exists('cms_page_section') ? cms_page_section($page) : 'school';

        $page->sections()->delete();
        $page->seo()->delete();
        $result = $page->delete();

        if ($result) {
            record_panel_activity(
                'Page Deleted',
                $pageLabel . ($wasDisabled ? ' (was disabled)' : ''),
                route('pages.index', $section === 'school' ? [] : ['section' => $section]),
                request()
            );
            session()->flash('sucess', 'Record deleted successfullly!');
        } else {
            session()->flash('failed', 'Failed to delete Record');
        }

        return redirect()->route('pages.index', $section === 'school' ? [] : ['section' => $section]);
    }
}