<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Message\Handler;

use App\Domain\Event\TaskCreatedEvent;
use App\Infrastructure\Message\Handler\DomainEventLogHandler;
use App\Infrastructure\Persistence\Entity\DomainEventLog;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class DomainEventLogHandlerTest extends TestCase
{
    public function testItHandlesTaskCreatedEventAndSavesLog(): void
    {
        $name = 'test-domain-event-log';
        $description = 'test domain event log';
        $assignedUserId = 99;
        $entityManagerMock = $this->createMock(EntityManagerInterface::class);
        $handler = new DomainEventLogHandler($entityManagerMock);

        $event = new TaskCreatedEvent('id', $name, $description, $assignedUserId);

        $entityManagerMock->expects($this->once())
            ->method('persist')
            ->with($this->callback(function ($entity) {
                return $entity instanceof DomainEventLog;
            }));

        $entityManagerMock->expects($this->once())
            ->method('flush');

        $handler->handleTaskCreated($event);
    }
}