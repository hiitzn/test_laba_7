<?php

declare(strict_types=1);

namespace App\Application\Command;

use Symfony\Component\Uid\Uuid;

readonly class CreateTaskCommand
{
    public function __construct(
        public Uuid $taskId,
        public string $name,
        public ?string $description = null,
        public ?int $assignedUserId = null
    ) {}
}