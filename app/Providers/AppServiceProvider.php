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
}
