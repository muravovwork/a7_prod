<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Catalog\Api\Factory\PropertyResponseFactory;
use App\Catalog\Controller\Handler\PropertyHandler;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/properties', name: 'api_properties_')]
final class PropertyController
{
    public function __construct(
        private PropertyHandler $propertyHandler,
        private PropertyResponseFactory $propertyResponseFactory,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $filters = [
            'city' => $request->query->get('city'),
            'district' => $request->query->get('district'),
            'property_type' => $request->query->get('property_type'),
            'area_min' => $request->query->has('area_min') ? (float) $request->query->get('area_min') : null,
            'area_max' => $request->query->has('area_max') ? (float) $request->query->get('area_max') : null,
            'rent_min' => $request->query->has('rent_min') ? (int) $request->query->get('rent_min') : null,
            'rent_max' => $request->query->has('rent_max') ? (int) $request->query->get('rent_max') : null,
            'sort' => $request->query->get('sort', 'published_at_desc'),
            'page' => (int) $request->query->get('page', 1),
        ];

        $filters = array_filter(
            $filters,
            static fn (mixed $v): bool => null !== $v && '' !== $v && [] !== $v,
        );

        return new JsonResponse($this->propertyResponseFactory->createList($this->propertyHandler->list($filters)));
    }

    #[Route('/{slug}', name: 'detail', methods: ['GET'])]
    public function detail(string $slug): JsonResponse
    {
        $result = $this->propertyHandler->get($slug);
        if (null === $result) {
            return new JsonResponse(['error' => 'Property not found.'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse($this->propertyResponseFactory->createDetail($result['property'], $result['similar']));
    }
}
