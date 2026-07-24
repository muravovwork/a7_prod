<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Catalog\Controller\Handler\GetFacetsHandler;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/facets', name: 'api_facets')]
final class FacetController
{
    public function __construct(
        private GetFacetsHandler $getFacetsHandler,
    ) {
    }

    #[Route('', name: '', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'data' => $this->getFacetsHandler->get(),
        ]);
    }
}
