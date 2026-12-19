<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TicketmasterService
{
    private string $apiKey;
    private string $baseUrl = 'https://app.ticketmaster.com/discovery/v2';

    public function __construct()
    {
        $this->apiKey = config('services.ticketmaster.key') ?? '';
    }

    public function configured(): bool
    {
        return (bool) $this->apiKey;
    }

    /**
     * Search upcoming events near a city. Returns raw Ticketmaster event rows.
     */
    public function searchEvents(string $city, int $page = 0, int $size = 20): array
    {
        if (! $this->configured()) return [];

        $response = Http::timeout(15)->get("{$this->baseUrl}/events.json", [
            'apikey'      => $this->apiKey,
            'countryCode' => 'CA',
            'city'        => $city,
            'size'        => $size,
            'page'        => $page,
            'sort'        => 'date,asc',
        ]);

        if (! $response->successful()) {
            return [];
        }

        return $response->json('_embedded.events', []);
    }
}
