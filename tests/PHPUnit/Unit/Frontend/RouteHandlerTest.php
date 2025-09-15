<?php

declare(strict_types=1);

namespace WpUsersTable\Tests\Unit\Frontend;

use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use WpUsersTable\Frontend\AssetLoader;
use WpUsersTable\Frontend\RouteHandler;
use WpUsersTable\Frontend\TableRenderer;

final class RouteHandlerTest extends TestCase
{
    private RouteHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();
        \Brain\Monkey\setUp();

        // Define plugin constants the AssetLoader expects
        if (!defined('WP_USERS_TABLE_URL')) {
            define('WP_USERS_TABLE_URL', 'http://example.com/plugin/');
        }
        if (!defined('WP_USERS_TABLE_VERSION')) {
            define('WP_USERS_TABLE_VERSION', '1.0.0');
        }

        // Common WP stubs used by RouteHandler and AssetLoader/TableRenderer
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('wp_unslash')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('nocache_headers')->justReturn(true);
        Functions\when('get_header')->justReturn(null);
        Functions\when('get_footer')->justReturn(null);

        // If TableRenderer uses these, keep them harmless
        Functions\when('esc_html')->returnArg();
        Functions\when('esc_attr')->returnArg();
        Functions\when('esc_url')->returnArg();

        // Asset enqueue helpers
        Functions\when('admin_url')->justReturn('http://example.com/wp-admin/admin-ajax.php');
        Functions\when('wp_create_nonce')->justReturn('nonce-value');
        Functions\when('__')->returnArg(); // translations return original
    }

    protected function tearDown(): void
    {
        // Clean superglobal
        unset($_SERVER['REQUEST_URI']);
        \Brain\Monkey\tearDown();
        parent::tearDown();
    }

    public function testHandleCustomRouteRendersPageWhenEndpointMatches(): void
    {
        // Arrange: endpoint matches the request
        Functions\when('get_option')
        ->alias(static function (string $name, string $default = null): string {
            if ($name === 'WP_USERS_table_endpoint') {
                return 'my-lovely-users-table';
            }
            return $default;
        });
        $_SERVER['REQUEST_URI'] = '/my-lovely-users-table';

        // Expect assets to be enqueued (verifies AssetLoader->loadAssets was reached)
        Functions\expect('wp_enqueue_style')->once()->andReturnNull();
        // Two enqueues: 'jquery' and 'wp-users-table-script'
        Functions\expect('wp_enqueue_script')->twice()->andReturnNull();
        Functions\expect('wp_localize_script')->once()->andReturnNull();

        // Build handler with real (final) classes
        $handler = new RouteHandler(new TableRenderer(), new AssetLoader());

        // Capture output; RouteHandler prints a heading
        ob_start();
        // Note: Code calls `exit;` after rendering. In practice this still allows buffered output to be asserted.
        // If your environment actually stops, consider replacing `exit;` with `return;` behind a test flag.
        try {
            $handler->handleCustomRoute();
        } catch (\Throwable $exception) {
            // In case something throws (shouldn't), continue to assertions with whatever output we got.
        }
        $output = ob_get_clean();

        $this->assertIsString($output);
        $this->assertStringContainsString('Users Directory', $output);
    }

    public function testHandleCustomRouteDoesNothingWhenEndpointDoesNotMatch(): void
    {
        // Arrange: endpoint does not match
        Functions\when('get_option')
        ->alias(static function (string $name, string $default = null): string {
            if ($name === 'WP_USERS_table_endpoint') {
                return 'users-table';
            }
            return $default;
        });
        $_SERVER['REQUEST_URI'] = '/some-other-page';

        // Ensure no assets are enqueued if route doesn't match
        Functions\expect('wp_enqueue_style')->never();
        Functions\expect('wp_enqueue_script')->never();
        Functions\expect('wp_localize_script')->never();

        $handler = new RouteHandler(new TableRenderer(), new AssetLoader());

        ob_start();
        $handler->handleCustomRoute();
        $output = ob_get_clean();

        $this->assertSame('', $output);
    }
}
