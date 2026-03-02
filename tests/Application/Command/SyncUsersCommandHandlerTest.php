<?php

declare(strict_types=1);

namespace App\Tests\Application\Command;

use App\Application\Command\SyncUsersCommand;
use App\Application\Command\SyncUsersCommandHandler;
use App\Application\Sync\UserSyncStrategyInterface;
use App\Domain\Model\User;
use App\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SyncUsersCommandHandlerTest extends TestCase
{
    public function testItSavesOnlyNewUsers(): void
    {
        $strategy = $this->createStub(UserSyncStrategyInterface::class);
        $repository = $this->createMock(UserRepositoryInterface::class);
        
        $strategy->method('fetchUsers')->willReturn([
            ['externalId' => 1, 'name' => 'Jan', 'email' => 'jan@example.com'],
        ]);
        
        $repository
            ->method('findByExternalId')
            ->willReturn(null); 
        
        $repository
            ->expects($this->once())
            ->method('save');
        
        $hasher = $this->createStub(UserPasswordHasherInterface::class);
        $entityManager = $this->createMock(EntityManagerInterface::class);

        $entityManager->expects($this->once())
            ->method('flush');

        $handler = new SyncUsersCommandHandler($strategy, $repository, $hasher, $entityManager);
        $command = new SyncUsersCommand();
        
        $handler($command);
    }
}