<?php

declare(strict_types=1);

namespace App\Application\Command;

use App\Domain\Factory\TaskFactory;
use App\Domain\Repository\TaskRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class CreateTaskCommandHandler
{
    public function __construct(
        private TaskFactory $taskFactory,
        private TaskRepositoryInterface $taskRepository,
        private UserRepositoryInterface $userRepository,
        private EntityManagerInterface $em
    ) {}

    public function __invoke(CreateTaskCommand $command): void
    {
        // Validation user
        if ($command->assignedUserId !== null) {
            $user = $this->userRepository->findByExternalId($command->assignedUserId);
            if ($user === null) {
                throw new \InvalidArgumentException(sprintf('Użytkownik o zewnętrznym ID "%d" nie istnieje w systemie.', $command->assignedUserId));
            }
        }

        $task = $this->taskFactory->create(
            $command->taskId,
            $command->name,
            $command->description,
            $command->assignedUserId
        );
        $this->taskRepository->save($task);
        $this->em->flush();
    }
}