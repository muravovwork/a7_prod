<?php

declare(strict_types=1);

namespace App\Content\Api\Factory;

use App\Entity\Partner;

final class PartnerResponseFactory
{
    /**
     * @param list<Partner> $partners
     *
     * @return array{data: list<array<string, mixed>>}
     */
    public function createList(array $partners): array
    {
        return [
            'data' => array_map(
                static fn (Partner $partner): array => [
                    'id' => $partner->getId(),
                    'name' => $partner->getName(),
                    'logo_path' => $partner->getLogoPath(),
                    'url' => $partner->getUrl(),
                    'sort_order' => $partner->getSortOrder(),
                ],
                $partners,
            ),
        ];
    }
}
