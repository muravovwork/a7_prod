<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'property_images')]
class PropertyImage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Property::class, inversedBy: 'images')]
    #[ORM\JoinColumn(name: 'property_id', nullable: false, onDelete: 'CASCADE')]
    private Property $property;

    #[ORM\Column(name: 'file_path', length: 500)]
    private string $filePath = '';

    #[ORM\Column(name: 'sort_order')]
    private int $sortOrder = 0;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $alt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProperty(): Property
    {
        return $this->property;
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function getAlt(): ?string
    {
        return $this->alt;
    }
}
