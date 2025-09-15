<?php

declare(strict_types=1);

namespace WpUsersTable\Tests\Cache;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use WpUsersTable\Cache\CacheManager;

final class CacheManagerTest extends TestCase
{
    private CacheManager $cacheManager;

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp(); // Brain Monkey setup

        $this->cacheManager = new CacheManager();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown(); // Brain Monkey teardown
        parent::tearDown();
    }

    public function testGetReturnsNullWhenTransientIsFalse(): void
    {
        Functions\expect('get_transient')->once()
        ->with('wp_users_table_nonexistent')->andReturn(false);
        $this->assertNull($this->cacheManager->get('nonexistent'));
    }

    public function testGetReturnsDataWhenTransientExists(): void
    {
        Functions\expect('get_transient')->once()
        ->with('wp_users_table_test_key')->andReturn('cached_value');
        $this->assertSame('cached_value', $this->cacheManager->get('test_key'));
    }

    public function testSetStoresData(): void
    {
        Functions\expect('get_option')->once()
        ->with('wp_users_table_cache_duration', 3600)->andReturn(120);
        Functions\expect('set_transient')->once()
        ->with('wp_users_table_foo', 'bar', 120)->andReturn(true);
        $this->assertTrue($this->cacheManager->set('foo', 'bar'));
    }

    public function testDeleteRemovesData(): void
    {
        Functions\expect('delete_transient')->once()
        ->with('wp_users_table_todelete')->andReturn(true);
        $this->assertTrue($this->cacheManager->delete('todelete'));
    }

    public function testFlushDeletesAllPluginCache(): void
    {
        global $wpdb;
    // Mock $wpdb with 'options' property
        $wpdb = new class {
            public string $options = 'wp_options';
            public array $queries = [];

            public function prepare(string $query, string $param): string
            {
                // simple replacement to simulate prepare
                return str_replace('%s', "'$param'", $query);
            }

            public function query(string $sql): bool
            {
                $this->queries[] = $sql;
                return true;
            }
        };

        // No get_option() calls here
        $this->cacheManager->flush();

        // Assert that both queries were executed
        $this->assertCount(2, $wpdb->queries);
        $this->assertStringContainsString('_transient_wp_users_table_%', $wpdb
        ->queries[0]);
        $this->assertStringContainsString('_transient_timeout_wp_users_table_%', $wpdb
        ->queries[1]);
    }

    public function testSetUsesDefaultExpirationFromOption(): void
    {
        Functions\expect('get_option')->once()
        ->with('wp_users_table_cache_duration', 3600)->andReturn(150);
        Functions\expect('set_transient')
        ->once()->with('wp_users_table_exp_test', 'exp_val', 150)->andReturn(true);

        $this->assertTrue($this->cacheManager->set('exp_test', 'exp_val'));
    }

    public function testSetFallsBackToDefaultExpiration(): void
    {
        Functions\expect('get_option')->once()
        ->with('wp_users_table_cache_duration', 3600)->andReturn('invalid');
        Functions\expect('set_transient')->once()
        ->with('wp_users_table_exp_fallback', 'exp_val2', 3600)->andReturn(true);
        $this->assertTrue($this->cacheManager->set('exp_fallback', 'exp_val2'));
    }
}
