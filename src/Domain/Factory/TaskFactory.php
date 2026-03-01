<?php

namespace App\Domain\Factory;

use App\Domain\Model\Task;
use Symfony\Component\Uid\Uuid;

class TaskFactory
{
    public function create(string $name, ?string $description = null, ?int $assignedUserId = null): Task
    {
        $name = trim($name);
        
        if (empty($name)) {
            throw new \InvalidArgumentException('Name cannot be empty.');
        }

        return new Task(Uuid::v7(), $name, $description, $assignedUserId);
    }
}