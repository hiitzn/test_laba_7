<?php

declare(strict_types=1);

namespace App\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'users')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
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

    #[ORM\Column(type: 'string')]
    private string $password;

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    public function __construct(int $externalId, string $name, string $email, string $password, array $roles = ['ROLE_USER'])
    {
        $this->id = Uuid::v7();
        $this->externalId = $externalId;
        $this->name = $name;
        $this->email = $email;
        $this->password = $password;
        $this->roles = $roles;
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
    
    // Security
    public function getPassword(): string 
    { 
        return $this->password; 
    }
    public function getUserIdentifier(): string 
    { 
        return $this->email; 
    } 
    
    public function getRoles(): array 
    { 
        $roles = $this->roles;
        $roles[] = 'ROLE_USER'; 
        return array_unique($roles);
    }
    
    public function eraseCredentials(): void {}

}