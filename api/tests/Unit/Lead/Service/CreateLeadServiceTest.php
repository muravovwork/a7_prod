<?php

declare(strict_types=1);

namespace App\Tests\Unit\Lead\Service;

use App\Dto\LeadCreateDto;
use App\Entity\Lead;
use App\Lead\Service\CreateLeadService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class CreateLeadServiceTest extends TestCase
{
    public function testCreatePersistsACompleteLead(): void
    {
        $dto = new LeadCreateDto();
        $dto->name = 'Анна Иванова';
        $dto->phone = '+7 999 123-45-67';
        $dto->email = 'anna@example.test';
        $dto->comment = 'Нужен просмотр';
        $dto->source = 'property-card';
        $dto->page_url = '/properties/ofis';
        $dto->property_id = 42;
        $dto->consent = true;

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())
            ->method('persist')
            ->with(self::callback(function (Lead $lead): bool {
                return 'Анна Иванова' === $lead->getName()
                    && '+7 999 123-45-67' === $lead->getPhone()
                    && 'anna@example.test' === $lead->getEmail()
                    && true === $lead->isConsent();
            }));
        $entityManager->expects(self::once())->method('flush');

        $lead = (new CreateLeadService($entityManager))->create($dto);

        self::assertSame('property-card', $lead->getSource());
        self::assertSame(42, $lead->getPropertyId());
    }
}
