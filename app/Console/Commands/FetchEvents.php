<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Location;
use App\Models\Setting;
use App\Services\TicketmasterService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class FetchEvents extends Command
{
    protected $signature   = 'events:fetch';
    protected $description = 'Fetch upcoming public events from Ticketmaster for active cities and store new ones (skips duplicates). Runs hourly but self-throttles to the interval set in Site Settings → Data Sync.';

    private const EVENTS_CATEGORY_ID = 585; // "Events & Tickets" top-level category
    private const CITIES_PER_RUN     = 10;  // cap per run to stay within Ticketmaster's free-tier rate limits

    public function handle(TicketmasterService $ticketmaster): int
    {
        if (! $ticketmaster->configured()) {
            $this->error('TICKETMASTER_API_KEY is not configured.');
            return self::FAILURE;
        }

        $intervalHours = (int) Setting::get('events_sync_hours', '6');
        if ($intervalHours <= 0) {
            $this->info('Events sync is disabled in Site Settings.');
            return self::SUCCESS;
        }

        $lastRun = Setting::get('events_sync_last_run_at');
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
            $results = $ticketmaster->searchEvents($location->city);

            $created = 0;
            $skipped = 0;

            foreach ($results as $item) {
                if (empty($item['id']) || empty($item['name'])) {
                    continue;
                }

                if (Event::where('external_source', 'ticketmaster')->where('external_id', $item['id'])->exists()) {
                    $skipped++;
                    continue;
                }

                $startDate = $item['dates']['start']['dateTime'] ?? $item['dates']['start']['localDate'] ?? null;
                if (! $startDate) {
                    continue;
                }

                $venue = $item['_embedded']['venues'][0] ?? null;

                Event::create([
                    'user_id'         => 1, // Admin user owns imported listings
                    'category_id'     => self::EVENTS_CATEGORY_ID,
                    'title'           => $item['name'],
                    'slug'            => $this->uniqueSlug($item['name'], $item['id']),
                    'description'     => $item['info'] ?? $item['pleaseNote'] ?? null,
                    'image'           => $this->bestImage($item),
                    'start_date'      => Carbon::parse($startDate),
                    'venue'           => $venue['name'] ?? null,
                    'city'            => $location->city,
                    'province'        => $location->province,
                    'price'           => $this->formatPrice($item),
                    'website'         => $item['url'] ?? null,
                    'status'          => 'active',
                    'external_source' => 'ticketmaster',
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

        Setting::set('events_sync_last_run_at', now()->toDateTimeString());

        $this->info("Events fetch complete: {$totalCreated} new, {$totalSkipped} duplicate(s) skipped.");
        return self::SUCCESS;
    }

    private function bestImage(array $item): ?string
    {
        $images = $item['images'] ?? [];
        usort($images, fn ($a, $b) => ($b['width'] ?? 0) <=> ($a['width'] ?? 0));
        return $images[0]['url'] ?? null;
    }

    private function formatPrice(array $item): string
    {
        $ranges = $item['priceRanges'][0] ?? null;
        if (! $ranges) return 'See website';
        $min = $ranges['min'] ?? null;
        $max = $ranges['max'] ?? null;
        if (! $min && ! $max) return 'See website';
        if ($min && $max && $min != $max) {
            return '$'.number_format($min).' - $'.number_format($max);
        }
        return '$'.number_format($max ?: $min);
    }

    private function uniqueSlug(string $title, string $externalId): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'event';
        }
        $slug = $base.'-'.substr($externalId, 0, 8);

        $i = 1;
        $original = $slug;
        while (Event::where('slug', $slug)->exists()) {
            $slug = $original.'-'.(++$i);
        }

        return $slug;
    }
}
