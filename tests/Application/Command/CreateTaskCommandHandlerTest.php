<?php

declare(strict_types=1);

namespace App\Tests\Application\Command;

use App\Application\Command\CreateTaskCommand;
use App\Application\Command\CreateTaskCommandHandler;
use App\Domain\Factory\TaskFactory;
use App\Domain\Model\Task;
use App\Domain\Repository\TaskRepositoryInterface;
use PHPUnit\Framework\TestCase;

class CreateTaskCommandHandlerTest extends TestCase
{
    public function testItCreatesAndSavesTaskSuccessfully(): void
    {
        $taskFactory = new TaskFactory();
        $taskRepository = $this->createMock(TaskRepositoryInterface::class);
        
        $handler = new CreateTaskCommandHandler($taskFactory, $taskRepository);
        
        $command = new CreateTaskCommand(
            name: 'Add task',
            description: 'TODO',
            assignedUserId: 42
        );
        
        $taskRepository
            ->expects($this->once())
            ->method('save')
            ->with($this->isInstanceOf(Task::class));
        
        $handler($command);
    }

    public function testItThrowsExceptionWhenNameIsEmpty(): void
    {
        $taskFactory = new TaskFactory();
        $taskRepository = $this->createStub(TaskRepositoryInterface::class);
        $handler = new CreateTaskCommandHandler($taskFactory, $taskRepository);
        
        $this->expectException(\InvalidArgumentException::class);
        $command = new CreateTaskCommand(name: '   ');
        $handler($command);
    }
}