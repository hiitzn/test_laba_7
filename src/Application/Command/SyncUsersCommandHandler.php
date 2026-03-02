<?php

declare(strict_types=1);

namespace App\Application\Command;

use App\Application\Sync\UserSyncStrategyInterface;
use App\Domain\Model\User;
use App\Domain\Repository\UserRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsMessageHandler]
readonly class SyncUsersCommandHandler
{
    public function __construct(
        private UserSyncStrategyInterface $syncStrategy,
        private UserRepositoryInterface $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private EntityManagerInterface $em
    ) {}

    public function __invoke(SyncUsersCommand $command): void
    {
        $usersData = $this->syncStrategy->fetchUsers();

        foreach ($usersData as $userData) {
            $existingUser = $this->userRepository->findByExternalId($userData['externalId']);
            
            if ($existingUser === null) {
                $dummyUser = new User($userData['externalId'], $userData['name'], $userData['email'], '', []);
                $hashedPassword = $this->passwordHasher->hashPassword($dummyUser, 'password123'); // Domyślne hasło

                // Assign ROLE_ADMIN for externalId = 1, otherwise assign ROLE_USER
                $roles = ($userData['externalId'] === 1) ? ['ROLE_ADMIN'] : ['ROLE_USER'];

                $user = new User(
                    $userData['externalId'],
                    $userData['name'],
                    $userData['email'],
                    $hashedPassword,
                    $roles
                );
                
                $this->userRepository->save($user);
            }
        }

        $this->em->flush();
    }
}