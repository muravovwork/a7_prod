<?php

declare(strict_types=1);

namespace App\Content\Controller\Handler;

use App\Entity\Page;
use App\Service\PageService;

final readonly class GetPageHandler
{
    public function __construct(
        private PageService $pageService,
    ) {
    }

    public function get(string $slug): ?Page
    {
        return $this->pageService->findBySlug($slug);
    }
}
