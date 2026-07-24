<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Content\Api\Factory\PageResponseFactory;
use App\Content\Controller\Handler\GetPageHandler;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/pages', name: 'api_pages_')]
final class PageController
{
    public function __construct(
        private GetPageHandler $getPageHandler,
        private PageResponseFactory $pageResponseFactory,
    ) {
    }

    #[Route('/{slug}', name: 'detail', methods: ['GET'])]
    public function detail(string $slug): JsonResponse
    {
        $page = $this->getPageHandler->get($slug);
        if (null === $page) {
            return new JsonResponse(['error' => 'Page not found.'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse($this->pageResponseFactory->create($page));
    }
}
