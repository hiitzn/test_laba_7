<?php

declare(strict_types=1);

namespace App\Application\Command;

use App\Application\Sync\UserSyncStrategyInterface;
use App\Domain\Model\User;
use App\Domain\Repository\UserRepositoryInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
readonly class SyncUsersCommandHandler
{
    public function __construct(
        private UserSyncStrategyInterface $syncStrategy,
        private UserRepositoryInterface $userRepository
    ) {}

    public function __invoke(SyncUsersCommand $command): void
    {
        $usersData = $this->syncStrategy->fetchUsers();

        foreach ($usersData as $userData) {
            $existingUser = $this->userRepository->findByExternalId($userData['externalId']);
            
            if ($existingUser === null) {
                $user = new User(
                    $userData['externalId'],
                    $userData['name'],
                    $userData['email']
                );
                
                $this->userRepository->save($user);
            }
        }
    }
}