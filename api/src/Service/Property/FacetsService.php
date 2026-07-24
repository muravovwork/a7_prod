<?php

declare(strict_types=1);

namespace App\Service\Property;

use App\Repository\PropertyRepository;
use App\Infrastructure\Cache\ApiCacheService;

final readonly class FacetsService
{
    public function __construct(
        private PropertyRepository $propertyRepository,
        private ApiCacheService $cache,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getFacets(): array
    {
        return $this->cache->get('properties:facets', function (): array {
            $now = new \DateTimeImmutable();
            $conn = $this->propertyRepository->createPublishedQueryBuilder($now)->getEntityManager()->getConnection();

            $cities = $conn->fetchFirstColumn(
                'SELECT DISTINCT city FROM properties WHERE published_at IS NOT NULL AND published_at <= :now ORDER BY city',
                ['now' => $now->format('Y-m-d H:i:s')],
            );
            $districts = $conn->fetchFirstColumn(
                'SELECT DISTINCT district FROM properties WHERE published_at IS NOT NULL AND published_at <= :now ORDER BY district',
                ['now' => $now->format('Y-m-d H:i:s')],
            );
            $types = $conn->fetchFirstColumn(
                'SELECT DISTINCT property_type FROM properties WHERE published_at IS NOT NULL AND published_at <= :now ORDER BY property_type',
                ['now' => $now->format('Y-m-d H:i:s')],
            );
            $areaBounds = $conn->fetchAssociative(
                'SELECT MIN(area_m2) AS min_area, MAX(area_m2) AS max_area FROM properties WHERE published_at IS NOT NULL AND published_at <= :now',
                ['now' => $now->format('Y-m-d H:i:s')],
            );
            $rentBounds = $conn->fetchAssociative(
                'SELECT MIN(rent_monthly) AS min_rent, MAX(rent_monthly) AS max_rent FROM properties WHERE published_at IS NOT NULL AND published_at <= :now AND rent_monthly IS NOT NULL',
                ['now' => $now->format('Y-m-d H:i:s')],
            );

            return [
                'cities' => $cities,
                'districts' => $districts,
                'property_types' => $types,
                'area' => [
                    'min' => isset($areaBounds['min_area']) ? (float) $areaBounds['min_area'] : null,
                    'max' => isset($areaBounds['max_area']) ? (float) $areaBounds['max_area'] : null,
                ],
                'rent' => [
                    'min' => isset($rentBounds['min_rent']) ? (int) $rentBounds['min_rent'] : null,
                    'max' => isset($rentBounds['max_rent']) ? (int) $rentBounds['max_rent'] : null,
                ],
            ];
        }, 600);
    }
}
