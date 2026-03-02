<?php

declare(strict_types=1);

namespace App\Application\Sync;

interface UserSyncStrategyInterface
{
    /**
     * Returns an array of user data.
     * Example: 
     * 'externalId' => 1, 'name' => 'Jan', 'email' => 'jan@example.com'
     */
    public function fetchUsers(): array;
}