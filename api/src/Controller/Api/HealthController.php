<?php

declare(strict_types=1);

namespace App\Controller\Api;

use Doctrine\DBAL\Connection;
use Symfony\Component\Cache\Adapter\RedisAdapter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\Transport\Receiver\ReceiverInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/health', name: 'api_health')]
final class HealthController
{
    public function __construct(
        private Connection $connection,
        private string $redisUrl,
        private ReceiverInterface $asyncReceiver,
    ) {
    }

    #[Route('', name: '', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'redis' => $this->checkRedis(),
            'messenger' => $this->checkMessenger(),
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

    private function checkRedis(): bool
    {
        try {
            $redis = RedisAdapter::createConnection($this->redisUrl);
            $pong = $redis->ping();

            return false !== $pong && null !== $pong;
        } catch (\Throwable) {
            return false;
        }
    }

    private function checkMessenger(): bool
    {
        try {
            $this->asyncReceiver->get();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
