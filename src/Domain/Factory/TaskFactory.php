<?php

namespace App\Domain\Factory;

use App\Domain\Model\Task;
use Symfony\Component\Uid\Uuid;

class TaskFactory
{
    public function create(Uuid $id, string $name, ?string $description = null, ?int $assignedUserId = null): Task
    {
        $name = trim($name);
        
        if (empty($name)) {
            throw new \InvalidArgumentException('Name cannot be empty.');
        }

        return new Task($id, $name, $description, $assignedUserId);
    }
}