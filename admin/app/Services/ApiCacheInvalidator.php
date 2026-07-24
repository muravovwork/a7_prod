<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Throwable;

class ApiCacheInvalidator
{
    private const PREFIX = 'a7:';

    /** @var list<string> */
    private const PATTERNS = [
        'properties:list*',
        'properties:facets',
        'property:*',
        'news:*',
        'partners',
        'pages:*',
        'main-page',
    ];

    public function invalidateAll(): void
    {
        foreach (self::PATTERNS as $pattern) {
            $this->deleteByPattern(self::PREFIX.$pattern);
        }
    }

    public function invalidateProperty(?string $slug = null): void
    {
        $this->deleteByPattern(self::PREFIX.'properties:list*');
        $this->deleteKey(self::PREFIX.'properties:facets');

        if ($slug !== null) {
            $this->deleteKey(self::PREFIX.'property:'.$slug);
        } else {
            $this->deleteByPattern(self::PREFIX.'property:*');
        }
    }

    public function invalidateNews(): void
    {
        $this->deleteByPattern(self::PREFIX.'news:*');
    }

    public function invalidatePartners(): void
    {
        $this->deleteKey(self::PREFIX.'partners');
    }

    public function invalidatePages(): void
    {
        $this->deleteByPattern(self::PREFIX.'pages:*');
    }

    public function invalidateMainPage(): void
    {
        $this->deleteKey(self::PREFIX.'main-page');
    }

    private function deleteByPattern(string $pattern): void
    {
        try {
            $this->deleteByPatternUnsafe($pattern);
        } catch (Throwable $e) {
            Log::warning('API cache invalidation failed', [
                'pattern' => $pattern,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function deleteByPatternUnsafe(string $pattern): void
    {
        $connection = $this->connection();
        $cursor = 0;

        do {
            $result = $connection->scan($cursor, [
                'MATCH' => $pattern,
                'COUNT' => 100,
            ]);

            $cursor = (int) ($result[0] ?? 0);
            $keys = $result[1] ?? [];

            if (is_array($keys) && $keys !== []) {
                $connection->del(...$keys);
            }
        } while ($cursor !== 0);
    }

    private function deleteKey(string $key): void
    {
        try {
            $this->connection()->del($key);
        } catch (Throwable $e) {
            Log::warning('API cache key deletion failed', [
                'key' => $key,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function connection(): \Illuminate\Redis\Connections\Connection
    {
        return Redis::connection('api_cache');
    }
}
