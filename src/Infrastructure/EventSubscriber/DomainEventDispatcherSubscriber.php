<?php

declare(strict_types=1);

namespace App\Infrastructure\EventSubscriber;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsDoctrineListener(event: Events::postPersist)]
#[AsDoctrineListener(event: Events::postUpdate)]
#[AsDoctrineListener(event: Events::postFlush)]
class DomainEventDispatcherSubscriber
{
    private array $entities = [];
    private bool $isDispatching = false;

    public function __construct(
        private readonly MessageBusInterface $messageBus
    ) {}

    public function postPersist(PostPersistEventArgs $args): void
    {
        $this->keepEntity($args->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $this->keepEntity($args->getObject());
    }

    private function keepEntity(object $entity): void
    {
        if (method_exists($entity, 'releaseEvents')) {
            $this->entities[] = $entity;
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if ($this->isDispatching || empty($this->entities)) {
            return;
        }

        $this->isDispatching = true;
        $entities = $this->entities;
        $this->entities = [];

        try {
            foreach ($entities as $entity) {
                foreach ($entity->releaseEvents() as $event) {
                    $this->messageBus->dispatch($event);
                }
            }
        } finally {
            $this->isDispatching = false;
        }
    }
}