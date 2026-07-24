<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;

class GeocoderService
{
    private const CACHE_TTL = 86400;

    /**
     * @return array{lat: float, lon: float}|null
     */
    public function geocode(string $address): ?array
    {
        $address = trim($address);

        if ($address === '') {
            return null;
        }

        $cacheKey = 'geocode:'.hash('sha256', mb_strtolower($address));

        $cached = Redis::connection('api_cache')->get($cacheKey);

        if ($cached !== null) {
            $decoded = json_decode($cached, true);

            return is_array($decoded) ? $decoded : null;
        }

        $baseUrl = rtrim(config('services.geocoder.url', 'https://nominatim.openstreetmap.org'), '/');

        $response = Http::withHeaders([
            'User-Agent' => config('app.name', 'A7 Admin').'/1.0',
        ])->get($baseUrl.'/search', [
            'q' => $address,
            'format' => 'json',
            'limit' => 1,
        ]);

        if (! $response->successful()) {
            return null;
        }

        $results = $response->json();

        if (! is_array($results) || $results === []) {
            return null;
        }

        $first = $results[0];

        if (! isset($first['lat'], $first['lon'])) {
            return null;
        }

        $coords = [
            'lat' => (float) $first['lat'],
            'lon' => (float) $first['lon'],
        ];

        Redis::connection('api_cache')->setex($cacheKey, self::CACHE_TTL, json_encode($coords));

        return $coords;
    }
}
