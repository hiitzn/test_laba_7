<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repository;

use App\Domain\Model\Task;
use App\Domain\Repository\TaskRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

readonly class TaskRepository implements TaskRepositoryInterface
{
    public function __construct( private EntityManagerInterface $em)
    {
    }
    
    public function save(Task $task): void
    {
        $this->em->persist($task);
        $this->em->flush();
    }
}