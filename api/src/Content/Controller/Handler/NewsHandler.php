<?php

declare(strict_types=1);

namespace App\Content\Controller\Handler;

use App\Entity\News;
use App\Service\NewsService;

final readonly class NewsHandler
{
    public function __construct(
        private NewsService $newsService,
    ) {
    }

    /**
     * @return array{items: list<News>, meta: array<string, int>}
     */
    public function list(int $page): array
    {
        return $this->newsService->list($page);
    }

    public function get(string $slug): ?News
    {
        return $this->newsService->findBySlug($slug);
    }
}
