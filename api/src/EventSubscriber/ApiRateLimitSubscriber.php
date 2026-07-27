<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactory;

final class ApiRateLimitSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private RateLimiterFactory $apiReadLimiter,
        private RateLimiterFactory $apiLeadsLimiter,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onRequest', 20],
        ];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        $path = $request->getPathInfo();
        if ('/api/health' === $path || '/api/internal/cache/invalidate' === $path) {
            return;
        }

        $ip = $request->getClientIp() ?? 'anonymous';

        if (Request::METHOD_POST === $request->getMethod() && '/api/leads' === $path) {
            $limiter = $this->apiLeadsLimiter->create($ip);
        } else {
            $limiter = $this->apiReadLimiter->create($ip);
        }

        if (!$limiter->consume(1)->isAccepted()) {
            throw new TooManyRequestsHttpException(null, 'Rate limit exceeded.');
        }
    }
}
