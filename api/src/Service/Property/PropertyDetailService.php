<?php

declare(strict_types=1);

namespace App\Service\Property;

use App\Entity\Property;
use App\Repository\PropertyRepository;
use App\Infrastructure\Cache\ApiCacheService;

final readonly class PropertyDetailService
{
    public function __construct(
        private PropertyRepository $propertyRepository,
        private ApiCacheService $cache,
    ) {
    }

    public function findBySlug(string $slug): ?Property
    {
        return $this->cache->get('property:'.$slug, function () use ($slug): ?Property {
            return $this->propertyRepository->findPublishedBySlug($slug, new \DateTimeImmutable());
        }, 300);
    }
}
