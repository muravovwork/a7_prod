<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Content\Api\Factory\PartnerResponseFactory;
use App\Content\Controller\Handler\ListPartnersHandler;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/partners', name: 'api_partners')]
final class PartnerController
{
    public function __construct(
        private ListPartnersHandler $listPartnersHandler,
        private PartnerResponseFactory $partnerResponseFactory,
    ) {
    }

    #[Route('', name: '', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse($this->partnerResponseFactory->createList($this->listPartnersHandler->list()));
    }
}
