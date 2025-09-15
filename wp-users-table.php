<?php

declare(strict_types=1);

/**
 * Plugin Name: WP Users Table
 * Plugin URI: https://github.com/mughamuneeb786/wp-users-table
 * Description: A WordPress plugin to display users from a
 *      API in a frontend table with AJAX details view.
 * Version: 1.0.0
 * Author: Muneeb
 * License: MIT
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Text Domain: wp-users-table
 */

namespace WpUsersTable;

use WpUsersTable\Core\Plugin;

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define  constants
if (!defined('WP_USERS_TABLE_FILE')) {
    define('WP_USERS_TABLE_FILE', __FILE__);
}
if (!defined('WP_USERS_TABLE_PATH')) {
    define('WP_USERS_TABLE_PATH', plugin_dir_path(__FILE__));
}
if (!defined('WP_USERS_TABLE_URL')) {
    define('WP_USERS_TABLE_URL', plugin_dir_url(__FILE__));
}
if (!defined('WP_USERS_TABLE_VERSION')) {
    define('WP_USERS_TABLE_VERSION', '1.0.0');
}

// Load Composer autoloader
if (
    ! class_exists(Plugin::class)
    && is_readable(__DIR__ . '/vendor/autoload.php')
) {
    require_once __DIR__ . '/vendor/autoload.php';
}
// Initialize plugin
add_action('plugins_loaded', static function (): void {
    if (class_exists(Plugin::class)) {
        Plugin::instance();
    }
});
