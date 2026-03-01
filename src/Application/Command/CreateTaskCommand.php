<?php

declare(strict_types=1);

namespace App\Application\Command;

readonly class CreateTaskCommand
{
    public function __construct(
        public string $name,
        public ?string $description = null,
        public ?int $assignedUserId = null
    ) {}
}