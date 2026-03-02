<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\EventSubscriber;

use App\Domain\Event\TaskCreatedEvent;
use App\Infrastructure\EventSubscriber\DomainEventDispatcherSubscriber;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

class DomainEventDispatcherSubscriberTest extends TestCase
{
    public function testItDispatchesEventsOnFlush(): void
    {
        $name = 'test-domain-event-dispatcher';
        $description = 'test domain event dispatcher';

        $messageBusMock = $this->createMock(MessageBusInterface::class);
        $subscriber = new DomainEventDispatcherSubscriber($messageBusMock);

        $event = new TaskCreatedEvent('id', $name, $description, null);
        
        $dummyEntity = new class($event) {
            public function __construct(private readonly object $event) {}
            public function releaseEvents(): array { return [$this->event]; }
        };

        $emMock = $this->createStub(EntityManagerInterface::class);

        $postPersistArgs = new PostPersistEventArgs($dummyEntity, $emMock);
        $postFlushArgs = new PostFlushEventArgs($emMock);

        $messageBusMock->expects($this->once())
            ->method('dispatch')
            ->with($event)
            ->willReturn(new Envelope($event));

        $subscriber->postPersist($postPersistArgs);
        $subscriber->postFlush($postFlushArgs);
    }
}