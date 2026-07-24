<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class LeadCreateDto
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $name = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    public string $phone = '';

    #[Assert\Email]
    #[Assert\Length(max: 255)]
    public ?string $email = null;

    #[Assert\Length(max: 2000)]
    public ?string $comment = null;

    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    public string $source = '';

    #[Assert\Length(max: 500)]
    public ?string $page_url = null;

    #[Assert\Positive]
    public ?int $property_id = null;

    #[Assert\IsTrue(message: 'Consent with privacy policy is required.')]
    public bool $consent = false;
}
