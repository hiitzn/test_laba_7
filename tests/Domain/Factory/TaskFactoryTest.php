<?php

declare(strict_types=1);

namespace App\Tests\Domain\Factory;

use App\Domain\Factory\TaskFactory;
use App\Domain\Model\Task;
use PHPUnit\Framework\TestCase;

class TaskFactoryTest extends TestCase
{
    public function testItCreatesTaskSuccessfully(): void
    {
        $factory = new TaskFactory();
        $name = 'Test';
        $description = 'Test description';
        $assignedUserId = 123;
        
        $task = $factory->create($name, $description, $assignedUserId);

        $this->assertInstanceOf(Task::class, $task);
        $this->assertEquals($name, $task->getName());
        $this->assertEquals($description, $task->getDescription());
        $this->assertEquals('TODO', $task->getStatus()->value);
        
        // check if Event Sourcing is working
        $events = $task->releaseEvents();
        $this->assertCount(1, $events);
        $this->assertEquals($name, $events[0]->name);
    }

    public function testItThrowsExceptionWhenNameIsEmpty(): void
    {
        $factory = new TaskFactory();
        $this->expectException(\InvalidArgumentException::class);
        $factory->create('   ');
    }
}