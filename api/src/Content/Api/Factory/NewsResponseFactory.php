<?php

declare(strict_types=1);

namespace App\Content\Api\Factory;

use App\Entity\News;

final class NewsResponseFactory
{
    /**
     * @param array{items: list<News>, meta: array<string, int>} $envelope
     *
     * @return array{data: list<array<string, mixed>>, meta: array<string, int>}
     */
    public function createList(array $envelope): array
    {
        return [
            'data' => array_map($this->createListItem(...), $envelope['items']),
            'meta' => $envelope['meta'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function createDetail(News $news): array
    {
        return [
            'data' => [
                'id' => $news->getId(),
                'slug' => $news->getSlug(),
                'title' => $news->getTitle(),
                'excerpt' => $news->getExcerpt(),
                'body' => $news->getBody(),
                'cover_path' => $news->getCoverPath(),
                'published_at' => $news->getPublishedAt()?->format(\DateTimeInterface::ATOM),
                'meta_title' => $news->getMetaTitle(),
                'meta_description' => $news->getMetaDescription(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function createListItem(News $news): array
    {
        return [
            'id' => $news->getId(),
            'slug' => $news->getSlug(),
            'title' => $news->getTitle(),
            'excerpt' => $news->getExcerpt(),
            'cover_path' => $news->getCoverPath(),
            'published_at' => $news->getPublishedAt()?->format(\DateTimeInterface::ATOM),
        ];
    }
}
