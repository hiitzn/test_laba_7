<?php

declare(strict_types=1);

namespace App\Tests\Application\Command;

use App\Application\Command\ChangeTaskStatusCommand;
use App\Application\Command\ChangeTaskStatusCommandHandler;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\Model\Task;
use App\Domain\Model\TaskStatus;
use App\Domain\Repository\TaskRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

class ChangeTaskStatusCommandHandlerTest extends TestCase
{
    public function testItChangesTaskStatusSuccessfully(): void
    {
        $taskId = Uuid::v7();
        $description = 'Test change status';

        $task = new Task($taskId, $description, null, null);
        
        $repositoryMock = $this->createMock(TaskRepositoryInterface::class);
        
        $repositoryMock->expects($this->once())
            ->method('findById')
            ->with($this->callback(fn(Uuid $id) => $id->equals($taskId)))
            ->willReturn($task);

        $repositoryMock->expects($this->once())
            ->method('save')
            ->with($task);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())
            ->method('flush');

        $handler = new ChangeTaskStatusCommandHandler($repositoryMock, $entityManager);
        $command = new ChangeTaskStatusCommand((string)$taskId, 'IN_PROGRESS');

        $handler($command);

        $this->assertEquals(TaskStatus::IN_PROGRESS, $task->getStatus());
    }

    public function testItThrowsExceptionWhenTaskNotFound(): void
    {
        $taskId = Uuid::v7();
        $repositoryMock = $this->createMock(TaskRepositoryInterface::class);
        
        $repositoryMock->expects($this->once())
            ->method('findById')
            ->willReturn(null);

        $entityManager = $this->createStub(EntityManagerInterface::class);

        $this->expectException(TaskNotFoundException::class);

        $handler = new ChangeTaskStatusCommandHandler($repositoryMock, $entityManager);
        $command = new ChangeTaskStatusCommand((string)$taskId, 'DONE');

        $handler($command);
    }

    public function testItThrowsExceptionWhenUuidIsInvalid(): void
    {
        $repositoryMock = $this->createStub(TaskRepositoryInterface::class);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $handler = new ChangeTaskStatusCommandHandler($repositoryMock, $entityManager);
        $command = new ChangeTaskStatusCommand('invalid-uuid-format', 'DONE');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid task ID format.');

        $handler($command);
    }

    public function testItThrowsExceptionWhenStatusIsInvalid(): void
    {
        $taskId = Uuid::v7();
        $description = 'Test invalid status';
        
        $task = new Task($taskId, $description, null, null);
        
        $repositoryMock = $this->createStub(TaskRepositoryInterface::class);
        $repositoryMock->method('findById')->willReturn($task);

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $handler = new ChangeTaskStatusCommandHandler($repositoryMock, $entityManager);
        $command = new ChangeTaskStatusCommand((string)$taskId, 'IN_PROGRES');

        $this->expectException(\InvalidArgumentException::class);

        $handler($command);
    }
}