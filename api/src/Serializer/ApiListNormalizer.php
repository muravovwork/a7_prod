<?php

declare(strict_types=1);

namespace App\Serializer;

use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Wraps list payloads as { data, meta }.
 */
final class ApiListNormalizer implements NormalizerInterface, NormalizerAwareInterface
{
    use NormalizerAwareTrait;

    public function normalize(mixed $object, ?string $format = null, array $context = []): array
    {
        if (!\is_array($object) || !isset($object['items'], $object['meta'])) {
            throw new \InvalidArgumentException('Expected list envelope with items and meta.');
        }

        return [
            'data' => $this->normalizer->normalize($object['items'], $format, $context),
            'meta' => $object['meta'],
        ];
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        return \is_array($data) && ($context['api_list'] ?? false) === true;
    }

    public function getSupportedTypes(?string $format): array
    {
        return ['array' => false];
    }
}
