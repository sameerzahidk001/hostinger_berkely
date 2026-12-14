<?php

namespace App\Providers;

use App\Models\CourseFee;
use Illuminate\Support\Facades\Log;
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
}
