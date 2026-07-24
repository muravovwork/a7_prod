<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\News;
use App\Repository\NewsRepository;
use App\Infrastructure\Cache\ApiCacheService;
use Doctrine\ORM\Tools\Pagination\Paginator;

final readonly class NewsService
{
    private const PER_PAGE = 10;

    public function __construct(
        private NewsRepository $newsRepository,
        private ApiCacheService $cache,
    ) {
    }

    /**
     * @return array{items: list<News>, meta: array<string, int>}
     */
    public function list(int $page = 1): array
    {
        $cacheKey = 'news:list:'.$page;

        return $this->cache->get($cacheKey, function () use ($page): array {
            $now = new \DateTimeImmutable();
            $qb = $this->newsRepository->createPublishedQueryBuilder($now)
                ->orderBy('n.publishedAt', 'DESC')
                ->setFirstResult(($page - 1) * self::PER_PAGE)
                ->setMaxResults(self::PER_PAGE);

            $paginator = new Paginator($qb);
            $total = count($paginator);

            return [
                'items' => iterator_to_array($paginator),
                'meta' => [
                    'page' => $page,
                    'per_page' => self::PER_PAGE,
                    'total' => $total,
                    'total_pages' => (int) ceil($total / self::PER_PAGE),
                ],
            ];
        }, 300);
    }

    public function findBySlug(string $slug): ?News
    {
        return $this->cache->get('news:'.$slug, fn (): ?News => $this->newsRepository->findPublishedBySlug($slug, new \DateTimeImmutable()), 300);
    }
}
