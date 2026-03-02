<?php

declare(strict_types=1);

namespace App\Application\Command;

readonly class ChangeTaskStatusCommand
{
    public function __construct( public string $taskId, public string $status) 
    {}
}