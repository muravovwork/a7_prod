<?php

declare(strict_types=1);

namespace App\Serializer;

use App\Entity\Property;
use App\Entity\PropertyImage;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final class PropertyNormalizer implements NormalizerInterface
{
    public function normalize(mixed $object, ?string $format = null, array $context = []): array
    {
        if (!$object instanceof Property) {
            throw new \InvalidArgumentException('Expected Property entity.');
        }

        $detail = ($context['property_detail'] ?? false) === true;

        $data = [
            'id' => $object->getId(),
            'slug' => $object->getSlug(),
            'title' => $object->getTitle(),
            'address_line' => $object->getAddressLine(),
            'city' => $object->getCity(),
            'district' => $object->getDistrict(),
            'area_m2' => (float) $object->getAreaM2(),
            'rent_monthly' => $object->getRentMonthly(),
            'featured_on_home' => $object->isFeaturedOnHome(),
            'published_at' => $object->getPublishedAt()?->format(\DateTimeInterface::ATOM),
        ];

        if ($detail) {
            $data += [
                'address_full' => $object->getAddressFull(),
                'rent_terms' => $object->getRentTerms(),
                'description' => $object->getDescription(),
                'floor_plan_path' => $object->getFloorPlanPath(),
                'presentation_path' => $object->getPresentationPath(),
                'characteristics' => $object->getCharacteristics(),
                'latitude' => null !== $object->getLatitude() ? (float) $object->getLatitude() : null,
                'longitude' => null !== $object->getLongitude() ? (float) $object->getLongitude() : null,
                'meta_title' => $object->getMetaTitle(),
                'meta_description' => $object->getMetaDescription(),
                'images' => array_map(
                    static fn (PropertyImage $img): array => [
                        'file_path' => $img->getFilePath(),
                        'sort_order' => $img->getSortOrder(),
                        'alt' => $img->getAlt(),
                    ],
                    $object->getImages()->toArray(),
                ),
            ];
        } else {
            $firstImage = $object->getImages()->first();
            $data['cover_image'] = $firstImage instanceof PropertyImage ? $firstImage->getFilePath() : null;
        }

        return $data;
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof Property;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [Property::class => true];
    }
}
