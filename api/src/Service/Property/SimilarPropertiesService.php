<?php

declare(strict_types=1);

namespace App\Service\Property;

use App\Entity\Property;
use App\Repository\PropertyRepository;
use Doctrine\ORM\QueryBuilder;

/**
 * BR-04 / FR-PUB-047: similar by location — district+city, then city, then radius.
 */
final readonly class SimilarPropertiesService
{
    private const MIN_COUNT = 2;
    private const MAX_COUNT = 4;

    /** @var list<int> */
    private const RADII_KM = [5, 15, 30];

    public function __construct(
        private PropertyRepository $propertyRepository,
    ) {
    }

    /**
     * @return list<Property>
     */
    public function findSimilar(Property $property): array
    {
        $now = new \DateTimeImmutable();
        $excludeId = $property->getId();
        $collected = [];

        $this->mergeUnique($collected, $this->querySameDistrictAndCity($property, $now, $excludeId));

        if (\count($collected) < self::MAX_COUNT) {
            $this->mergeUnique($collected, $this->querySameCity($property, $now, $excludeId));
        }

        if (\count($collected) < self::MAX_COUNT && null !== $property->getLatitude() && null !== $property->getLongitude()) {
            foreach (self::RADII_KM as $radiusKm) {
                $this->mergeUnique(
                    $collected,
                    $this->queryWithinRadius($property, $now, $excludeId, $radiusKm),
                );
                if (\count($collected) >= self::MAX_COUNT) {
                    break;
                }
            }
        }

        return \array_slice($collected, 0, self::MAX_COUNT);
    }

    /**
     * @param list<Property> $target
     * @param list<Property> $source
     */
    private function mergeUnique(array &$target, array $source): void
    {
        $ids = array_map(static fn (Property $p): ?int => $p->getId(), $target);
        foreach ($source as $property) {
            if (\count($target) >= self::MAX_COUNT) {
                break;
            }
            if (!\in_array($property->getId(), $ids, true)) {
                $target[] = $property;
                $ids[] = $property->getId();
            }
        }
    }

    /**
     * @return list<Property>
     */
    private function querySameDistrictAndCity(Property $property, \DateTimeImmutable $now, ?int $excludeId): array
    {
        $qb = $this->baseQuery($now, $excludeId);
        $qb->andWhere('p.city = :city')->setParameter('city', $property->getCity())
            ->andWhere('p.district = :district')->setParameter('district', $property->getDistrict())
            ->orderBy('p.publishedAt', 'DESC')
            ->setMaxResults(self::MAX_COUNT);

        return $qb->getQuery()->getResult();
    }

    /**
     * @return list<Property>
     */
    private function querySameCity(Property $property, \DateTimeImmutable $now, ?int $excludeId): array
    {
        $qb = $this->baseQuery($now, $excludeId);
        $qb->andWhere('p.city = :city')->setParameter('city', $property->getCity())
            ->orderBy('p.publishedAt', 'DESC')
            ->setMaxResults(self::MAX_COUNT);

        return $qb->getQuery()->getResult();
    }

    /**
     * @return list<Property>
     */
    private function queryWithinRadius(Property $property, \DateTimeImmutable $now, ?int $excludeId, int $radiusKm): array
    {
        $lat = (float) $property->getLatitude();
        $lng = (float) $property->getLongitude();

        $qb = $this->baseQuery($now, $excludeId);
        $qb->andWhere('p.latitude IS NOT NULL')
            ->andWhere('p.longitude IS NOT NULL')
            ->andWhere(
                '(6371 * acos(LEAST(1.0, cos(radians(:lat)) * cos(radians(CAST(p.latitude AS float))) * cos(radians(CAST(p.longitude AS float)) - radians(:lng)) + sin(radians(:lat)) * sin(radians(CAST(p.latitude AS float)))))) <= :radius',
            )
            ->setParameter('lat', $lat)
            ->setParameter('lng', $lng)
            ->setParameter('radius', $radiusKm)
            ->orderBy('p.publishedAt', 'DESC')
            ->setMaxResults(self::MAX_COUNT);

        return $qb->getQuery()->getResult();
    }

    private function baseQuery(\DateTimeImmutable $now, ?int $excludeId): QueryBuilder
    {
        $qb = $this->propertyRepository->createPublishedQueryBuilder($now);
        if (null !== $excludeId) {
            $qb->andWhere('p.id != :excludeId')->setParameter('excludeId', $excludeId);
        }

        return $qb;
    }
}
