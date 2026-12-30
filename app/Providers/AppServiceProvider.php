<?php

namespace App\Providers;

use App\Models\CourseFee;
use App\Models\User;
use App\Models\UserActivityLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('local') && ! $this->app->runningInConsole()) {
            URL::forceRootUrl(request()->getSchemeAndHttpHost());
        }

        if ($this->app->environment('production')) {
            if (str_starts_with((string) config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }

            if (config('session.secure') === null) {
                config(['session.secure' => true]);
            }
        }

        restore_persistent_uploads_if_needed();
        $this->stripRecordedVideoLecturesOnce();
        $this->deleteAmberLewisLogoutTodayOnce();
        $this->deleteAmberLewisThreeHistoryRowsOnce();
        $this->deleteAmberLewisLoginHistoryRowOnce();
    }

    /**
     * Hostinger has no reliable artisan shell — strip this bullet once after deploy.
     */
    private function stripRecordedVideoLecturesOnce(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        $marker = storage_path('app/stripped_recorded_video_lectures.flag');
        if (is_file($marker)) {
            return;
        }

        try {
            if (! class_exists(CourseFee::class)) {
                return;
            }
            $updated = CourseFee::stripPackageFeatureLine('Recorded video lectures');
            @file_put_contents($marker, now()->toDateTimeString() . " updated={$updated}\n");
        } catch (\Throwable $e) {
            Log::warning('strip Recorded video lectures failed: ' . $e->getMessage());
        }
    }

    /**
     * One-shot: remove Amber Lewis "Log out / Session ended" activity for 2026-12-14 only.
     */
    private function deleteAmberLewisLogoutTodayOnce(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        $marker = storage_path('app/deleted_amber_lewis_logout_2026_12_14.flag');
        if (is_file($marker)) {
            return;
        }

        try {
            if (! Schema::hasTable('user_activity_logs') || ! class_exists(UserActivityLog::class)) {
                return;
            }

            $userIds = User::query()
                ->where(function ($q) {
                    $q->where('name', 'like', 'Amber Lewis%')
                        ->orWhere('email', 'like', 'amber.le%')
                        ->orWhere('email', 'like', 'amber%lewis%');
                })
                ->pluck('id');

            if ($userIds->isEmpty()) {
                @file_put_contents($marker, now()->toDateTimeString() . " no-user\n");

                return;
            }

            $day = Carbon::parse('2026-12-14', 'Asia/Riyadh');
            $from = $day->copy()->startOfDay()->utc();
            $to = $day->copy()->endOfDay()->utc();

            $deleted = UserActivityLog::query()
                ->whereIn('user_id', $userIds)
                ->whereBetween('created_at', [$from, $to])
                ->where(function ($q) {
                    $q->where('action', 'like', '%Log out%')
                        ->orWhere('action', 'like', '%Logout%')
                        ->orWhere('item', 'like', 'Session ended%');
                })
                ->delete();

            @file_put_contents($marker, now()->toDateTimeString() . " deleted={$deleted}\n");
        } catch (\Throwable $e) {
            Log::warning('delete Amber Lewis logout today failed: ' . $e->getMessage());
        }
    }

    /**
     * One-shot: remove only the three Amber Lewis history rows from 2026-12-14 12:56.
     */
    private function deleteAmberLewisThreeHistoryRowsOnce(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        $marker = storage_path('app/deleted_amber_lewis_three_history_2026_12_14_1256.flag');
        if (is_file($marker)) {
            return;
        }

        try {
            if (! Schema::hasTable('user_activity_logs') || ! class_exists(UserActivityLog::class)) {
                return;
            }

            $userIds = User::query()
                ->where(function ($q) {
                    $q->where('name', 'like', 'Amber Lewis%')
                        ->orWhere('email', 'like', 'amber.le%')
                        ->orWhere('email', 'like', 'amber%lewis%');
                })
                ->pluck('id');

            if ($userIds->isEmpty()) {
                return;
            }

            $query = UserActivityLog::query()
                ->whereIn('user_id', $userIds)
                ->where(function ($time) {
                    $time->whereBetween('created_at', ['2026-12-14 12:56:00', '2026-12-14 12:56:59'])
                        ->orWhereBetween('created_at', ['2026-12-14 08:56:00', '2026-12-14 08:56:59']);
                })
                ->where(function ($rows) {
                    $rows->where(function ($q) {
                        $q->where('action', 'Opened study folder')
                            ->where('item', 'like', 'Certificate in Fixed Assets Accounting and Management%');
                    })->orWhere(function ($q) {
                        $q->where('action', 'Opened User Study Materials')
                            ->where('item', 'like', 'User Study Materials Show%');
                    })->orWhere(function ($q) {
                        $q->whereIn('action', ['User Login', 'Login'])
                            ->where('item', 'like', 'Session started via https://eduberkeley.com/login%');
                    });
                });

            if (Schema::hasColumn('user_activity_logs', 'ip_address')) {
                $query->where('ip_address', '178.87.204.181');
            }

            $ids = $query->pluck('id');
            if ($ids->count() === 0 || $ids->count() > 3) {
                Log::warning('Amber Lewis three history rows not deleted: matched ' . $ids->count());

                return;
            }

            $deleted = UserActivityLog::query()->whereIn('id', $ids)->delete();
            if ($deleted > 0) {
                @file_put_contents($marker, now()->toDateTimeString() . ' deleted=' . $deleted . ' ids=' . $ids->implode(',') . "\n");
            }
        } catch (\Throwable $e) {
            Log::warning('delete Amber Lewis three history rows failed: ' . $e->getMessage());
        }
    }

    /**
     * One-shot: remove the remaining Amber Lewis login history row from 2026-12-14 12:55.
     */
    private function deleteAmberLewisLoginHistoryRowOnce(): void
    {
        if ($this->app->runningInConsole()) {
            return;
        }

        $marker = storage_path('app/deleted_amber_lewis_login_2026_12_14_1255.flag');
        if (is_file($marker)) {
            return;
        }

        try {
            if (! Schema::hasTable('user_activity_logs') || ! class_exists(UserActivityLog::class)) {
                return;
            }

            $userIds = User::query()
                ->where(function ($q) {
                    $q->where('name', 'like', 'Amber Lewis%')
                        ->orWhere('email', 'like', 'amber.le%')
                        ->orWhere('email', 'like', 'amber%lewis%');
                })
                ->pluck('id');

            if ($userIds->isEmpty()) {
                return;
            }

            $query = UserActivityLog::query()
                ->whereIn('user_id', $userIds)
                ->whereIn('action', ['User Login', 'Login'])
                ->where('item', 'like', 'Session started via https://eduberkeley.com/login%')
                ->where(function ($time) {
                    $time->whereBetween('created_at', ['2026-12-14 12:55:00', '2026-12-14 12:56:59'])
                        ->orWhereBetween('created_at', ['2026-12-14 08:55:00', '2026-12-14 08:56:59']);
                });

            if (Schema::hasColumn('user_activity_logs', 'ip_address')) {
                $query->where('ip_address', '178.87.204.181');
            }

            $ids = $query->pluck('id');
            if ($ids->count() === 0 || $ids->count() > 2) {
                Log::warning('Amber Lewis login history row not deleted: matched ' . $ids->count());

                return;
            }

            $deleted = UserActivityLog::query()->whereIn('id', $ids)->delete();
            if ($deleted > 0) {
                @file_put_contents($marker, now()->toDateTimeString() . ' deleted=' . $deleted . ' ids=' . $ids->implode(',') . "\n");
            }
        } catch (\Throwable $e) {
            Log::warning('delete Amber Lewis login history row failed: ' . $e->getMessage());
        }
    }
}
