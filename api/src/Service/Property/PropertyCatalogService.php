<?php

declare(strict_types=1);

namespace App\Service\Property;

use App\Entity\Property;
use App\Repository\PropertyRepository;
use App\Infrastructure\Cache\ApiCacheService;
use Doctrine\ORM\Tools\Pagination\Paginator;

final readonly class PropertyCatalogService
{
    private const PER_PAGE = 12;

    public function __construct(
        private PropertyRepository $propertyRepository,
        private ApiCacheService $cache,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{items: list<Property>, meta: array<string, int>}
     */
    public function list(array $filters): array
    {
        $cacheKey = 'properties:list:'.md5(json_encode($filters, \JSON_THROW_ON_ERROR));

        return $this->cache->get($cacheKey, fn (): array => $this->fetchList($filters), 300);
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{items: list<Property>, meta: array<string, int>}
     */
    private function fetchList(array $filters): array
    {
        $now = new \DateTimeImmutable();
        $qb = $this->propertyRepository->createPublishedQueryBuilder($now);

        if ($city = $filters['city'] ?? null) {
            $qb->andWhere('p.city = :city')->setParameter('city', $city);
        }
        if ($district = $filters['district'] ?? null) {
            $qb->andWhere('p.district = :district')->setParameter('district', $district);
        }
        if ($type = $filters['property_type'] ?? null) {
            $qb->andWhere('p.propertyType = :type')->setParameter('type', $type);
        }
        if (isset($filters['area_min'])) {
            $qb->andWhere('p.areaM2 >= :areaMin')->setParameter('areaMin', (string) $filters['area_min']);
        }
        if (isset($filters['area_max'])) {
            $qb->andWhere('p.areaM2 <= :areaMax')->setParameter('areaMax', (string) $filters['area_max']);
        }
        if (isset($filters['rent_min'])) {
            $qb->andWhere('p.rentMonthly >= :rentMin')->setParameter('rentMin', (int) $filters['rent_min']);
        }
        if (isset($filters['rent_max'])) {
            $qb->andWhere('p.rentMonthly <= :rentMax')->setParameter('rentMax', (int) $filters['rent_max']);
        }

        $sort = $filters['sort'] ?? 'published_at_desc';
        match ($sort) {
            'area_asc' => $qb->orderBy('p.areaM2', 'ASC'),
            'area_desc' => $qb->orderBy('p.areaM2', 'DESC'),
            'rent_asc' => $qb->addOrderBy('p.rentMonthly', 'ASC'),
            'rent_desc' => $qb->addOrderBy('p.rentMonthly', 'DESC'),
            default => $qb->orderBy('p.publishedAt', 'DESC'),
        };

        $page = max(1, (int) ($filters['page'] ?? 1));
        $qb->setFirstResult(($page - 1) * self::PER_PAGE)
            ->setMaxResults(self::PER_PAGE);

        $paginator = new Paginator($qb);
        $total = count($paginator);
        $items = iterator_to_array($paginator);

        return [
            'items' => $items,
            'meta' => [
                'page' => $page,
                'per_page' => self::PER_PAGE,
                'total' => $total,
                'total_pages' => (int) ceil($total / self::PER_PAGE),
            ],
        ];
    }
}
