<?php

declare(strict_types=1);

namespace App\Homepage\Controller\Handler;

use App\Service\MainPageService;

final readonly class GetHomepageHandler
{
    public function __construct(
        private MainPageService $mainPageService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        return $this->mainPageService->getPayload();
    }
}
