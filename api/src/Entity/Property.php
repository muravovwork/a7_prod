<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PropertyRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PropertyRepository::class)]
#[ORM\Table(name: 'properties')]
class Property
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $title = '';

    #[ORM\Column(length: 255, unique: true)]
    private string $slug = '';

    #[ORM\Column(name: 'address_line', length: 500)]
    private string $addressLine = '';

    #[ORM\Column(name: 'address_full', length: 1000, nullable: true)]
    private ?string $addressFull = null;

    #[ORM\Column(length: 100)]
    private string $city = '';

    #[ORM\Column(length: 100)]
    private string $district = '';

    #[ORM\Column(name: 'property_type', length: 100)]
    private string $propertyType = 'retail';

    #[ORM\Column(name: 'area_m2', type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $areaM2 = '0';

    #[ORM\Column(name: 'rent_monthly', type: Types::INTEGER, nullable: true)]
    private ?int $rentMonthly = null;

    #[ORM\Column(name: 'rent_terms', type: Types::TEXT, nullable: true)]
    private ?string $rentTerms = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(name: 'floor_plan_path', length: 255, nullable: true)]
    private ?string $floorPlanPath = null;

    #[ORM\Column(name: 'presentation_path', length: 255, nullable: true)]
    private ?string $presentationPath = null;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $characteristics = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 7, nullable: true)]
    private ?string $latitude = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 7, nullable: true)]
    private ?string $longitude = null;

    #[ORM\Column(name: 'featured_on_home')]
    private bool $featuredOnHome = false;

    #[ORM\Column(name: 'meta_title', length: 255, nullable: true)]
    private ?string $metaTitle = null;

    #[ORM\Column(name: 'meta_description', type: Types::TEXT, nullable: true)]
    private ?string $metaDescription = null;

    #[ORM\Column(name: 'published_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $publishedAt = null;

    #[ORM\Column(name: 'created_by', nullable: true)]
    private ?int $createdBy = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /** @var Collection<int, PropertyImage> */
    #[ORM\OneToMany(targetEntity: PropertyImage::class, mappedBy: 'property', fetch: 'EAGER')]
    #[ORM\OrderBy(['sortOrder' => 'ASC'])]
    private Collection $images;

    public function __construct()
    {
        $this->images = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getAddressLine(): string
    {
        return $this->addressLine;
    }

    public function getAddressFull(): ?string
    {
        return $this->addressFull;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function getDistrict(): string
    {
        return $this->district;
    }

    public function getPropertyType(): string
    {
        return $this->propertyType;
    }

    public function getAreaM2(): string
    {
        return $this->areaM2;
    }

    public function getRentMonthly(): ?int
    {
        return $this->rentMonthly;
    }

    public function getRentTerms(): ?string
    {
        return $this->rentTerms;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getFloorPlanPath(): ?string
    {
        return $this->floorPlanPath;
    }

    public function getPresentationPath(): ?string
    {
        return $this->presentationPath;
    }

    /** @return array<string, mixed>|null */
    public function getCharacteristics(): ?array
    {
        return $this->characteristics;
    }

    public function getLatitude(): ?string
    {
        return $this->latitude;
    }

    public function getLongitude(): ?string
    {
        return $this->longitude;
    }

    public function isFeaturedOnHome(): bool
    {
        return $this->featuredOnHome;
    }

    public function getMetaTitle(): ?string
    {
        return $this->metaTitle;
    }

    public function getMetaDescription(): ?string
    {
        return $this->metaDescription;
    }

    public function getPublishedAt(): ?\DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function isPublished(\DateTimeImmutable $now = new \DateTimeImmutable()): bool
    {
        return null !== $this->publishedAt && $this->publishedAt <= $now;
    }

    public function getCreatedBy(): ?int
    {
        return $this->createdBy;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /** @return Collection<int, PropertyImage> */
    public function getImages(): Collection
    {
        return $this->images;
    }
}
