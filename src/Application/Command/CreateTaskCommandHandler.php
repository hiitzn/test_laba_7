<?php

declare(strict_types=1);

namespace App\Application\Command;

use App\Domain\Factory\TaskFactory;
use App\Domain\Repository\TaskRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class CreateTaskCommandHandler
{
    public function __construct(
        private TaskFactory $taskFactory,
        private TaskRepositoryInterface $taskRepository
    ) {}

    public function __invoke(CreateTaskCommand $command): void
    {
        $task = $this->taskFactory->create(
            $command->name,
            $command->description,
            $command->assignedUserId
        );
        $this->taskRepository->save($task);
    }
}