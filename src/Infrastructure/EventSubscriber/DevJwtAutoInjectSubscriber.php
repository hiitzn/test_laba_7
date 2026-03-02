<?php

declare(strict_types=1);

namespace App\Infrastructure\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

// DEV SECURITY
class DevJwtAutoInjectSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly string $appEnv,
        private readonly string $testToken
    ) {}

    public static function getSubscribedEvents(): array
    {
        // Use a high priority to ensure this runs before security listeners
        return [KernelEvents::REQUEST => ['onKernelRequest', 100]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        // work only in dev environment and if test token is set
        if ($this->appEnv !== 'dev' || empty($this->testToken)) {
            return;
        }

        $request = $event->getRequest();

        // if Authorization header is not already set, inject the test token
        if (!$request->headers->has('Authorization')) {
            $request->headers->set('Authorization', 'Bearer ' . $this->testToken);
        }
    }
}