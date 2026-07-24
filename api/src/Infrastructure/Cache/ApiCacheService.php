<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache;

use Symfony\Component\Cache\Adapter\RedisAdapter;

/**
 * Application cache keys shared with Laravel admin (prefix a7:).
 */
final readonly class ApiCacheService
{
    private const PREFIX = 'a7:';

    private \Redis|\Relay\Relay $redis;

    public function __construct(
        string $redisUrl,
    ) {
        $this->redis = RedisAdapter::createConnection($redisUrl);
    }

    /**
     * @template T
     *
     * @param callable(): T $callback
     *
     * @return T
     */
    public function get(string $key, callable $callback, int $ttl = 300): mixed
    {
        $fullKey = self::PREFIX.$key;
        $raw = $this->redis->get($fullKey);
        if (false !== $raw && null !== $raw) {
            return unserialize($raw, ['allowed_classes' => true]);
        }

        $value = $callback();
        $this->redis->setex($fullKey, $ttl, serialize($value));

        return $value;
    }

    public function delete(string $key): void
    {
        $this->redis->del(self::PREFIX.$key);
    }

    public function invalidatePropertiesList(): void
    {
        $this->deleteByPrefix('properties:list');
    }

    public function invalidateFacets(): void
    {
        $this->delete('properties:facets');
    }

    public function invalidateProperty(string $slug): void
    {
        $this->delete('property:'.$slug);
        $this->invalidatePropertiesList();
        $this->invalidateFacets();
    }

    public function invalidateNews(): void
    {
        $this->deleteByPrefix('news:');
    }

    public function invalidatePartners(): void
    {
        $this->delete('partners');
    }

    public function invalidatePage(string $slug): void
    {
        $this->delete('pages:'.$slug);
    }

    public function invalidateMainPage(): void
    {
        $this->delete('main-page');
    }

    public function invalidateAll(): void
    {
        $this->invalidatePropertiesList();
        $this->invalidateFacets();
        $this->invalidateNews();
        $this->invalidatePartners();
        $this->invalidateMainPage();
        $this->deleteByPrefix('property:');
        $this->deleteByPrefix('pages:');
    }

    private function deleteByPrefix(string $prefix): void
    {
        $pattern = self::PREFIX.$prefix.'*';
        $iterator = null;

        do {
            $keys = $this->redis->scan($iterator, $pattern, 100);
            if (false === $keys) {
                break;
            }
            if ([] !== $keys) {
                $this->redis->del(...$keys);
            }
        } while (0 !== $iterator);
    }
}
