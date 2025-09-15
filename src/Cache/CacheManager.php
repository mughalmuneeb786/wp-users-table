<?php

declare(strict_types=1);

namespace WpUsersTable\Cache;

/**
 * Manages caching operations using WordPress transients
 */
class CacheManager
{
    private const CACHE_GROUP = 'wp_users_table';
    private const DEFAULT_EXPIRATION = 3600; // 1 hour

    /**
     * Get data from cache
     *
     * @param string $key
     * @return mixed|null
     */
    public function get(string $key)
    {
        $cacheKey = $this->buildCacheKey($key);
        $data = get_transient($cacheKey);
        return $data === false ? null : $data;
    }

    /**
     * Store data in cache
     *
     * @param string $key
     * @param mixed $data
     * @param int|null $expiration
     * @return bool
     */
    public function set(string $key, $data, ?int $expiration = null): bool
    {
        $cacheKey = $this->buildCacheKey($key);
        $expiration = $expiration ?? $this->getDefaultExpiration();
        return set_transient($cacheKey, $data, $expiration);
    }

    /**
     * Delete data from cache
     *
     * @param string $key
     * @return bool
     */
    public function delete(string $key): bool
    {
        $cacheKey = $this->buildCacheKey($key);
        return delete_transient($cacheKey);
    }

    /**
     * Clear all plugin cache
     *
     * @return void
     */
    public function flush(): void
    {
        global $wpdb;
        $pattern = $this->buildCacheKey('');
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_' . $pattern . '%'
            )
        );
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_timeout_' . $pattern . '%'
            )
        );
    }

    /**
     * Build cache key with group prefix
     *
     * @param string $key
     * @return string
     */
    private function buildCacheKey(string $key): string
    {
        return self::CACHE_GROUP . '_' . $key;
    }

    /**
     * Get default cache expiration time
     *
     * @return int
     */
    private function getDefaultExpiration(): int
    {
        $option = get_option('wp_users_table_cache_duration', self::DEFAULT_EXPIRATION);
        return is_numeric($option) ? (int) $option : self::DEFAULT_EXPIRATION;
    }
}
