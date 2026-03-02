<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repository;

use App\Domain\Model\Task;
use App\Domain\Repository\TaskRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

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
    
    public function findById(Uuid $id): ?Task
    {
        return $this->em->find(Task::class, $id);
    }

    public function findByCriteria(array $criteria): array
    {
        return $this->em->getRepository(Task::class)->findBy($criteria);
    }
    public function findAll(): array
    {
        return $this->em->getRepository(Task::class)->findAll();
    }

    public function findByAssignedUserId(int $userId): array
    {
        return $this->em->getRepository(Task::class)->findBy([
            'assignedUserId' => $userId
        ]);
    }
}