<?php

declare(strict_types=1);

namespace App\Infrastructure\Api;

use App\Application\Sync\UserSyncStrategyInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class JsonPlaceholderSyncStrategy implements UserSyncStrategyInterface
{
    private const API_URL = 'https://jsonplaceholder.typicode.com/users';

    public function __construct(
        private readonly HttpClientInterface $httpClient
    ) {}

    public function fetchUsers(): array
    {
        $response = $this->httpClient->request('GET', self::API_URL);
        $data = $response->toArray();

        $users = [];
        foreach ($data as $userData) {
            $users[] = [
                'externalId' => $userData['id'],
                'name'       => $userData['name'],
                'email'      => $userData['email'],
            ];
        }

        return $users;
    }
}