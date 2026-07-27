<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Infrastructure\Cache\ApiCacheService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Internal purge endpoint for Filament → filesystem API cache.
 *
 * Auth: header X-Cache-Purge-Token must match CACHE_PURGE_TOKEN.
 */
#[Route('/internal/cache/invalidate', name: 'api_internal_cache_invalidate')]
final class CacheInvalidateController
{
    public function __construct(
        private ApiCacheService $cache,
        private string $purgeToken,
    ) {
    }

    #[Route('', name: '', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        if ('' === $this->purgeToken) {
            return new JsonResponse(['error' => 'Cache purge is not configured'], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $provided = $request->headers->get('X-Cache-Purge-Token', '');
        if (!hash_equals($this->purgeToken, $provided)) {
            return new JsonResponse(['error' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        }

        /** @var array{target?: mixed, slug?: mixed} $payload */
        $payload = $request->toArray();
        $target = is_string($payload['target'] ?? null) ? $payload['target'] : '';
        $slug = is_string($payload['slug'] ?? null) ? $payload['slug'] : null;

        switch ($target) {
            case 'all':
                $this->cache->invalidateAll();
                break;
            case 'property':
                $this->cache->invalidateProperty($slug);
                break;
            case 'news':
                $this->cache->invalidateNews();
                break;
            case 'partners':
                $this->cache->invalidatePartners();
                break;
            case 'pages':
                $this->cache->invalidatePage($slug);
                break;
            case 'main-page':
                $this->cache->invalidateMainPage();
                break;
            default:
                return new JsonResponse(['error' => 'Unknown cache invalidate target'], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(['data' => ['ok' => true, 'target' => $target]]);
    }
}
