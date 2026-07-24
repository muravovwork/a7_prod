<?php

declare(strict_types=1);

namespace App\Content\Controller\Handler;

use App\Service\PartnerService;

final readonly class ListPartnersHandler
{
    public function __construct(
        private PartnerService $partnerService,
    ) {
    }

    /**
     * @return list<\App\Entity\Partner>
     */
    public function list(): array
    {
        return $this->partnerService->listPublished();
    }
}
