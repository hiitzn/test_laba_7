<?php

declare(strict_types=1);

namespace App\Application\Command;

use App\Domain\Exception\TaskNotFoundException;
use App\Domain\Model\TaskStatus;
use App\Domain\Repository\TaskRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Uid\Uuid;

#[AsMessageHandler]
readonly class ChangeTaskStatusCommandHandler
{
    public function __construct(
        private TaskRepositoryInterface $taskRepository,
        private EntityManagerInterface $entityManager
    ) {}

    public function __invoke(ChangeTaskStatusCommand $command): void
    {
        try {
            $id = Uuid::fromString($command->taskId);
        } catch (\InvalidArgumentException $e) {
            throw new \InvalidArgumentException('Invalid task ID format.');
        }

        $task = $this->taskRepository->findById($id);

        if ($task === null) {
            throw new TaskNotFoundException(sprintf('Task with ID "%s" not found.', $command->taskId));
        }

        try {
            $statusEnum = TaskStatus::from($command->status);
        } catch (\ValueError $e) {
            throw new \InvalidArgumentException(sprintf('Invalid status: "%s". Available statuses are: TODO, IN_PROGRESS, DONE.', $command->status));
        }
        
        $task->changeStatus($statusEnum);

        $this->taskRepository->save($task);
        $this->entityManager->flush();
    }
}