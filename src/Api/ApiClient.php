<?php

declare(strict_types=1);

namespace WpUsersTable\Api;

use WpUsersTable\Cache\CacheManager;
use WpUsersTable\Exception\ApiException;

/**
 * Handles API communication with JSONPlaceholder using WP HTTP API
 */
class ApiClient
{
    private const BASE_URL = 'https://jsonplaceholder.typicode.com';
    private const USERS_ENDPOINT = '/users';
    private const TIMEOUT = 30;

    private CacheManager $cacheManager;

    public function __construct(CacheManager $cacheManager)
    {
        $this->cacheManager = $cacheManager;
    }

    /**
     * Fetch all users from the API
     *
     * @return array<int, array<string, mixed>>
     * @throws ApiException
     */
    public function users(): array
    {
        $cacheKey = 'users_list';
        $cachedData = $this->cacheManager->get($cacheKey);

        if ($cachedData !== null) {
            return $cachedData;
        }

        $response = wp_remote_get(
            self::BASE_URL . self::USERS_ENDPOINT,
            [
                'timeout' => self::TIMEOUT,
                'headers' => [
                    'Accept' => 'application/json',
                    'User-Agent' => 'Wp-Users-Table-Plugin/' . WP_USERS_TABLE_VERSION,
                ],
            ]
        );

        if (is_wp_error($response)) {
            throw new ApiException(
                sprintf('HTTP request failed: %s', $response->get_error_message())
            );
        }

        $statusCode = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($statusCode !== 200) {
            throw new ApiException("API returned status code {$statusCode}", $statusCode);
        }

        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new ApiException("JSON decode failed: {$exception->getMessage()}", 0, $exception);
        }

        if (!is_array($data)) {
            throw new ApiException('Invalid response format from API');
        }

        $this->cacheManager->set($cacheKey, $data);
        return $data;
    }

    /**
     * Fetch a specific user by ID
     *
     * @param int $userId
     * @return array<string, mixed>
     * @throws ApiException
     */
    public function userById(int $userId): array
    {
        $cacheKey = "user_{$userId}";
        $cachedData = $this->cacheManager->get($cacheKey);

        if ($cachedData !== null) {
            return $cachedData;
        }

        $response = wp_remote_get(
            self::BASE_URL . self::USERS_ENDPOINT . '/' . $userId,
            [
                'timeout' => self::TIMEOUT,
                'headers' => [
                    'Accept' => 'application/json',
                    'User-Agent' => 'Wp-Users-Table-Plugin/' . WP_USERS_TABLE_VERSION,
                ],
            ]
        );

        if (is_wp_error($response)) {
            throw new ApiException(
                sprintf('HTTP request failed: %s', $response->get_error_message())
            );
        }

        $statusCode = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($statusCode === 404) {
            throw new ApiException('User not found', 404);
        }

        if ($statusCode !== 200) {
            throw new ApiException("API returned status code {$statusCode}", $statusCode);
        }

        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new ApiException("JSON decode failed: {$exception->getMessage()}", 0, $exception);
        }

        if (!is_array($data)) {
            throw new ApiException('Invalid response format from API');
        }

        $this->cacheManager->set($cacheKey, $data);
        return $data;
    }
}
