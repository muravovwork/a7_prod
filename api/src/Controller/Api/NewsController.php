<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Content\Api\Factory\NewsResponseFactory;
use App\Content\Controller\Handler\NewsHandler;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/news', name: 'api_news_')]
final class NewsController
{
    public function __construct(
        private NewsHandler $newsHandler,
        private NewsResponseFactory $newsResponseFactory,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));

        return new JsonResponse($this->newsResponseFactory->createList($this->newsHandler->list($page)));
    }

    #[Route('/{slug}', name: 'detail', methods: ['GET'])]
    public function detail(string $slug): JsonResponse
    {
        $news = $this->newsHandler->get($slug);
        if (null === $news) {
            return new JsonResponse(['error' => 'News not found.'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse($this->newsResponseFactory->createDetail($news));
    }
}
