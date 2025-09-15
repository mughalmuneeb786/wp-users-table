<?php

declare(strict_types=1);

namespace WpUsersTable\Frontend;

/**
 * Handles loading of CSS and JavaScript assets
 */
final class AssetLoader
{
    /**
     * Load all required assets for the users table
     */
    public function loadAssets(): void
    {
        $this->enqueueStyles();
        $this->enqueueScripts();
    }

    /**
     * Enqueue CSS styles
     */
    private function enqueueStyles(): void
    {
        wp_enqueue_style(
            'wp-users-table-style',
            WP_USERS_TABLE_URL . 'assets/css/style.css',
            [],
            WP_USERS_TABLE_VERSION
        );
    }

    /**
     * Enqueue JavaScript files
     */
    private function enqueueScripts(): void
    {
        wp_enqueue_script('jquery');
        wp_enqueue_script(
            'wp-users-table-script',
            WP_USERS_TABLE_URL . 'assets/js/script.js',
            ['jquery'],
            WP_USERS_TABLE_VERSION,
            true
        );

        // Localize script with AJAX URL and nonce
        wp_localize_script(
            'wp-users-table-script',
            'WpUsersTable',
            [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wp_users_table_nonce'),
                'strings' => [
                    'loading' => __('Loading user details...', 'wp-users-table'),
                    'error' => __('Error loading user details.', 'wp-users-table'),
                    'close' => __('Close', 'wp-users-table'),
                ],
            ]
        );
    }
}
