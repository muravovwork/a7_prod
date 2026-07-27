<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'fab_settings')]
class FabSetting
{
    #[ORM\Id]
    #[ORM\Column]
    private int $id = 1;

    #[ORM\Column(name: 'photo_path', length: 500, nullable: true)]
    private ?string $photoPath = null;

    #[ORM\Column(length: 255)]
    private string $name = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $subtitle = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $message = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(name: 'whatsapp_url', length: 500, nullable: true)]
    private ?string $whatsappUrl = null;

    #[ORM\Column(name: 'telegram_url', length: 500, nullable: true)]
    private ?string $telegramUrl = null;

    #[ORM\Column(name: 'is_visible')]
    private bool $isVisible = false;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function getId(): int
    {
        return $this->id;
    }

    public function getPhotoPath(): ?string
    {
        return $this->photoPath;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSubtitle(): ?string
    {
        return $this->subtitle;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function getWhatsappUrl(): ?string
    {
        return $this->whatsappUrl;
    }

    public function getTelegramUrl(): ?string
    {
        return $this->telegramUrl;
    }

    public function isVisible(): bool
    {
        return $this->isVisible;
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
