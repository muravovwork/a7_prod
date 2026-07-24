<?php

declare(strict_types=1);

namespace App\Lead\Controller\Handler;

use App\Dto\LeadCreateDto;
use App\Lead\Service\CreateLeadService;
use App\Message\SendLeadEmailMessage;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class CreateLeadHandler
{
    public function __construct(
        private CreateLeadService $createLeadService,
        private MessageBusInterface $messageBus,
    ) {
    }

    /**
     * @return array{id: int}
     */
    public function handle(LeadCreateDto $dto): array
    {
        $lead = $this->createLeadService->create($dto);
        $leadId = $lead->getId();

        if (null === $leadId) {
            throw new \LogicException('Persisted lead must have an identifier.');
        }

        $this->messageBus->dispatch(new SendLeadEmailMessage($leadId));

        return ['id' => $leadId];
    }
}
