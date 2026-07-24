<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class HttpCacheSubscriber implements EventSubscriberInterface
{
    private const DEFAULT_MAX_AGE = 300;
    private const LONG_MAX_AGE = 600;

    /** @var list<string> */
    private const LONG_CACHE_PATHS = [
        '/api/properties',
        '/api/main-page',
    ];

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onRequest', 0],
            KernelEvents::RESPONSE => ['onResponse', -10],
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

        if (Request::METHOD_GET !== $request->getMethod()) {
            return;
        }

        $etag = $request->headers->get('If-None-Match');
        if ($etag) {
            $request->attributes->set('_if_none_match', $etag);
        }
    }

    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $response = $event->getResponse();

        if (!str_starts_with($request->getPathInfo(), '/api')) {
            return;
        }

        if (Request::METHOD_GET !== $request->getMethod() || !$response->isSuccessful()) {
            return;
        }

        if ('/api/health' === $request->getPathInfo()) {
            return;
        }

        $maxAge = \in_array($request->getPathInfo(), self::LONG_CACHE_PATHS, true)
            ? self::LONG_MAX_AGE
            : self::DEFAULT_MAX_AGE;

        $etag = '"'.hash('xxh128', $response->getContent()).'"';
        $response->headers->set('ETag', $etag);
        $response->headers->set('Cache-Control', sprintf('public, max-age=%d', $maxAge));

        if ($request->attributes->get('_if_none_match') === $etag) {
            $response->setStatusCode(Response::HTTP_NOT_MODIFIED);
            $response->setContent('');
        }
    }
}
