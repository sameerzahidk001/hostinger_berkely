<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Page;
use App\Models\User;
use App\Models\UserActivityLog;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

class UserActivityLogService
{
    public function tableExists(): bool
    {
        return Schema::hasTable('user_activity_logs');
    }

    public function constrainToEvents($query)
    {
        return $query->where(function ($q) {
            $q->where('url', 'like', '%/events%')
                ->orWhere('url', 'like', '%/admin/events%')
                ->orWhere('item', 'like', '%/events/%')
                ->orWhere('item', 'like', '%events/login%')
                ->orWhere('action', 'like', '%Event%')
                ->orWhere('item', 'like', '%Event%');
        });
    }

    public function constrainToJournal($query)
    {
        return $query->where(function ($q) {
            $q->where('url', 'like', '%/journal%')
                ->orWhere('url', 'like', '%/admin/journal%')
                ->orWhere('item', 'like', '%/journal/%')
                ->orWhere('item', 'like', '%journal/login%')
                ->orWhere('action', 'like', '%Journal%')
                ->orWhere('item', 'like', '%Journal%')
                ->orWhere('item', 'like', '%Manuscript%');
        });
    }

    public function constrainToConsulting($query)
    {
        return $query->where(function ($q) {
            $q->where('url', 'like', '%/consulting%')
                ->orWhere('url', 'like', '%/admin/consulting%')
                ->orWhere('item', 'like', '%/consulting/%')
                ->orWhere('item', 'like', '%consulting/login%')
                ->orWhere('action', 'like', '%Consulting%')
                ->orWhere('item', 'like', '%Consulting%');
        });
    }

    public function log(
        string $action,
        string $audience,
        ?string $item = null,
        ?string $url = null,
        ?int $userId = null,
        ?int $adminId = null,
        ?string $ipAddress = null,
        ?string $sessionId = null,
        ?array $meta = null
    ): void {
        if (! $this->tableExists()) {
            return;
        }
        if (function_exists('activity_is_profile_noise') && activity_is_profile_noise($action, $item)) {
            return;
        }

        $sessionActions = [
            'Admin Login', 'Staff Login', 'User Login',
            'Admin Logout', 'Staff Logout', 'User Logout',
            'Admin Log out', 'Staff Log out', 'User Log out',
        ];

        $isOpenAction = str_starts_with($action, 'Opened');

        if (in_array($action, $sessionActions, true) || $isOpenAction) {
            $duplicateQuery = UserActivityLog::query()
                ->where('action', $action)
                ->where('created_at', '>=', now()->subMinutes($isOpenAction ? 2 : 1));

            if ($isOpenAction && $url) {
                $duplicateQuery->where('url', $url);
            }

            if ($userId) {
                $duplicateQuery->where('user_id', $userId);
            } elseif ($adminId) {
                $duplicateQuery->where('admin_id', $adminId);
            } elseif ($sessionId) {
                $duplicateQuery->where('session_id', $sessionId);
            }

            if ($duplicateQuery->exists()) {
                return;
            }
        }

        try {
            $row = [
                'user_id' => $userId,
                'admin_id' => $adminId,
                'audience' => $audience,
                'action' => $action,
                'item' => $item,
                'url' => $url,
                'ip_address' => $ipAddress,
                'session_id' => $sessionId,
                'created_at' => now(),
            ];

            static $hasMeta = null;
            if ($hasMeta === null) {
                $hasMeta = Schema::hasColumn('user_activity_logs', 'meta');
            }
            if ($hasMeta) {
                if ($meta === null && function_exists('activity_log_location_meta')) {
                    $meta = activity_log_location_meta($ipAddress);
                }
                $row['meta'] = $meta;
            }

            UserActivityLog::create($row);
        } catch (\Throwable $e) {
            Log::warning('user_activity_logs insert failed: ' . $e->getMessage());
        }
    }

    public function paginatedFeed(
        string $audience,
        ?int $userId,
        ?string $dateFrom,
        ?string $dateTo,
        int $perPage = 15,
        int $page = 1,
        string $path = '',
        array $query = []
    ): LengthAwarePaginator {
        $activities = $this->buildFeed($audience, $userId, $dateFrom, $dateTo);
        $total = $activities->count();
        $items = $activities->slice(($page - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => $path, 'query' => $query, 'pageName' => $audience === 'student' ? 'student_page' : 'page']
        );
    }

    public function buildFeed(
        string $audience,
        ?int $userId,
        ?string $dateFrom,
        ?string $dateTo,
        ?int $limit = null
    ): Collection {
        if (! $this->tableExists()) {
            return collect();
        }

        [$from, $to] = $this->parseDateRange($dateFrom, $dateTo);

        $query = UserActivityLog::query()
            ->with(['user.roles', 'admin'])
            ->where('audience', $audience)
            ->orderByDesc('created_at');

        // Student history must not list instructors/staff even if older rows were mis-tagged.
        if ($audience === 'student') {
            $query->whereDoesntHave('user.roles', function ($rq) {
                $rq->whereRaw('LOWER(name) in (?, ?, ?, ?, ?, ?)', [
                    'instructor',
                    'admin',
                    'content_writer',
                    'content-writer',
                    'librarian',
                    'accountant',
                ]);
            });
        }

        if ($userId) {
            $query->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)
                    ->orWhere('admin_id', $userId);
            });
        }

        if ($from) {
            $query->where('created_at', '>=', $from);
        }

        if ($to) {
            $query->where('created_at', '<=', $to);
        }

        if ($limit !== null && $limit > 0) {
            $query->limit($limit);
        }

        // Support Collection of arrays — Eloquent\Collection::merge() would call getKey().
        return collect($query->get()->map(function (UserActivityLog $log) {
            $url = $log->url;
            $isContentEdit = is_string($url) && (
                str_contains($url, '/course/')
                || str_contains($url, '/pages/')
                || str_contains($url, '/courses-pages-seo/')
                || str_contains($url, '/seo/')
                || str_contains($url, '/training-calendar/')
                || str_contains($url, '/course-agendas/')
                || str_contains($url, '/fee/')
                || preg_match('#/pages/\d+/fees#i', $url)
            );

            $meta = is_array($log->meta) ? $log->meta : [];
            $row = [
                'action' => activity_action_label($log->action),
                'item' => $log->item ?? '',
                'url' => $url,
                'edit_url' => $isContentEdit ? $url : null,
                'visit_url' => null,
                'session_id' => $log->session_id,
                'actor_id' => $log->user_id ?? $log->admin_id,
                'user_name' => $this->resolveActorName($log),
                'contact_number' => $this->resolveActorContact($log),
                'occurred_at' => Carbon::parse($log->created_at),
                'ip_address' => $log->ip_address,
                'location_city' => $meta['city'] ?? null,
                'location_country' => $meta['country'] ?? null,
                'meta' => $meta,
            ];

            return $this->withInferredContentLinks($row);
        })->all())->reject(function (array $row) {
            return function_exists('activity_is_profile_noise')
                && activity_is_profile_noise($row['action'] ?? '', $row['item'] ?? '');
        })->values();
    }

    /**
     * Log rows only store one URL — infer Visit/Edit for Activities (courses, pages, training).
     */
    private function withInferredContentLinks(array $row): array
    {
        $item = strtoupper((string) ($row['item'] ?? ''));
        $action = strtolower((string) ($row['action'] ?? ''));
        $url = (string) ($row['url'] ?? $row['edit_url'] ?? '');
        $mentionsTraining = str_contains($item, 'TRAINING CALENDAR')
            || str_contains($action, 'training calendar');

        if (empty($row['visit_url']) && $url !== '') {
            $row['visit_url'] = $this->resolveVisitUrlFromEditUrl($url);
        }

        if ($mentionsTraining) {
            if (empty($row['visit_url'])) {
                // Public training calendar listing on the website.
                try {
                    $row['visit_url'] = route('agenda_search');
                } catch (\Throwable $e) {
                    $row['visit_url'] = url('/agenda_search');
                }
            }

            if (empty($row['edit_url'])) {
                if ($url !== '' && (
                    str_contains($url, '/training-calendar/')
                    || str_contains($url, '/course-agendas/')
                )) {
                    $row['edit_url'] = $url;
                } else {
                    try {
                        $row['edit_url'] = route('admin.course-agendas.index');
                    } catch (\Throwable $e) {
                        $row['edit_url'] = $url !== '' ? $url : null;
                    }
                }
            }

            if (empty($row['url'])) {
                $row['url'] = $row['edit_url'];
            } elseif (! empty($row['edit_url'])) {
                $current = (string) $row['url'];
                // Older content-report logs pointed at admin home — prefer Training Calendar edit link.
                if ($current === ''
                    || str_contains($current, '/admin/home')
                    || str_contains($current, '/dashboard/content-writers')
                ) {
                    $row['url'] = $row['edit_url'];
                }
            }
        }

        return $row;
    }

    private function resolveVisitUrlFromEditUrl(string $url): ?string
    {
        // /admin/course/{feeId}/fee/edit  OR  .../fee/edit?id=
        if (preg_match('#/admin/course/(\d+)/fee/edit#i', $url, $m)
            || preg_match('#/fee/edit(?:\?|/)?#i', $url)) {
            $feeId = null;
            if (! empty($m[1])) {
                $feeId = (int) $m[1];
            } elseif (preg_match('#[?&]id=(\d+)#i', $url, $qm)) {
                $feeId = (int) $qm[1];
            }
            // route('course.edit-fee', ['id' => $fee->id]) → /admin/course/{feeId}/fee/edit
            if ($feeId && class_exists(\App\Models\CourseFee::class)) {
                $fee = \App\Models\CourseFee::query()->with('course')->find($feeId);
                if ($fee?->course) {
                    return course_details_url($fee->course);
                }
            }
        }

        // /admin/course/{id}/edit
        if (preg_match('#/admin/course/(\d+)/edit#i', $url, $m)) {
            $course = Course::query()->withTrashed()->find((int) $m[1]);
            if ($course && empty($course->deleted_at)) {
                return course_details_url($course);
            }

            return null;
        }

        // /admin/pages/{id}/edit or /admin/pages/{id}/fees (Fee Update in Page)
        if (preg_match('#/admin/pages?/(\d+)/(?:edit|fees)#i', $url, $m)
            || preg_match('#/pages/(\d+)/(?:edit|fees)#i', $url, $m)) {
            $page = Page::query()->find((int) $m[1]);

            return $page ? page_public_url($page) : null;
        }

        // Training calendar edit → related course public page when possible.
        if (preg_match('#/admin/(?:training-calendar|course-agendas)/(\d+)/edit#i', $url, $m)) {
            if (! class_exists(\App\Models\CourseAgenda::class)) {
                return null;
            }
            $agenda = \App\Models\CourseAgenda::query()->with('course')->find((int) $m[1]);
            if ($agenda?->course) {
                return course_details_url($agenda->course);
            }
        }

        return null;
    }

    public function studentFilterUsers(): Collection
    {
        return User::query()
            ->with('roles')
            ->whereHas('roles', fn ($q) => $q->whereRaw('LOWER(name) = ?', ['student']))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    private function resolveActorName(UserActivityLog $log): string
    {
        if ($log->user) {
            return panel_actor_display_name(
                $log->user->name ?? null,
                $log->user->email ?? null,
                $log->user->username ?? null
            );
        }

        if ($log->admin) {
            return panel_actor_display_name($log->admin->name ?? null, $log->admin->email ?? null);
        }

        if ($log->user_id) {
            $user = User::query()->find($log->user_id);
            if ($user) {
                return panel_actor_display_name($user->name ?? null, $user->email ?? null, $user->username ?? null);
            }
        }

        if ($log->admin_id) {
            $admin = Admin::query()->find($log->admin_id);
            if ($admin) {
                return panel_actor_display_name($admin->name ?? null, $admin->email ?? null);
            }
        }

        return '-';
    }

    private function resolveActorContact(UserActivityLog $log): string
    {
        $mobile = null;
        if ($log->user) {
            $mobile = $log->user->mobile_number ?? null;
        } elseif ($log->user_id) {
            $mobile = User::query()->whereKey($log->user_id)->value('mobile_number');
        }

        $mobile = trim((string) $mobile);

        return $mobile !== '' ? $mobile : '—';
    }

    private function parseDateRange(?string $dateFrom, ?string $dateTo): array
    {
        $from = $dateFrom ? Carbon::parse($dateFrom)->startOfDay() : null;
        $to = $dateTo ? Carbon::parse($dateTo)->endOfDay() : null;

        return [$from, $to];
    }
}
