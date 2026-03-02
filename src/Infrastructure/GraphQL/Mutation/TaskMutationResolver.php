<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Mutation;

use App\Application\Command\ChangeTaskStatusCommand;
use App\Application\Command\CreateTaskCommand;
use Overblog\GraphQLBundle\Annotation as GQL;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[GQL\Provider]
readonly class TaskMutationResolver
{
    public function __construct(
        private MessageBusInterface $messageBus,
        private Security $security
    ) {}

    #[GQL\Mutation(name: "createTask", type: "String!")]
    #[GQL\Arg(name: "name", type: "String!")]
    #[GQL\Arg(name: "description", type: "String")]
    #[GQL\Arg(name: "assignedUserId", type: "Int")]
    public function createTask(string $name, ?string $description, ?int $assignedUserId): string
    {
        $this->denyAccessUnlessLoggedIn();
        // generate a new UUID for the task
        $taskId = Uuid::v7();
        $command = new CreateTaskCommand($taskId, $name, $description, $assignedUserId);
        $this->messageBus->dispatch($command);
        
        return (string) $taskId;
    }

    #[GQL\Mutation(name: "changeTaskStatus", type: "Boolean!")]
    #[GQL\Arg(name: "taskId", type: "String!")]
    #[GQL\Arg(name: "status", type: "String!")]
    public function changeTaskStatus(string $taskId, string $status): bool
    {
        $this->denyAccessUnlessLoggedIn();

        $command = new ChangeTaskStatusCommand($taskId, $status);
        $this->messageBus->dispatch($command);
        
        return true;
    }

    private function denyAccessUnlessLoggedIn(): void
    {
        if ($this->security->getUser() === null) {
            throw new AccessDeniedException('You must be logged in to perform this action.');
        }
    }
}