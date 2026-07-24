<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Entity\Lead;
use App\Message\SendLeadEmailMessage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;

#[AsMessageHandler]
final readonly class SendLeadEmailMessageHandler
{
    /**
     * @param list<string> $leadNotificationEmails
     */
    public function __construct(
        private EntityManagerInterface $em,
        private MailerInterface $mailer,
        private array $leadNotificationEmails,
    ) {
    }

    public function __invoke(SendLeadEmailMessage $message): void
    {
        $lead = $this->em->find(Lead::class, $message->leadId);
        if (!$lead instanceof Lead) {
            return;
        }

        $recipients = array_filter($this->leadNotificationEmails);
        if ([] === $recipients) {
            return;
        }

        $body = sprintf(
            "New lead #%d\n\nName: %s\nPhone: %s\nEmail: %s\nSource: %s\nPage: %s\nProperty ID: %s\nComment:\n%s\n",
            $lead->getId(),
            $lead->getName(),
            $lead->getPhone(),
            $lead->getEmail() ?? '—',
            $lead->getSource(),
            $lead->getPageUrl() ?? '—',
            null !== $lead->getPropertyId() ? (string) $lead->getPropertyId() : '—',
            $lead->getComment() ?? '—',
        );

        $email = (new Email())
            ->subject(sprintf('[A7] New lead from %s', $lead->getSource()))
            ->text($body);

        foreach ($recipients as $address) {
            $email->addTo($address);
        }

        $this->mailer->send($email);
    }
}
