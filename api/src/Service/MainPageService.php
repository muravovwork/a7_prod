<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\FabSetting;
use App\Entity\MainPageSetting;
use App\Entity\Property;
use App\Repository\PropertyRepository;
use App\Infrastructure\Cache\ApiCacheService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final readonly class MainPageService
{
    public function __construct(
        private EntityManagerInterface $em,
        private PropertyRepository $propertyRepository,
        private PartnerService $partnerService,
        private ApiCacheService $cache,
        private NormalizerInterface $normalizer,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getPayload(): array
    {
        return $this->cache->get('main-page', function (): array {
            $settings = $this->em->find(MainPageSetting::class, 1);
            $fab = $this->em->find(FabSetting::class, 1);

            return [
                'hero' => [
                    'title' => $settings?->getHeroTitle() ?? '',
                    'subtitle' => $settings?->getHeroSubtitle() ?? '',
                ],
                'advantages' => $settings?->getAdvantages() ?? [],
                'featured_properties' => $this->normalizeProperties($this->fetchFeaturedProperties()),
                'partners' => $this->normalizePartners($this->partnerService->listPublished()),
                'contact_widget' => $this->normalizeFab($fab),
            ];
        }, 600);
    }

    /**
     * @return list<Property>
     */
    private function fetchFeaturedProperties(): array
    {
        $now = new \DateTimeImmutable();

        return $this->propertyRepository->createPublishedQueryBuilder($now)
            ->andWhere('p.featuredOnHome = true')
            ->orderBy('p.publishedAt', 'DESC')
            ->setMaxResults(6)
            ->getQuery()
            ->getResult();
    }

    /**
     * @param list<Property> $properties
     *
     * @return list<array<string, mixed>>
     */
    private function normalizeProperties(array $properties): array
    {
        return array_map(
            fn (Property $p): array => $this->normalizer->normalize($p, 'json'),
            $properties,
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function normalizeFab(?FabSetting $fab): ?array
    {
        if (null === $fab || !$fab->isVisible() || null === $fab->getPhotoPath()) {
            return null;
        }

        return [
            'photo_path' => $fab->getPhotoPath(),
            'name' => $fab->getName(),
            'subtitle' => $fab->getSubtitle(),
            'message' => $fab->getMessage(),
            'phone' => $fab->getPhone(),
            'whatsapp_url' => $fab->getWhatsappUrl(),
            'telegram_url' => $fab->getTelegramUrl(),
        ];
    }

    /**
     * @param list<\App\Entity\Partner> $partners
     *
     * @return list<array<string, mixed>>
     */
    private function normalizePartners(array $partners): array
    {
        return array_map(static fn (\App\Entity\Partner $partner): array => [
            'id' => $partner->getId(),
            'name' => $partner->getName(),
            'logo_path' => $partner->getLogoPath(),
            'url' => $partner->getUrl(),
            'sort_order' => $partner->getSortOrder(),
        ], $partners);
    }
}
