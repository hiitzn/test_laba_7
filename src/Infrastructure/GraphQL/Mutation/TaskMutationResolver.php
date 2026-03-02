<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Mutation;

use App\Application\Command\ChangeTaskStatusCommand;
use App\Application\Command\CreateTaskCommand;
use Overblog\GraphQLBundle\Annotation as GQL;
use Symfony\Component\Messenger\MessageBusInterface;

#[GQL\Provider]
readonly class TaskMutationResolver
{
    public function __construct(
        private MessageBusInterface $messageBus
    ) {}

    #[GQL\Mutation(name: "createTask", type: "Boolean!")]
    #[GQL\Arg(name: "name", type: "String!")]
    #[GQL\Arg(name: "description", type: "String")]
    #[GQL\Arg(name: "assignedUserId", type: "Int")]
    public function createTask(string $name, ?string $description, ?int $assignedUserId): bool
    {
        $command = new CreateTaskCommand($name, $description, $assignedUserId);
        $this->messageBus->dispatch($command);
        
        return true;
    }

    #[GQL\Mutation(name: "changeTaskStatus", type: "Boolean!")]
    #[GQL\Arg(name: "taskId", type: "String!")]
    #[GQL\Arg(name: "status", type: "String!")]
    public function changeTaskStatus(string $taskId, string $status): bool
    {
        $command = new ChangeTaskStatusCommand($taskId, $status);
        $this->messageBus->dispatch($command);
        
        return true;
    }
}