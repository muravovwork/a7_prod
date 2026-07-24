<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Partner;
use App\Repository\PartnerRepository;
use App\Infrastructure\Cache\ApiCacheService;

final readonly class PartnerService
{
    public function __construct(
        private PartnerRepository $partnerRepository,
        private ApiCacheService $cache,
    ) {
    }

    /**
     * @return list<Partner>
     */
    public function listPublished(): array
    {
        return $this->cache->get('partners', function (): array {
            return $this->partnerRepository->findBy(
                ['isPublished' => true],
                ['sortOrder' => 'ASC', 'name' => 'ASC'],
            );
        }, 600);
    }
}
