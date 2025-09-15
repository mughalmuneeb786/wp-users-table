<?php

declare(strict_types=1);

// Define plugin constants for testing
if (!defined('WP_USERS_TABLE_PATH')) {
    define('WP_USERS_TABLE_PATH', __DIR__ . '/../');
}

if (!defined('WP_USERS_TABLE_URL')) {
    define('WP_USERS_TABLE_URL', 'http://example.com/wp-content/plugins/wp-users-table/');
}

if (!defined('WP_USERS_TABLE_VERSION')) {
    define('WP_USERS_TABLE_VERSION', '1.0.0');
}
