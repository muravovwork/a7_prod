<?php

declare(strict_types=1);

namespace App\Content\Api\Factory;

use App\Entity\Page;

final class PageResponseFactory
{
    /**
     * @return array{data: array<string, mixed>}
     */
    public function create(Page $page): array
    {
        return [
            'data' => [
                'slug' => $page->getSlug(),
                'title' => $page->getTitle(),
                'seo_title' => $page->getSeoTitle(),
                'seo_description' => $page->getSeoDescription(),
                'content' => $page->getContent(),
            ],
        ];
    }
}
