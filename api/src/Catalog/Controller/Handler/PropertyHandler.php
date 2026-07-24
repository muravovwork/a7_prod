<?php

declare(strict_types=1);

namespace App\Catalog\Controller\Handler;

use App\Entity\Property;
use App\Service\Property\PropertyCatalogService;
use App\Service\Property\PropertyDetailService;
use App\Service\Property\SimilarPropertiesService;

final readonly class PropertyHandler
{
    public function __construct(
        private PropertyCatalogService $propertyCatalogService,
        private PropertyDetailService $propertyDetailService,
        private SimilarPropertiesService $similarPropertiesService,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{items: list<Property>, meta: array<string, int>}
     */
    public function list(array $filters): array
    {
        return $this->propertyCatalogService->list($filters);
    }

    /**
     * @return array{property: Property, similar: list<Property>}|null
     */
    public function get(string $slug): ?array
    {
        $property = $this->propertyDetailService->findBySlug($slug);
        if (null === $property) {
            return null;
        }

        return [
            'property' => $property,
            'similar' => $this->similarPropertiesService->findSimilar($property),
        ];
    }
}
