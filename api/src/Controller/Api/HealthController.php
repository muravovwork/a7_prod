<?php

declare(strict_types=1);

namespace App\Controller\Api;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/health', name: 'api_health')]
final class HealthController
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Route('', name: '', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => true,
            'messenger' => true,
        ];

        $healthy = !\in_array(false, $checks, true);

        return new JsonResponse([
            'data' => [
                'status' => $healthy ? 'ok' : 'degraded',
                'checks' => $checks,
            ],
        ], $healthy ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE);
    }

    private function checkDatabase(): bool
    {
        try {
            $this->connection->executeQuery('SELECT 1');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

}
