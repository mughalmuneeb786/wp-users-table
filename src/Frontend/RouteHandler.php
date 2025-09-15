<?php

declare(strict_types=1);

namespace WpUsersTable\Frontend;

/**
 * Handles custom route registration and processing
 */
final class RouteHandler
{
    private TableRenderer $tableRenderer;
    private AssetLoader $assetLoader;

    public function __construct(TableRenderer $tableRenderer, AssetLoader $assetLoader)
    {
        $this->tableRenderer = $tableRenderer;
        $this->assetLoader = $assetLoader;
    }
    /**
     * route for users table
     */
    public function handleCustomRoute(): void
    {
        $endpoint = get_option('wp_users_table_endpoint', 'my-lovely-users-table');
        $rawUri = isset($_SERVER['REQUEST_URI']) ?
        sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
        $requestUri = parse_url($rawUri, PHP_URL_PATH) ?: '';
            $requestUri = trim($requestUri, '/');
        if ($requestUri === $endpoint) {
            $this->renderUsersTablePage();
            exit;
        }
    }
    /**
     *  the users table page
     */
    private function renderUsersTablePage(): void
    {
        // Prevent caching
        nocache_headers();
        // Load assets
        $this->assetLoader->loadAssets();
        // Get current theme's header
        get_header();
        echo '<div class="wp-users-table-container">';
        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('Users Directory', 'wp-users-table') . '</h1>';
        // Render the table
        $this->tableRenderer->render();
        echo '</div>';
        echo '</div>';
        // Get current theme's footer
        get_footer();
    }
}
