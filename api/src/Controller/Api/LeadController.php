<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Dto\LeadCreateDto;
use App\Lead\Controller\Handler\CreateLeadHandler;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/leads', name: 'api_leads')]
final class LeadController
{
    public function __construct(
        private CreateLeadHandler $createLeadHandler,
    ) {
    }

    #[Route('', name: '', methods: ['POST'])]
    public function create(#[MapRequestPayload] LeadCreateDto $dto): JsonResponse
    {
        return new JsonResponse([
            'data' => $this->createLeadHandler->handle($dto),
        ], Response::HTTP_CREATED);
    }
}
