<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Client;
use App\Models\Page;
use App\Models\User;
use App\Models\School;
use App\Models\SiteSettings;
use App\Models\PageSection;
use Illuminate\Support\Facades\DB;
use App\Models\CourseAgenda;
use App\Models\Country;

class WelcomeController extends Controller
{
    public function index()
    {
        $siteSetting = SiteSettings::first();
        $homepageId = $siteSetting ? $siteSetting->home : null;

        $page = Page::where('id', $homepageId)->firstOrFail();
        $page = $this->hydratePageSections($page);
        $page = $this->fillMissingPathBannerImage($page);

        return view('welcome', compact('page'));
    }

    public function pages($slug = null)
    {
        $slugNorm = trim(str_replace('\\', '/', (string) $slug), '/');
        if ($slugNorm === 'journal' || str_starts_with($slugNorm, 'journal/')
            || $slugNorm === 'academic-journal' || str_starts_with($slugNorm, 'academic-journal/')
            || $slugNorm === 'consulting' || str_starts_with($slugNorm, 'consulting/')) {
            try {
                // Idempotent: short URL migrate + CellPress-style menus/pages (no Enquire).
                app(\App\Services\PathSectionSetupService::class)->ensureDefaults();
            } catch (\Throwable $e) {
                // continue — page resolve still attempted
            }
        }

        $siteSetting = SiteSettings::first();
        $homepageId = $siteSetting ? $siteSetting->home : null;
        $category_perma = $siteSetting->category_perma ?? 'category';

        $breadcrumb = [['title' => 'Home', 'url' => route('welcome')]];

        if (empty($slug)) {
            if (!$homepageId) {
                abort(404);
            }
            $page = Page::findOrFail($homepageId);
        } else {
            $slug = trim(str_replace('\\', '/', (string) $slug), '/');
            $slugParts = explode('/', $slug);
            $pageSlug = (string) end($slugParts);

            // Resolve by full path so /events does not pick research/events.
            $page = $this->resolvePageBySlug($slug);
            if (!$page) {
                $course = Course::where('slug', $pageSlug)->first();
                if ($course) {
                    return redirect()->route('course.details', $course->slug, 301);
                }
                if (Category::where('slug', $pageSlug)->exists()) {
                    return redirect('/subject/' . $pageSlug, 301);
                }
                abort(404);
            }
            if (in_array(strtolower($pageSlug), ['page-not-found', 'home'], true)) {
                abort(404);
            }

            $preferred = trim((string) $page->full_url, '/');
            if ($preferred !== '' && strcasecmp($slug, $preferred) !== 0) {
                return redirect('/' . $preferred, 301);
            }

            $breadcrumb[] = ['title' => $page->page_name, 'url' => url($page->full_url)];
        }

        $page = $this->hydratePageSections($page);
        $page = $this->fillMissingPathBannerImage($page);

        return view('welcome', compact('page', 'breadcrumb'));
    }

    public function categoryDetails($categoryPerma, $slug)
    {
        $siteSetting = SiteSettings::first();
        $expectedPerma = $siteSetting->category_perma ?? 'category';

        if ($categoryPerma !== $expectedPerma) {
            return $this->pages($categoryPerma . '/' . $slug);
        }

        $breadcrumb = [['title' => 'Home', 'url' => route('welcome')]];

        $basePageId = $siteSetting->categories ?? null;
        if ($basePageId) {
            $basePage = Page::find($basePageId);
            if ($basePage) {
                $breadcrumb[] = ['title' => $basePage->page_name, 'url' => url($basePage->full_url)];
            }
        }

        $page = $this->resolvePageBySlug($slug);
        if (!$page) {
            if (Category::where('slug', $slug)->exists()) {
                return redirect('/subject/' . $slug, 301);
            }
            abort(404);
        }

        $breadcrumb[] = ['title' => $page->page_name, 'url' => url($page->full_url)];
        $page = $this->hydratePageSections($page);

        return view('welcome', compact('page', 'breadcrumb'));
    }

    private function resolvePageBySlug(string $slug): ?Page
    {
        if (function_exists('resolve_public_page_by_path')) {
            return resolve_public_page_by_path($slug);
        }

        $path = trim(str_replace('\\', '/', $slug), '/');
        $parts = $path === '' ? [] : explode('/', $path);
        $leaf = $parts === [] ? $path : (string) end($parts);

        $query = Page::query()->where('url', $leaf);

        if (\Illuminate\Support\Facades\Schema::hasColumn('pages', 'status')) {
            $query->where('status', 1);
        }

        $candidates = $query
            ->with('parent')
            ->withCount('sections')
            ->orderByDesc('sections_count')
            ->orderByDesc('id')
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $exact = $candidates->first(function ($page) use ($path) {
            return strcasecmp(trim((string) $page->full_url, '/'), $path) === 0;
        });
        if ($exact) {
            return $exact;
        }

        if (count($parts) > 1) {
            return null;
        }

        return $candidates->first();
    }

    private function hydratePageSections(Page $page): Page
    {
        $page->load('sections');

        try {
            app(\App\Services\PageFeeStructureService::class)->ensureTables();
            $page->load([
                'feeServices' => fn ($q) => $q->where('is_visible', true)->orderBy('sort_order'),
                'feeServices.categories' => fn ($q) => $q->where('is_visible', true)->orderBy('sort_order'),
                'feeServices.categories.packages' => fn ($q) => $q->where('showonwebsite', true)->where('status', true)->orderBy('priority'),
            ]);
            $page->setAttribute('pageFeeServices', $page->feeServices);
            $page->setAttribute('pageFeeHeading', $page->fee_heading ?: 'Fee Update in Page');
        } catch (\Throwable $e) {
            $page->setAttribute('pageFeeServices', collect());
            $page->setAttribute('pageFeeHeading', 'Fee Update in Page');
        }

        $page->sections = $page->sections->sortBy('order')->values()->map(function ($section) {
            $decoded = is_string($section->data) ? json_decode($section->data, true) : $section->data;
            $section->data = is_array($decoded) ? $decoded : [];

            if (empty($section->section_type)) {
                $section->section_type = $section->data['section_type'] ?? null;
            }

            if (! empty($section->section_type) && is_string($section->section_type)) {
                $section->section_type = normalize_section_type_key($section->section_type) ?? $section->section_type;
            }

            if ($section->section_type === 'category' && isset($section->data['category'])) {
                $orderBy = explode(',', $section->data['orderby']);
                $orderColumn = $orderBy[0] ?? 'id';
                $orderDirection = $orderBy[1] ?? 'asc';

                $section->categoryDetails = Category::with([
                    'courses' => function ($query) use ($orderColumn, $orderDirection) {
                        $query->select('courses.id', 'courses.title', 'courses.slug', 'courses.thumbnail', 'courses.subject_id')
                            ->orderBy($orderColumn, $orderDirection);
                    }
                ])
                    ->where('id', $section->data['category'])
                    ->first();
            }

            if ($section->section_type === 'clients') {
                $section->clientDetails = Client::where('active', '1')->orderBy('id', 'asc')->get();
            }

            return $section;
        });

        if (function_exists('dedupe_cms_page_sections')) {
            $page->sections = dedupe_cms_page_sections($page->sections);
        }

        return $page;
    }

    /**
     * When a path page banner has no image, use the saved banner image from that path home page.
     */
    private function fillMissingPathBannerImage(Page $page): Page
    {
        $fullUrl = trim((string) ($page->full_url ?? ''), '/');
        $hub = explode('/', $fullUrl)[0] ?? '';
        if (! in_array($hub, ['events', 'journal', 'consulting'], true)) {
            return $page;
        }

        $banner = $page->sections->first(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });
        if (! $banner || $this->sectionHasDisplayableBannerImage($banner)) {
            return $page;
        }

        $hubPage = function_exists('resolve_public_page_by_path')
            ? resolve_public_page_by_path($hub)
            : null;
        if (! $hubPage || (int) $hubPage->id === (int) $page->id) {
            return $page;
        }

        $hubPage = $this->hydratePageSections($hubPage);
        $hubBanner = $hubPage->sections->first(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });
        if (! $hubBanner || ! $this->sectionHasDisplayableBannerImage($hubBanner)) {
            return $page;
        }

        $data = is_array($banner->data) ? $banner->data : [];
        $hubData = is_array($hubBanner->data) ? $hubBanner->data : [];
        $data['image'] = $hubData['image'];
        if (empty($data['image_alt']) && ! empty($hubData['image_alt'])) {
            $data['image_alt'] = $hubData['image_alt'];
        }
        $banner->data = $data;

        return $page;
    }

    private function sectionHasDisplayableBannerImage($section): bool
    {
        $data = is_array($section->data ?? null) ? $section->data : [];
        $image = $data['image'] ?? null;
        if (is_array($image)) {
            $image = $image['path'] ?? $image['url'] ?? $image['image'] ?? null;
        }
        if (! is_string($image) || trim($image) === '' || strtolower(trim($image)) === 'null') {
            return false;
        }
        if (function_exists('displayable_media_url')) {
            return (bool) displayable_media_url($image);
        }

        return function_exists('media_url') && (bool) media_url($image);
    }

    private function getPageIdFromSlug($slug)
    {
        return Page::where('url', $slug)->value('id');
    }

    public function agenda_search(Request $request)
    {
        try {
            $search = $request->only([
                'course',
                'subject',
                'class_type',
                'date_range',
                'country',
                'city',
                'school',
                'category',
                'keyword'
            ]);

            $query = CourseAgenda::query()
                ->with([
                    'course:id,title,slug',
                    'course.categories:id,name',
                    'course.categories.schools:id,name',
                    'country:id,name'
                ])
                ->whereDate('from', '>', now());

            // Filter by Course
            if ($request->filled('course')) {
                $query->where('course_id', $search['course']);
            }

            // Filter by Subject
            if ($request->filled('subject')) {
                $query->where('subject', 'like', '%' . $search['subject'] . '%');
            }

            // Filter by Class Type
            if ($request->filled('class_type') && !empty($search['class_type'])) {
                $type = $search['class_type'];
                $stored = array_search($type, CourseAgenda::deliveryTypeOptions(), true);
                $query->where('delivery_type', $stored !== false ? $stored : $type);
            }

            // Filter by Date Range
            if (!empty($search['date_range'])) {
                [$dateFrom, $dateTo] = explode(' to ', $search['date_range']);
                $query->whereDate('from', '>=', $dateFrom)
                    ->whereDate('to', '<=', $dateTo);
            }

            // Filter by Country
            if ($request->filled('country') && $search['country'] != '0') {
                $query->where('country_id', $search['country']);
            }

            // Filter by City
            if ($request->filled('city')) {
                $query->where('city', 'like', '%' . $search['city'] . '%');
            }

            // Filter by Category (via relationship)
            if ($request->filled('category')) {
                $query->whereHas('course.categories', function ($q) use ($search) {
                    $q->where('categories.id', $search['category']);
                });
            }

            // Filter by School
            if ($request->filled('school')) {
                $query->whereHas('course.categories.schools', function ($q) use ($search) {
                    $q->where('schools.id', $search['school']);
                });
            }

            // Filter by Keyword
            if ($request->filled('keyword')) {
                $keyword = $request->keyword;

                $query->where(function ($q) use ($keyword) {
                    $q->where('subject', 'like', "%{$keyword}%")
                        ->orWhere('delivery_type', 'like', "%{$keyword}%")
                        ->orWhere('city', 'like', "%{$keyword}%")
                        ->orWhere('description', 'like', "%{$keyword}%")
                        ->orWhereHas('course', function ($q2) use ($keyword) {
                            $q2->where('title', 'like', "%{$keyword}%");
                        })
                        ->orWhereHas('course.categories', function ($q3) use ($keyword) {
                            $q3->where('name', 'like', "%{$keyword}%");
                        })
                        ->orWhereHas('course.categories.schools', function ($q4) use ($keyword) {
                            $q4->where('name', 'like', "%{$keyword}%");
                        })
                        ->orWhereHas('country', function ($q5) use ($keyword) {
                            $q5->where('name', 'like', "%{$keyword}%");
                        });

                    foreach (CourseAgenda::deliveryTypeOptions() as $stored => $label) {
                        if (stripos($label, $keyword) !== false || stripos($stored, $keyword) !== false) {
                            $q->orWhere('delivery_type', $stored);
                        }
                    }
                });
            }

            // Sorting Logic
            $sortableFields = ['school', 'category', 'course', 'subject', 'deliveryType', 'location', 'dates'];
            $sortBy = $request->input('sort_by');
            $sortDir = $request->input('sort_dir', 'asc');

            if (in_array($sortBy, $sortableFields)) {
                switch ($sortBy) {
                    case 'course':
                        $query->join('courses', 'courses.id', '=', 'course_agendas.course_id')
                            ->orderBy('courses.title', $sortDir)
                            ->select('course_agendas.*');
                        break;

                    case 'subject':
                        $query->orderBy('subject', $sortDir);
                        break;

                    case 'deliveryType':
                        $query->orderBy('delivery_type', $sortDir);
                        break;

                    case 'location':
                        $query->orderBy('city', $sortDir);
                        break;

                    case 'dates':
                        $query->orderBy('from', $sortDir);
                        break;

                    case 'category':
                        $query->join('courses', 'courses.id', '=', 'course_agendas.course_id')
                            ->join('category_course', 'courses.id', '=', 'category_course.course_id')
                            ->join('categories', 'categories.id', '=', 'category_course.category_id')
                            ->orderBy('categories.name', $sortDir)
                            ->select('course_agendas.*')
                            ->distinct();
                        break;

                    case 'school':
                        $query->join('courses', 'courses.id', '=', 'course_agendas.course_id')
                            ->join('category_course', 'courses.id', '=', 'category_course.course_id')
                            ->join('categories', 'categories.id', '=', 'category_course.category_id')
                            ->join('school_category', 'categories.id', '=', 'school_category.category_id')
                            ->join('schools', 'schools.id', '=', 'school_category.school_id')
                            ->orderBy('schools.name', $sortDir)
                            ->select('course_agendas.*')
                            ->distinct();
                        break;
                }
            } else {
                $query->orderBy('from');
            }

            $results = $query->limit(50)->get();

            // Return HTML Partial
            $html = view('partials.agenda_results', compact('results'))->render();
            return response()->json(['html' => $html]);

        } catch (\Exception $e) {
            // Log the exception
            \Log::error('Error in agenda search: ' . $e->getMessage());

            // Return a proper error response
            return response()->json(['error' => 'Error in agenda search: ' . $e->getMessage()], 500);
        }
    }

    public function search(Request $request)
    {
        $query = $request->input('q');

        $siteSetting = SiteSettings::first();
        $searchId = $siteSetting ? $siteSetting->search : null;

        $page = Page::where('id', $searchId)->first();

        if ($page) {
            $page->load('sections');
            $page->sections = $page->sections->sortBy('order')->values()->map(function ($section) {
                $section->data = json_decode($section->data, true);

                if ($section->section_type === 'category' && isset($section->data['category'])) {
                    $orderBy = explode(',', $section->data['orderby']);
                    $orderColumn = $orderBy[0] ?? 'id';
                    $orderDirection = $orderBy[1] ?? 'asc';

                    $paginationCount = $section->data['pagination'] == 1
                        ? 6
                        : ($section->data['pagination_num'] ?? 10);

                    $section->categoryDetails = Category::with([
                        'courses' => function ($query) use ($orderColumn, $orderDirection) {
                            $query->select('courses.id', 'courses.title', 'courses.slug', 'courses.thumbnail', 'courses.subject_id')
                                ->orderBy($orderColumn, $orderDirection);
                        }
                    ])
                        ->where('id', $section->data['category'])
                        ->first();
                }

                if ($section->section_type === 'clients') {
                    $section->clientDetails = Client::where('active', '1')->orderBy('id', 'asc')->get();
                }

                return $section;
            });
        } else {
            $page = new \stdClass();
            $page->sections = collect([
                (object) [
                    'section_type' => 'search-section',
                    'order' => 0,
                    'data' => [],
                ],
            ]);
        }

        $courses = Course::query();

        if ($query) {
            $courses->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('short_name', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%")
                    ->orWhere('short_description', 'like', "%{$query}%");
            });
        }

        $results = $courses->get();

        return view('welcome', compact('page', 'results', 'query'));
    }

    public function instructorDetails($id) {
        User::ensureInstructorExtraColumns();

        $instructor = User::with(['countryarray:iso_code,name'])
            ->where('approved', 1)
            ->where('is_on_web', 1)
            ->where('id', $id)
            ->whereHas('roles', fn($q) => $q->where('name', 'instructor'))
            ->first();

        if (! $instructor) {
            abort(404, 'Instructor not found or not approved.');
        }

        $instructor->setRelation('courses', courses_for_instructor((int) $id));

        $ratingService = app(\App\Services\InstructorRatingService::class);
        $publicScore = $ratingService->scoreForInstructor((int) $id, true);
        $publicReviews = collect();
        if (($publicScore['count'] ?? 0) > 0) {
            $publicReviews = \App\Models\InstructorStudentReview::query()
                ->with('student:id,name')
                ->forInstructor((int) $id)
                ->published()
                ->orderByDesc('updated_at')
                ->limit(12)
                ->get();
        }

        return view('instructor-profile', compact('instructor', 'publicScore', 'publicReviews'));
    }

    public function faculty_search(Request $request)
    {
        User::ensureInstructorExtraColumns();
        User::ensureLatLngColumns();

        $search = $request->only([
            'course', 'country', 'city', 'name', 'education', 'professional_qualification', 'specialisation',
            'avail_day', 'avail_period',
            'keyword', 'distance_km', 'lat', 'lng',
        ]);

        $query = User::with('countryarray:iso_code,name')
            ->where('approved', 1)
            ->where('is_on_web', 1)
            ->whereHas('roles', function ($q) {
                $q->where('name', 'instructor');
            });

        if ($request->filled('course')) {
            $course = \App\Models\Course::find($request->course);
            $instructorIds = $course ? course_instructor_ids($course) : [];

            if ($instructorIds !== []) {
                $query->whereIn('id', $instructorIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        // Filter by Country
        if ($request->filled('country') && $search['country'] != '0') {
            $query->where('country', $search['country']);
        }

        if ($request->filled('name')) {
            $name = trim((string) $request->input('name'));
            $query->where('name', 'like', "%{$name}%");
        }

        if ($request->filled('city')) {
            $city = trim((string) $request->input('city'));
            $query->where('city', 'like', "%{$city}%");
        }

        if ($request->filled('specialisation')) {
            $specialisation = trim((string) $request->input('specialisation'));
            $query->where('expertise', 'like', "%{$specialisation}%");
        }

        if ($request->filled('education')) {
            $education = trim((string) $request->input('education'));
            $query->where('education', 'like', "%{$education}%");
        }

        if ($request->filled('professional_qualification')) {
            $pq = trim((string) $request->input('professional_qualification'));
            $query->where('professional_qualifications', 'like', "%{$pq}%");
        }

        $availDay = trim((string) $request->input('avail_day', ''));
        $availPeriod = trim((string) $request->input('avail_period', ''));
        $dayKeys = array_keys(User::teachingAvailabilityDays());
        $slotKeys = array_keys(User::teachingAvailabilitySlots());
        if ($availDay !== '' && ! in_array($availDay, $dayKeys, true)) {
            $availDay = '';
        }
        if ($availPeriod !== '' && ! in_array($availPeriod, $slotKeys, true)) {
            $availPeriod = '';
        }
        if ($availDay !== '' || $availPeriod !== '') {
            $query->whereNotNull('availability')
                ->where('availability', '!=', '')
                ->where('availability', '!=', '[]')
                ->where('availability', '!=', '{}');
        }

        // Legacy combined keyword (kept for older bookmarks / forms)
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $countryCodes = Country::query()
                ->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                        ->orWhere('iso_code', 'like', "%{$keyword}%");
                })
                ->pluck('iso_code')
                ->all();

            $query->where(function ($q) use ($keyword, $countryCodes) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('short_description', 'like', "%{$keyword}%")
                    ->orWhere('long_description', 'like', "%{$keyword}%")
                    ->orWhere('city', 'like', "%{$keyword}%")
                    ->orWhere('country', 'like', "%{$keyword}%")
                    ->orWhere('education', 'like', "%{$keyword}%")
                    ->orWhere('expertise', 'like', "%{$keyword}%");
                if ($countryCodes !== []) {
                    $q->orWhereIn('country', $countryCodes);
                }
            });
        }

        $viewerLat = is_numeric($request->input('lat')) ? (float) $request->input('lat') : null;
        $viewerLng = is_numeric($request->input('lng')) ? (float) $request->input('lng') : null;
        $distanceKm = is_numeric($request->input('distance_km')) ? (float) $request->input('distance_km') : null;
        $useDistance = $viewerLat !== null && $viewerLng !== null;

        if ($useDistance) {
            // Haversine distance in km
            $haversine = '(6371 * acos(least(1, greatest(-1,
                cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?))
                + sin(radians(?)) * sin(radians(latitude))
            ))))';
            $query->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->select('users.*')
                ->selectRaw($haversine . ' as distance_km', [$viewerLat, $viewerLng, $viewerLat]);

            if ($distanceKm !== null && $distanceKm > 0) {
                $query->havingRaw('distance_km <= ?', [$distanceKm]);
            }

            $query->orderBy('distance_km');
        }

        $results = $query->get();

        if ($availDay !== '' || $availPeriod !== '') {
            $results = $results->filter(function (User $instructor) use ($availDay, $availPeriod) {
                return $instructor->isAvailableForTeachingSlot(
                    $availDay !== '' ? $availDay : null,
                    $availPeriod !== '' ? $availPeriod : null
                );
            })->values();
        }

        $html = view('partials.faculty_results', compact('results'))->render();

        return response()->json(['html' => $html]);
    }
}