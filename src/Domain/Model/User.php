<?php

declare(strict_types=1);

namespace App\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'users')]
class User
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\Column(type: 'integer', unique: true)]
    private int $externalId; // ID with JSONPlaceholder

    #[ORM\Column(type: 'string', length: 255)]
    private string $name;

    #[ORM\Column(type: 'string', length: 255, unique: true)]
    private string $email;

    public function __construct(int $externalId, string $name, string $email)
    {
        $this->id = Uuid::v7();
        $this->externalId = $externalId;
        $this->name = $name;
        $this->email = $email;
    }

    public function getId(): Uuid 
    { 
        return $this->id; 
    }
    public function getExternalId(): int 
    { 
        return $this->externalId; 
    }
    public function getName(): string 
    { 
        return $this->name; 
    }
    public function getEmail(): string 
    { 
        return $this->email; 
    }
}