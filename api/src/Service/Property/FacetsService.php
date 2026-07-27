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
                'SELECT DISTINCT city FROM properties WHERE published_at IS NOT NULL AND published_at <= :now AND property_type = :type ORDER BY city',
                ['now' => $now->format('Y-m-d H:i:s'), 'type' => 'retail'],
            );
            $districts = $conn->fetchFirstColumn(
                'SELECT DISTINCT district FROM properties WHERE published_at IS NOT NULL AND published_at <= :now AND property_type = :type ORDER BY district',
                ['now' => $now->format('Y-m-d H:i:s'), 'type' => 'retail'],
            );
            $areaBounds = $conn->fetchAssociative(
                'SELECT MIN(area_m2) AS min_area, MAX(area_m2) AS max_area FROM properties WHERE published_at IS NOT NULL AND published_at <= :now AND property_type = :type',
                ['now' => $now->format('Y-m-d H:i:s'), 'type' => 'retail'],
            );
            $rentBounds = $conn->fetchAssociative(
                'SELECT MIN(rent_monthly) AS min_rent, MAX(rent_monthly) AS max_rent FROM properties WHERE published_at IS NOT NULL AND published_at <= :now AND rent_monthly IS NOT NULL AND property_type = :type',
                ['now' => $now->format('Y-m-d H:i:s'), 'type' => 'retail'],
            );

            return [
                'cities' => $cities,
                'districts' => $districts,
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
