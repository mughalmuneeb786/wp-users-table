<?php

declare(strict_types=1);

namespace WpUsersTable\Tests\Unit\Core;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use WpUsersTable\Core\Plugin;
use WpUsersTable\Api\ApiClient;
use WpUsersTable\Cache\CacheManager;

final class PluginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        // Stub WordPress functions so add_action calls won't fail
        Functions\when('register_activation_hook')->justReturn(true);
        Functions\when('register_deactivation_hook')->justReturn(true);
        Functions\when('add_action')->justReturn(null); // safely ignore callback
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function testSingletonInstance(): void
    {
        $instance1 = Plugin::instance();
        $instance2 = Plugin::instance();
        $this->assertSame($instance1, $instance2);
    }

    public function testDependenciesAreInitialized(): void
    {
        $plugin = Plugin::instance();
        $this->assertInstanceOf(CacheManager::class, $plugin->cacheManager());
        $this->assertInstanceOf(ApiClient::class, $plugin->apiClient());
    }

    public function testActivateCallsWordPressFunctions(): void
    {
        $called = [];
        Functions\expect('flush_rewrite_rules')
        ->once()
        ->andReturnUsing(static function () use (&$called) {
            $called[] = 'flush';
        });
        Functions\expect('add_option')
        ->twice()
        ->andReturnUsing(static function (string $name) use (&$called) {
            $called[] = $name;
        });

        Plugin::activate();

        $this->assertContains('flush', $called);
        $this->assertContains('wp_users_table_endpoint', $called);
        $this->assertContains('wp_users_table_cache_duration', $called);
    }

    public function testDeactivateCallsWordPressFunctions(): void
    {
        $called = [];

        Functions\expect('flush_rewrite_rules')->once()
        ->andReturnUsing(static function () use (&$called) {
            $called[] = 'flush';
        });
        Functions\expect('wp_cache_delete')->once()->with('wp_users_list', 'wp_users_table')
            ->andReturnUsing(static function () use (&$called) {
                $called[] = 'cache_delete';
            });

        Plugin::deactivate();

        $this->assertContains('flush', $called);
        $this->assertContains('cache_delete', $called);
    }
}
