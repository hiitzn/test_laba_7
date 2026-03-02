<?php

declare(strict_types=1);

namespace App\Tests\Application\Command;

use App\Application\Command\CreateTaskCommand;
use App\Application\Command\CreateTaskCommandHandler;
use App\Domain\Factory\TaskFactory;
use App\Domain\Model\Task;
use App\Domain\Model\User;
use App\Domain\Repository\TaskRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

class CreateTaskCommandHandlerTest extends TestCase
{
    public function testItCreatesAndSavesTaskSuccessfully(): void
    {
        $taskFactory = new TaskFactory();
        $taskRepository = $this->createMock(TaskRepositoryInterface::class);
        $userRepository = $this->createMock(UserRepositoryInterface::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        
        $mockUser = $this->createStub(User::class);
        $userRepository
            ->expects($this->once())
            ->method('findByExternalId')
            ->with(42)
            ->willReturn($mockUser);
        
        $handler = new CreateTaskCommandHandler($taskFactory, $taskRepository, $userRepository, $entityManager);
        
        $command = new CreateTaskCommand(
            taskId: Uuid::v7(), 
            name: 'Add task',
            description: 'TODO',
            assignedUserId: 42
        );
        
        $taskRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->isInstanceOf(Task::class));

        $entityManager
            ->expects($this->once())
            ->method('flush');
        
        $handler($command);
    }

    public function testItThrowsExceptionWhenNameIsEmpty(): void
    {
        $taskFactory = new TaskFactory();
        $taskRepository = $this->createStub(TaskRepositoryInterface::class);
        $userRepository = $this->createStub(UserRepositoryInterface::class);
        $entityManager = $this->createStub(EntityManagerInterface::class);

        $handler = new CreateTaskCommandHandler($taskFactory, $taskRepository, $userRepository, $entityManager);
        
        $this->expectException(\InvalidArgumentException::class);
        
        $command = new CreateTaskCommand(
            taskId: Uuid::v7(), 
            name: '   '
        );
        
        $handler($command);
    }
}