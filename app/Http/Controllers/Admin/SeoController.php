<?php

namespace App\Http\Controllers\Admin;

use App\Models\Page;
use App\Models\PagesSEO;
use App\Models\SiteSettings;
use App\Services\SeoAnalyzerService;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class SeoController extends Controller
{
    public function __construct()
    {
        $this->middleware('long.running')->only(['edit', 'analyzePreview']);
        $this->middleware(function ($request, $next) {
            ensure_seo_focus_keyword_column_exists();
            ensure_seo_thumbnail_alt_column_exists();
            if (function_exists('ensure_seo_event_id_column_exists')) {
                ensure_seo_event_id_column_exists();
            }

            return $next($request);
        });
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $with = [
            'page:id,page_name,url,parent_id,category_id',
            'page.parent:id,url',
            'course.dynamicLabel',
            'course.courseFaq',
            'createdBy:id,username,email',
            'updatedBy:id,username,email',
        ];
        if (function_exists('ensure_seo_event_id_column_exists') && ensure_seo_event_id_column_exists()) {
            $with[] = 'event:id,title,slug,status';
        }
        $query = PagesSEO::query()->with($with);

        if ($request->filled('name')) {
            $query->where('title', 'LIKE', '%' . $request->name . '%');
        }

        if ($request->filled('type')) {
            if ($request->type === 'page') {
                $query->whereNotNull('page_id');
            } elseif ($request->type === 'course') {
                $query->whereNotNull('course_id');
            } elseif ($request->type === 'event') {
                $query->whereNotNull('event_id');
            }
        }

        $analyzer = app(SeoAnalyzerService::class);
        // Avoid timeouts on large databases:
        // - don't eager-load full page sections for every row
        // - don't run live verification for every row on the listing
        // - cap the default list size (filters can still narrow results)
        if (! $request->filled('name') && ! $request->filled('type')) {
            $query->limit(200);
        }

        $data['pages_seo'] = $query
            ->orderByDesc('id')
            ->get()
            ->each(function (PagesSEO $pageSeo) use ($analyzer) {
                $pageSeo->seo_analysis = $analyzer->analyzeForTables($pageSeo);
            });

        $data['category_perma'] = SiteSettings::value('category_perma') ?? 'category';

        return view('admin.seo.index')->with($data);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $data['all_pages'] = Page::whereDoesntHave('seo')->get();
        return view('admin.seo.create')->with($data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate(seo_validation_rules());

        $data = seo_prepare_save_data($request->except('_token'));
        if ($request->has('course_id')) {
            $data['course_id'] = $request->input('course_id');
            $data['page_id'] = NULL;
        } elseif ($request->has('page_id')) {
            $data['page_id'] = $request->input('page_id');
            $data['course_id'] = NULL;
        } elseif ($request->has('event_id')) {
            $data['event_id'] = $request->input('event_id');
            $data['page_id'] = NULL;
            $data['course_id'] = NULL;
        }
        if ($request->hasFile('thumbnail')) {

            $file = $request->file('thumbnail');
            $fileName = $file->getClientOriginalName();
            $destinationPath = public_path('images/seo');
            if (! is_dir($destinationPath)) {
                @mkdir($destinationPath, 0755, true);
            }
            public_upload_move($file, $destinationPath, $fileName);
            $data['thumbnail'] = '/images/seo/' . $fileName;
        }
        $pages_seo = PagesSEO::create($data);

        if ($pages_seo) {
            if ($pages_seo->event_id) {
                $event = \App\Models\Event::query()->find($pages_seo->event_id);
                if ($event) {
                    $event->syncSeoFromRecord($pages_seo);
                }
            }
            touch_content_audit($pages_seo);
            log_panel_seo_activity($pages_seo, 'SEO Created');
            session()->flash('sucess', 'Record Added successfullly!');
            if ($pages_seo->event_id) {
                return redirect()->route('admin.events.index');
            }
            return redirect()->route('courses-pages-seo.index');
        }else{
            session()->flash('sucess', 'Failed to insert Record!');
            return redirect()->route('courses-pages-seo.index');
        }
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
    public function edit(string $id)
    {
        $data['page_seo'] = PagesSEO::with(['page.sections', 'course.dynamicLabel', 'course.courseFaq', 'event'])->findOrFail($id);
        $data['seo_analysis'] = app(SeoAnalyzerService::class)->analyzeForEdit($data['page_seo']);
        return view('admin.seo.edit')->with($data);
    }

    public function analyzePreview(Request $request, string $id)
    {
        $seo = PagesSEO::with(['page.sections', 'course.dynamicLabel', 'course.courseFaq', 'event'])->findOrFail($id);

        $seo->fill($request->only(['title', 'meta_description', 'focus_keyword', 'keywords', 'thumbnail_alt']));

        return response()->json(app(SeoAnalyzerService::class)->analyze($seo, false));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate(seo_validation_rules());

        $page_seo = PagesSEO::findOrFail($id);

        $data = seo_prepare_save_data($request->except('_token', '_method'));
        // dd($request->toArray());
        if ($request->hasFile('thumbnail_img')) {
            $file = $request->file('thumbnail_img');
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();
            $slug = Str::slug($originalName) . '-' . time();
            $fileName = $slug . '.' . $extension;
            $destinationPath = public_path('images/seo');
            if (! is_dir($destinationPath)) {
                @mkdir($destinationPath, 0755, true);
            }
            public_upload_move($file, $destinationPath, $fileName);
            $data['thumbnail'] = '/images/seo/' . $fileName;
        } elseif ($request->filled('thumbnail_img_path')) {
            $data['thumbnail'] = $request->input('thumbnail_img_path');
        }

        $pages_seo_updated = $page_seo->update($data);
        $page_seo = $page_seo->fresh();
        app(SeoAnalyzerService::class)->clearAnalysisCache($page_seo);

        // Course SEO Thumbnail is what editors often update — keep the live hero banner in sync.
        if ($pages_seo_updated && $page_seo->course_id && ! empty($page_seo->thumbnail)) {
            $course = \App\Models\Course::query()->with('dynamicLabel')->find($page_seo->course_id);
            $label = $course?->dynamicLabel;
            if ($label) {
                $normalizedThumb = function_exists('normalize_public_media_relative_path')
                    ? normalize_public_media_relative_path($page_seo->thumbnail)
                    : null;
                $bannerPath = $normalizedThumb
                    ? '/' . ltrim($normalizedThumb, '/')
                    : (string) $page_seo->thumbnail;
                if ($bannerPath !== '' && (string) ($label->banner_image ?? '') !== $bannerPath) {
                    $label->banner_image = $bannerPath;
                    $label->save();
                    if (function_exists('refresh_public_image_derivatives')) {
                        refresh_public_image_derivatives($bannerPath);
                    }
                }
            }
        }

        if ($pages_seo_updated) {
            touch_content_audit($page_seo);
            log_panel_seo_activity($page_seo, 'SEO Updated');
            session()->flash('sucess', 'Record updated successfully!');
        } else {
            session()->flash('failed', 'Failed to update record!');
        }

        if ($page_seo->event_id) {
            $event = \App\Models\Event::query()->find($page_seo->event_id);
            if ($event) {
                $event->syncSeoFromRecord($page_seo);
            }

            return redirect()->route('admin.events.index');
        }

        if ($page_seo->course_id) {
            return redirect()->route('admin.courses');
        }

        return redirect()->route('courses-pages-seo.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //return $id;
        $page_seo = PagesSEO::findOrFail($id);
        $page_seo->loadMissing(['page', 'course']);
        $del_page_seo = $page_seo->delete();
        if ($del_page_seo) {
            log_panel_seo_activity($page_seo, 'SEO Deleted');
            session()->flash('sucess', 'Record deleted successfullly!');
            
        }else{
            session()->flash('failed', 'Failed to delete Record');
        }
        return redirect()->route('courses-pages-seo.index');

    }
}
