<?php

declare(strict_types=1);

namespace App\Catalog\Api\Factory;

use App\Entity\Property;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final readonly class PropertyResponseFactory
{
    public function __construct(
        private NormalizerInterface $normalizer,
    ) {
    }

    /**
     * @param array{items: list<Property>, meta: array<string, int>} $envelope
     *
     * @return array{data: list<array<string, mixed>>, meta: array<string, int>}
     */
    public function createList(array $envelope): array
    {
        return [
            'data' => $this->normalizer->normalize($envelope['items'], 'json'),
            'meta' => $envelope['meta'],
        ];
    }

    /**
     * @param list<Property> $similar
     *
     * @return array{data: array<string, mixed>}
     */
    public function createDetail(Property $property, array $similar): array
    {
        $detail = $this->normalizer->normalize($property, 'json', ['property_detail' => true]);
        $detail['similar'] = $this->normalizer->normalize($similar, 'json');

        return ['data' => $detail];
    }
}
