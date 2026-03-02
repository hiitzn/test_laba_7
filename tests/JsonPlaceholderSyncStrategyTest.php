<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Api;

use App\Infrastructure\Api\JsonPlaceholderSyncStrategy;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class JsonPlaceholderSyncStrategyTest extends TestCase
{
    public function testItFetchesAndMapsUsersCorrectly(): void
    {
        $httpClient = $this->createMock(HttpClientInterface::class);
        $response = $this->createStub(ResponseInterface::class);
        
        $response->method('toArray')->willReturn([
            ['id' => 1, 'name' => 'Jan', 'email' => 'jan@example.com'],
        ]);
        
        $httpClient
            ->expects($this->once())
            ->method('request')
            ->willReturn($response);
        
        $strategy = new JsonPlaceholderSyncStrategy($httpClient);
        
        $users = $strategy->fetchUsers();
        
        $this->assertCount(1, $users);
        $this->assertEquals(1, $users[0]['externalId']);
    }
}