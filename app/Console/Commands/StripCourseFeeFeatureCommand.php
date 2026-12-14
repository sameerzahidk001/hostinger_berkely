<?php

namespace App\Console\Commands;

use App\Models\CourseFee;
use Illuminate\Console\Command;

class StripCourseFeeFeatureCommand extends Command
{
    protected $signature = 'course-fees:strip-feature {line=Recorded video lectures : Exact package feature bullet to remove}';

    protected $description = 'Remove an exact package_feature bullet from all course fee packages';

    public function handle(): int
    {
        $line = (string) $this->argument('line');
        $updated = CourseFee::stripPackageFeatureLine($line);
        $this->info("Removed \"{$line}\" from {$updated} fee package(s).");

        return self::SUCCESS;
    }
}
