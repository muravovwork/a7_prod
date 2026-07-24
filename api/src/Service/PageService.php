<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Page;
use App\Repository\PageRepository;
use App\Infrastructure\Cache\ApiCacheService;

final readonly class PageService
{
    public function __construct(
        private PageRepository $pageRepository,
        private ApiCacheService $cache,
    ) {
    }

    public function findBySlug(string $slug): ?Page
    {
        return $this->cache->get('pages:'.$slug, fn (): ?Page => $this->pageRepository->findBySlug($slug), 600);
    }
}
