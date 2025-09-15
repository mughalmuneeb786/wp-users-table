<?php

declare(strict_types=1);

namespace WpUsersTable\Core;

use WpUsersTable\Admin\AdminPage;
use WpUsersTable\Api\ApiClient;
use WpUsersTable\Cache\CacheManager;
use WpUsersTable\Frontend\AjaxHandler;
use WpUsersTable\Frontend\AssetLoader;
use WpUsersTable\Frontend\RouteHandler;
use WpUsersTable\Frontend\TableRenderer;

/**
 *  class that orchestrates all components
 */
final class Plugin
{
    private static ?self $instance = null;

    private ApiClient $apiClient;
    private CacheManager $cacheManager;
    private RouteHandler $routeHandler;
    private TableRenderer $tableRenderer;
    private AjaxHandler $ajaxHandler;
    private AssetLoader $assetLoader;
    private AdminPage $adminPage;

    /**
     * Get singleton instance
     */
    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor to enforce singleton pattern
     */
    private function __construct()
    {
        $this->initializeDependencies();
        $this->hookIntoWordPress();
    }

    /**
     * Initialize
     */
    private function initializeDependencies(): void
    {
        $this->cacheManager = new CacheManager();
        $this->apiClient = new ApiClient($this->cacheManager);
        $this->tableRenderer = new TableRenderer();
        $this->ajaxHandler = new AjaxHandler($this->apiClient);
        $this->assetLoader = new AssetLoader();
        $this->adminPage = new AdminPage();
        $this->routeHandler = new RouteHandler($this->tableRenderer, $this->assetLoader);
    }

    /**
     *  actions and filters
     */
    private function hookIntoWordPress(): void
    {
        add_action('init', [$this->routeHandler, 'handleCustomRoute']);
        add_action('wp_ajax_get_user_details', [$this->ajaxHandler, 'userDetails']);
        add_action('wp_ajax_nopriv_get_user_details', [$this->ajaxHandler, 'userDetails']);
        add_action('admin_menu', [$this->adminPage, 'addAdminPage']);
        // Activation hook
        register_activation_hook(__FILE__, [$this, 'activate']);
        // Deactivation hook
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);
    }

    /**
     *  activation hook
     */
    public static function activate(): void
    {
        // Flush rewrite rules to ensure custom routes work
        flush_rewrite_rules();
        // Set default options
        add_option('wp_users_table_endpoint', 'my-lovely-users-table');
        add_option('wp_users_table_cache_duration', 3600); // 1 hour
    }

    /**
     *  deactivation hook
     */
    public static function deactivate(): void
    {
        // Clean up rewrite rules
        flush_rewrite_rules();
        // Clear cache
        wp_cache_delete('wp_users_list', 'wp_users_table');
    }

    /**
     * Get API client instance
     */
    public function apiClient(): ApiClient
    {
        return $this->apiClient;
    }

    /**
     * Get cache manager instance
     */
    public function cacheManager(): CacheManager
    {
        return $this->cacheManager;
    }
}
