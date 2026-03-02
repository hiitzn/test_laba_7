<?php

declare(strict_types=1);

namespace App\Infrastructure\Message\Handler;

use App\Domain\Event\TaskCreatedEvent;
use App\Domain\Event\TaskStatusUpdatedEvent;
use App\Infrastructure\Persistence\Entity\DomainEventLog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

class DomainEventLogHandler
{
    public function __construct(
        private readonly EntityManagerInterface $em
    ) {}

    #[AsMessageHandler]
    public function handleTaskCreated(TaskCreatedEvent $event): void
    {
        $log = new DomainEventLog(
            $event->taskId,
            'TaskCreatedEvent',
            [
                'name' => $event->name,
                'assignedUserId' => $event->assignedUserId
            ]
        );

        $this->saveLog($log);
    }

    #[AsMessageHandler]
    public function handleTaskStatusUpdated(TaskStatusUpdatedEvent $event): void
    {
        $log = new DomainEventLog(
            $event->taskId,
            'TaskStatusUpdatedEvent',
            [
                'oldStatus' => $event->oldStatus,
                'newStatus' => $event->newStatus
            ]
        );

        $this->saveLog($log);
    }

    private function saveLog(DomainEventLog $log): void
    {
        $this->em->persist($log);
        $this->em->flush();
    }
}