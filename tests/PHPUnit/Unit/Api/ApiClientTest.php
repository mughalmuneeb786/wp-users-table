<?php

declare(strict_types=1);

namespace WpUsersTable\Tests\Api;

use PHPUnit\Framework\TestCase;
use Brain\Monkey;
use Brain\Monkey\Functions;
use WpUsersTable\Api\ApiClient;
use WpUsersTable\Cache\CacheManager;
use WpUsersTable\Exception\ApiException;

class ApiClientTest extends TestCase
{
    private $cacheManagerMock;
    private ApiClient $apiClient;

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        $this->cacheManagerMock = $this->createMock(CacheManager::class);
        $this->apiClient = new ApiClient($this->cacheManagerMock);
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testGetUsersReturnsCachedData(): void
    {
        $cachedUsers = [['id' => 1, 'name' => 'Cached User']];
        $this->cacheManagerMock->method('get')->with('users_list')->willReturn($cachedUsers);

        $result = $this->apiClient->users();
        $this->assertSame($cachedUsers, $result);
    }

    public function testGetUsersFetchesFromApiAndCaches(): void
    {
        $this->cacheManagerMock->method('get')->willReturn(null);
        $this->cacheManagerMock->expects($this->once())->method('set');

        $responseData = [['id' => 1, 'name' => 'API User']];
        $response = ['response' => ['code' => 200], 'body' => json_encode($responseData)];
        Functions\expect('wp_remote_get')
            ->once()
            ->andReturn($response);

        Functions\expect('is_wp_error')
            ->with($response)
            ->andReturn(false);

        Functions\expect('wp_remote_retrieve_response_code')
            ->with($response)
            ->andReturn(200);

        Functions\expect('wp_remote_retrieve_body')
            ->with($response)
            ->andReturn($response['body']);

        $result = $this->apiClient->users();
        $this->assertEquals([['id' => 1, 'name' => 'API User']], $result);
    }

    public function testGetUsersThrowsOnBadStatus(): void
    {
        $this->cacheManagerMock->method('get')->willReturn(null);

        $response = ['response' => ['code' => 500], 'body' => 'Error'];

        Functions\expect('wp_remote_get')->andReturn($response);
        Functions\expect('is_wp_error')->andReturn(false);
        Functions\expect('wp_remote_retrieve_response_code')->andReturn(500);
        Functions\expect('wp_remote_retrieve_body')->andReturn('Error');

        $this->expectException(ApiException::class);
        $this->apiClient->users();
    }

    public function testGetUsersThrowsOnInvalidJson(): void
    {
        $this->cacheManagerMock->method('get')->willReturn(null);

        $response = ['response' => ['code' => 200], 'body' => '{invalid json'];

        Functions\expect('wp_remote_get')->andReturn($response);
        Functions\expect('is_wp_error')->andReturn(false);
        Functions\expect('wp_remote_retrieve_response_code')->andReturn(200);
        Functions\expect('wp_remote_retrieve_body')->andReturn('{invalid json');

        $this->expectException(ApiException::class);
        $this->apiClient->users();
    }

    public function testGetUserByIdReturnsCachedData(): void
    {
        $cachedUser = ['id' => 1, 'name' => 'Cached User'];
        $this->cacheManagerMock->method('get')->with('user_1')->willReturn($cachedUser);

        $result = $this->apiClient->userById(1);
        $this->assertSame($cachedUser, $result);
    }

    public function testGetUserByIdFetchesFromApiAndCaches(): void
    {
        $this->cacheManagerMock->method('get')->willReturn(null);
        $this->cacheManagerMock->expects($this->once())->method('set');

        $responseData = ['id' => 1, 'name' => 'API User'];
        $response = ['response' => ['code' => 200], 'body' => json_encode($responseData)];

        Functions\expect('wp_remote_get')->andReturn($response);
        Functions\expect('is_wp_error')->andReturn(false);
        Functions\expect('wp_remote_retrieve_response_code')->andReturn(200);
        Functions\expect('wp_remote_retrieve_body')->andReturn($response['body']);

        $result = $this->apiClient->userById(1);
        $this->assertEquals($responseData, $result);
    }

    public function testGetUserByIdThrowsOn404(): void
    {
        $this->cacheManagerMock->method('get')->willReturn(null);

        $response = ['response' => ['code' => 404], 'body' => 'Not Found'];

        Functions\expect('wp_remote_get')->andReturn($response);
        Functions\expect('is_wp_error')->andReturn(false);
        Functions\expect('wp_remote_retrieve_response_code')->andReturn(404);
        Functions\expect('wp_remote_retrieve_body')->andReturn('Not Found');

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('User not found');

        $this->apiClient->userById(123);
    }

    public function testGetUserByIdThrowsOnInvalidJson(): void
    {
        $this->cacheManagerMock->method('get')->willReturn(null);

        $response = ['response' => ['code' => 200], 'body' => '{invalid'];

        Functions\expect('wp_remote_get')->andReturn($response);
        Functions\expect('is_wp_error')->andReturn(false);
        Functions\expect('wp_remote_retrieve_response_code')->andReturn(200);
        Functions\expect('wp_remote_retrieve_body')->andReturn('{invalid');

        $this->expectException(ApiException::class);
        $this->apiClient->userById(1);
    }
}
