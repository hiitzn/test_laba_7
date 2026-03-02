<?php

namespace App\Domain\Model;

use App\Domain\Event\TaskCreatedEvent;
use App\Domain\Event\TaskStatusUpdatedEvent;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'tasks')]
class Task
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\Column(type: 'string', length: 255)]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description;

    #[ORM\Column(type: 'string', enumType: TaskStatus::class)]
    private TaskStatus $status;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $assignedUserId;

    private array $domainEvents = [];

    public function __construct(Uuid $id, string $name, ?string $description, ?int $assignedUserId)
    {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->status = TaskStatus::TODO; // Todo- Default status
        $this->assignedUserId = $assignedUserId;

        $this->recordThat(new TaskCreatedEvent(
            (string)$this->id, 
            $this->name, 
            $this->description,
            $this->assignedUserId
        ));
    }

    public function changeStatus(TaskStatus $newStatus): void
    {
        if ($this->status === $newStatus) {
            return;
        }

        $oldStatus = $this->status;
        $this->status = $newStatus;

        $this->recordThat(new TaskStatusUpdatedEvent(
            (string)$this->id,
            $oldStatus->value,
            $newStatus->value
        ));
    }

    private function recordThat(object $event): void
    {
        $this->domainEvents[] = $event;
    }

    public function releaseEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];
        return $events;
    }

    public function getId(): Uuid { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getDescription(): ?string { return $this->description; }
    public function getStatus(): TaskStatus { return $this->status; }
    public function getAssignedUserId(): ?int { return $this->assignedUserId; }
}