<?php

namespace App\Domain\Event;

readonly class TaskCreatedEvent
{
    public function __construct(
        public string $taskId,
        public string $name,
        public readonly ?string $description,
        public ?int $assignedUserId
    ) {}
}