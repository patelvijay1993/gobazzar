<?php

namespace App\Console\Commands;

use App\Models\Job;
use App\Models\Location;
use App\Models\Setting;
use App\Services\AdzunaService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class FetchJobs extends Command
{
    protected $signature   = 'jobs:fetch';
    protected $description = 'Fetch job listings from Adzuna for active cities and store new postings (skips duplicates). Runs hourly but self-throttles to the interval set in Site Settings → Data Sync.';

    private const JOBS_CATEGORY_ID = 496; // "Jobs" top-level category
    private const CITIES_PER_RUN   = 10;  // cap per run to stay within Adzuna's free-tier rate limits

    public function handle(AdzunaService $adzuna): int
    {
        if (! $adzuna->configured()) {
            $this->error('ADZUNA_APP_ID / ADZUNA_APP_KEY are not configured.');
            return self::FAILURE;
        }

        $intervalHours = (int) Setting::get('jobs_sync_hours', '6');
        if ($intervalHours <= 0) {
            $this->info('Jobs sync is disabled in Site Settings.');
            return self::SUCCESS;
        }

        $lastRun = Setting::get('jobs_sync_last_run_at');
        if ($lastRun && Carbon::parse($lastRun)->addHours($intervalHours)->isFuture()) {
            return self::SUCCESS; // not due yet — stay quiet, this check runs hourly
        }

        $cities = Location::where('is_active', true)
            ->inRandomOrder()
            ->limit(self::CITIES_PER_RUN)
            ->get(['city', 'province']);

        $totalCreated = 0;
        $totalSkipped = 0;

        foreach ($cities as $location) {
            $results = $adzuna->searchJobs($location->city);

            $created = 0;
            $skipped = 0;

            foreach ($results as $item) {
                if (empty($item['id']) || empty($item['title'])) {
                    continue;
                }

                if (Job::where('external_source', 'adzuna')->where('external_id', $item['id'])->exists()) {
                    $skipped++;
                    continue;
                }

                Job::create([
                    'user_id'         => 1, // Admin user owns imported listings
                    'category_id'     => self::JOBS_CATEGORY_ID,
                    'title'           => $item['title'],
                    'slug'            => $this->uniqueSlug($item['title'], $item['id']),
                    'company'         => $item['company']['display_name'] ?? 'Unknown',
                    'description'     => $item['description'] ?? null,
                    'location'        => $item['location']['display_name'] ?? $location->city,
                    'city'            => $location->city,
                    'province'        => $location->province,
                    'job_type'        => $this->mapContractType($item),
                    'work_mode'       => 'onsite',
                    'salary'          => $this->formatSalary($item),
                    'apply_url'       => $item['redirect_url'] ?? null,
                    'status'          => 'active',
                    'expires_at'      => now()->addDays(30),
                    'external_source' => 'adzuna',
                    'external_id'     => $item['id'],
                ]);
                $created++;
            }

            $totalCreated += $created;
            $totalSkipped += $skipped;
            if ($created || $skipped) {
                $this->info("[{$location->city}] {$created} new, {$skipped} duplicate(s) skipped.");
            }
        }

        Setting::set('jobs_sync_last_run_at', now()->toDateTimeString());

        $this->info("Jobs fetch complete: {$totalCreated} new, {$totalSkipped} duplicate(s) skipped.");
        return self::SUCCESS;
    }

    private function mapContractType(array $item): string
    {
        $type = $item['contract_time'] ?? null;
        return match ($type) {
            'part_time' => 'part-time',
            'full_time' => 'full-time',
            default     => 'full-time',
        };
    }

    private function formatSalary(array $item): ?string
    {
        $min = $item['salary_min'] ?? null;
        $max = $item['salary_max'] ?? null;
        if (! $min && ! $max) return null;
        if ($min && $max && $min != $max) {
            return number_format($min).' - '.number_format($max);
        }
        return number_format($max ?: $min);
    }

    private function uniqueSlug(string $title, string $externalId): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'job';
        }
        $slug = $base.'-'.substr($externalId, 0, 8);

        $i = 1;
        $original = $slug;
        while (Job::where('slug', $slug)->exists()) {
            $slug = $original.'-'.(++$i);
        }

        return $slug;
    }
}
