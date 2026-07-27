<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Purges Symfony filesystem API cache via internal HTTP endpoint.
 * Does not use Redis (prod shared hosting has no Redis for API responses).
 */
class ApiCacheInvalidator
{
    public function invalidateAll(): void
    {
        $this->purge('all');
    }

    public function invalidateProperty(?string $slug = null): void
    {
        $this->purge('property', $slug);
    }

    public function invalidateNews(): void
    {
        $this->purge('news');
    }

    public function invalidatePartners(): void
    {
        $this->purge('partners');
    }

    public function invalidatePages(): void
    {
        $this->purge('pages');
    }

    public function invalidateMainPage(): void
    {
        $this->purge('main-page');
    }

    private function purge(string $target, ?string $slug = null): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        $url = (string) config('cache.api_cache_purge_url');
        $token = (string) config('cache.api_cache_purge_token');

        if ($url === '' || $token === '') {
            Log::warning('API cache invalidation skipped: purge URL/token not configured', [
                'target' => $target,
            ]);

            return;
        }

        $payload = ['target' => $target];
        if ($slug !== null && $slug !== '') {
            $payload['slug'] = $slug;
        }

        try {
            $response = Http::timeout(5)
                ->asJson()
                ->acceptJson()
                ->withHeaders([
                    'X-Cache-Purge-Token' => $token,
                ])
                ->post($url, $payload);

            if (!$response->successful()) {
                Log::warning('API cache invalidation failed', [
                    'target' => $target,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('API cache invalidation failed', [
                'target' => $target,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function isEnabled(): bool
    {
        return (bool) config('cache.api_cache_invalidation_enabled');
    }
}
