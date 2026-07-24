<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'main_page_settings')]
class MainPageSetting
{
    #[ORM\Id]
    #[ORM\Column]
    private int $id = 1;

    #[ORM\Column(name: 'hero_title', length: 255)]
    private string $heroTitle = '';

    #[ORM\Column(name: 'hero_subtitle', type: Types::TEXT)]
    private string $heroSubtitle = '';

    /** @var list<array<string, mixed>>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $advantages = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function getId(): int
    {
        return $this->id;
    }

    public function getHeroTitle(): string
    {
        return $this->heroTitle;
    }

    public function getHeroSubtitle(): string
    {
        return $this->heroSubtitle;
    }

    /** @return list<array<string, mixed>>|null */
    public function getAdvantages(): ?array
    {
        return $this->advantages;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
