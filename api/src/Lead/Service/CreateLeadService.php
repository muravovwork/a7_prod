<?php

declare(strict_types=1);

namespace App\Lead\Service;

use App\Dto\LeadCreateDto;
use App\Entity\Lead;
use Doctrine\ORM\EntityManagerInterface;

final readonly class CreateLeadService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function create(LeadCreateDto $dto): Lead
    {
        $lead = (new Lead())
            ->setName($dto->name)
            ->setPhone($dto->phone)
            ->setEmail($dto->email)
            ->setComment($dto->comment)
            ->setSource($dto->source)
            ->setPageUrl($dto->page_url)
            ->setPropertyId($dto->property_id)
            ->setConsent($dto->consent);

        $this->entityManager->persist($lead);
        $this->entityManager->flush();

        return $lead;
    }
}
