<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Homepage\Controller\Handler\GetHomepageHandler;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/main-page', name: 'api_main_page')]
final class MainPageController
{
    public function __construct(
        private GetHomepageHandler $getHomepageHandler,
    ) {
    }

    #[Route('', name: '', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'data' => $this->getHomepageHandler->get(),
        ]);
    }
}
