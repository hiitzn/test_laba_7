<?php

declare(strict_types=1);

namespace App\Infrastructure\GraphQL\Query;

use App\Domain\Model\Task;
use App\Domain\Model\User;
use App\Domain\Repository\TaskRepositoryInterface;
use App\Infrastructure\GraphQL\Type\EventLogType;
use App\Infrastructure\GraphQL\Type\TaskType;
use App\Infrastructure\GraphQL\Type\UserType;
use App\Infrastructure\Persistence\Entity\DomainEventLog;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Annotation as GQL;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[GQL\Provider]
readonly class TaskQueryResolver
{
    public function __construct(
        private EntityManagerInterface $em,
        private Security $security,
        private TaskRepositoryInterface $taskRepository
    ) {}

    #[GQL\Query(name: "tasks", type: "[Task]")]
    #[GQL\Arg(name: "assignedUserId", type: "Int")]
    public function getTasks(?int $assignedUserId): array
    {
        /** @var \App\Domain\Model\User|null $currentUser */
        $currentUser = $this->security->getUser();

        if ($currentUser === null) {
            throw new AccessDeniedException('You must be logged in to view tasks.');
        }

        // Authorization logic:
        if ($this->security->isGranted('ROLE_ADMIN')) {
            // Admin can see ALL tasks
            if ($assignedUserId !== null) {
                $tasks = $this->taskRepository->findByAssignedUserId($assignedUserId);
            } else {
                $tasks = $this->taskRepository->findAll();
            }
        } else {
            // user without admin role can only see tasks assigned to themselves
            $tasks = $this->taskRepository->findByAssignedUserId($currentUser->getExternalId()); 
       }

        return array_map([$this, 'mapToType'], $tasks);
    }

    #[GQL\Query(name: "taskHistory", type: "[EventLog]")]
    #[GQL\Arg(name: "taskId", type: "String!")]
    public function getTaskHistory(string $taskId): array
    {
        $logs = $this->em->getRepository(DomainEventLog::class)->findBy(
            ['aggregateId' => $taskId],
            ['createdAt' => 'DESC']
        );

        return array_map(function (DomainEventLog $log) {
            $type = new EventLogType();
            $type->eventType = $log->getEventType();
            $type->payload = json_encode($log->getPayload());
            $type->createdAt = $log->getCreatedAt()->format(\DateTimeInterface::ATOM);
            return $type;
        }, $logs);
    }

    private function mapToType(Task $task): TaskType
    {
        $type = new TaskType();
        $type->id = (string) $task->getId();
        $type->name = $task->getName();
        $type->description = $task->getDescription();
        $type->status = $task->getStatus()->value;
        $type->assignedUserId = $task->getAssignedUserId();

        // if there is no assigned user, we can skip fetching user data
        if ($task->getAssignedUserId() === null) {
            return $type;
        }

        // if there is assigned user, we try to fetch user data and attach it to the task type
        if ($task->getAssignedUserId() !== null) {
            $userEntity = $this->em->getRepository(User::class)->findOneBy([
                'externalId' => $task->getAssignedUserId()
            ]);
            $userType = new UserType();
            $userType->externalId = $userEntity->getExternalId();
            $userType->name = $userEntity->getName();
            $userType->email = $userEntity->getEmail();
            
            $type->user = $userType;
        }
        
        return $type;
    }
}