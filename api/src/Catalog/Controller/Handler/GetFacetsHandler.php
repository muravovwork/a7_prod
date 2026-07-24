<?php

declare(strict_types=1);

namespace App\Catalog\Controller\Handler;

use App\Service\Property\FacetsService;

final readonly class GetFacetsHandler
{
    public function __construct(
        private FacetsService $facetsService,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        return $this->facetsService->getFacets();
    }
}
