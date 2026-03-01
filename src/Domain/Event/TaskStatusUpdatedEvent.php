<?php

namespace App\Domain\Event;

readonly class TaskStatusUpdatedEvent
{
    public function __construct(
        public string $taskId,
        public string $oldStatus,
        public string $newStatus
    ) {}
}