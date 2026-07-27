<?php

declare(strict_types=1);

namespace App\Infrastructure\Cache;

use Symfony\Component\Cache\Adapter\FilesystemAdapter;

/**
 * Filesystem-backed API response cache for shared hosting environments.
 *
 * Cache keys may use ":" for readability; reserved PSR-6 characters are normalized.
 */
final readonly class ApiCacheService
{
    private FilesystemAdapter $cache;

    public function __construct(
        string $cacheDirectory,
    ) {
        $this->cache = new FilesystemAdapter('a7_api', 0, $cacheDirectory);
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
        $item = $this->cache->getItem($this->normalizeKey($key));
        if ($item->isHit()) {
            return $item->get();
        }

        $value = $callback();
        $item->set($value);
        $item->expiresAfter($ttl);
        $this->cache->save($item);

        return $value;
    }

    public function delete(string $key): void
    {
        $this->cache->deleteItem($this->normalizeKey($key));
    }

    public function invalidatePropertiesList(): void
    {
        $this->deleteByPrefix('properties.list');
    }

    public function invalidateFacets(): void
    {
        $this->delete('properties:facets');
    }

    public function invalidateProperty(?string $slug = null): void
    {
        if (null !== $slug && '' !== $slug) {
            $this->delete('property:'.$slug);
        } else {
            $this->deleteByPrefix('property.');
        }
        $this->invalidatePropertiesList();
        $this->invalidateFacets();
        // Featured cards on homepage are embedded in main-page payload.
        $this->invalidateMainPage();
    }

    public function invalidateNews(): void
    {
        $this->deleteByPrefix('news.');
    }

    public function invalidatePartners(): void
    {
        $this->delete('partners');
        // Partners block is embedded in main-page payload.
        $this->invalidateMainPage();
    }

    public function invalidatePage(?string $slug = null): void
    {
        if (null !== $slug && '' !== $slug) {
            $this->delete('pages:'.$slug);
        } else {
            $this->deleteByPrefix('pages.');
        }
    }

    public function invalidateMainPage(): void
    {
        $this->delete('main-page');
    }

    public function invalidateAll(): void
    {
        $this->cache->clear();
    }

    private function deleteByPrefix(string $prefix): void
    {
        // FilesystemAdapter has no efficient prefix delete; clear namespace.
        $this->cache->clear();
    }

    /**
     * PSR-6 / Symfony Cache forbids "{}()/\@:".
     */
    private function normalizeKey(string $key): string
    {
        return strtr($key, [
            '{' => '.',
            '}' => '.',
            '(' => '.',
            ')' => '.',
            '/' => '.',
            '\\' => '.',
            '@' => '.',
            ':' => '.',
        ]);
    }
}
