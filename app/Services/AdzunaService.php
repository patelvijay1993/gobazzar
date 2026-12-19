<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class AdzunaService
{
    private string $appId;
    private string $appKey;
    private string $baseUrl = 'https://api.adzuna.com/v1/api/jobs/ca';

    public function __construct()
    {
        $this->appId  = config('services.adzuna.app_id') ?? '';
        $this->appKey = config('services.adzuna.app_key') ?? '';
    }

    public function configured(): bool
    {
        return (bool) ($this->appId && $this->appKey);
    }

    /**
     * Search jobs near a city. Returns raw Adzuna result rows.
     */
    public function searchJobs(string $city, int $page = 1, int $resultsPerPage = 20): array
    {
        if (! $this->configured()) return [];

        $response = Http::timeout(15)->get("{$this->baseUrl}/search/{$page}", [
            'app_id'           => $this->appId,
            'app_key'          => $this->appKey,
            'where'            => $city,
            'results_per_page' => $resultsPerPage,
            'content-type'     => 'application/json',
        ]);

        if (! $response->successful()) {
            return [];
        }

        return $response->json('results', []);
    }
}
