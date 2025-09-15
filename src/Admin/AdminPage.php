<?php

declare(strict_types=1);

namespace WpUsersTable\Admin;

use WpUsersTable\Core\Plugin;

/**
 * Class AdminPage
 *
 * Manages the admin settings page for the WP Users Table plugin.
 */
final class AdminPage
{
    /**
     * Adds the admin page for the WP Users Table plugin.
     */
    public function addAdminPage(): void
    {
        add_options_page(
            __('Wp Users Table Settings', 'wp-users-table'),
            __('Users Table', 'wp-users-table'),
            'manage_options',
            'wp-users-table',
            [$this, 'renderAdminPage']
        );

        add_action('admin_init', [$this, 'registerSettings']);
    }

    /**
     * Registers the settings for the WP Users Table plugin.
     */
    public function registerSettings(): void
    {

    // Register settings

        register_setting(
            'wp_users_table_group',
            'wp_users_table_endpoint',
            [
                'type' => 'string',
                'sanitize_callback' => 'sanitize_title',
                'default' => 'my-lovely-users-table',
            ]
        );

        register_setting(
            'wp_users_table_group',
            'wp_users_table_cache_duration',
            [
                'type' => 'integer',
                'sanitize_callback' => 'absint',
                'default' => 3600,
            ]
        );

        add_settings_section(
            'wp_users_table_main',
            __('General Settings', 'wp-users-table'),
            [$this, 'settingsSectionCallback'],
            'wp-users-table'
        );

        add_settings_field(
            'wp_users_table_endpoint',
            __('Custom Endpoint', 'wp-users-table'),
            [$this, 'endpointFieldCallback'],
            'wp-users-table',
            'wp_users_table_main'
        );

        add_settings_field(
            'wp_users_table_cache_duration',
            __('Cache Duration (seconds)', 'wp-users-table'),
            [$this, 'cacheDurationFieldCallback'],
            'wp-users-table',
            'wp_users_table_main'
        );
    }

    /**
     * Renders the admin page content.
     */
    public function renderAdminPage(): void
    {
        $this->handleCacheClear();
        $this->renderOptionsForm();
        $this->renderCacheForm();
    }

    /**
     * Handle cache clearing if the form is submitted
     */
    private function handleCacheClear(): void
    {
        if (
            isset($_POST['clear_cache']) &&
            isset($_POST['_wpnonce']) &&
            wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'clear_cache')
        ) {
            $plugin = Plugin::instance();
            $plugin->cacheManager()->flush();

            echo '<div class="notice notice-success"><p>' .
                esc_html__('Cache cleared successfully!', 'wp-users-table') .
                '</p></div>';
        }
    }

    /**
     * Renders the options form
     */
    private function renderOptionsForm(): void
    {
        $endpoint = get_option('wp_users_table_endpoint', 'my-lovely-users-table');
        $tableUrl = home_url('/' . $endpoint . '/');
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('WP Users Table Settings', 'wp-users-table'); ?></h1>
            
            <div class="notice notice-info">
                <p>
                    <?php esc_html_e('Your users table is available at:', 'wp-users-table'); ?>
                    <a href="<?php echo esc_url($tableUrl); ?>" target="_blank">
                        <?php echo esc_html($tableUrl); ?>
                    </a>
                </p>
            </div>

            <form method="post" action="options.php">
                <?php
                settings_fields('wp_users_table_group');
                do_settings_sections('wp-users-table');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    /**
     * Renders the cache management form
     */
    private function renderCacheForm(): void
    {
        ?>
        <form method="post" action="">
            <?php wp_nonce_field('clear_cache'); ?>
            <h2><?php esc_html_e('Cache Management', 'wp-users-table'); ?></h2>
            <p>
                <?php esc_html_e(
                    'Clear the plugin cache to force fresh data from the API.',
                    'wp-users-table'
                ); ?>
            </p>
            <?php submit_button(
                __('Clear Cache', 'wp-users-table'),
                'secondary',
                'clear_cache'
            ); ?>
        </form>
        <?php
    }

    /**
     * Callback for the settings section description
     */
    public function settingsSectionCallback(): void
    {
        echo '<p>' .
            esc_html__('Configure the plugin settings below.', 'wp-users-table') .
            '</p>';
    }

    /**
     * Callback for the endpoint field
     */
    public function endpointFieldCallback(): void
    {
        $value = get_option('wp_users_table_endpoint', 'my-lovely-users-table');
        ?>
        <input type="text" 
                id="wp_users_table_endpoint" 
                name="wp_users_table_endpoint" 
                value="<?php echo esc_attr($value); ?>" 
                class="regular-text" />
        <p class="description">
            <?php esc_html_e(
                'The URL endpoint where the users table will be displayed (without slashes).',
                'wp-users-table'
            ); ?>
        </p>
        <?php
    }

    /**
     * Callback for the cache duration field
     */
    public function cacheDurationFieldCallback(): void
    {
        $value = get_option('wp_users_table_cache_duration', 3600);
        ?>
        <input type="number" 
                id="wp_users_table_cache_duration" 
                name="wp_users_table_cache_duration" 
                value="<?php echo esc_attr((string) $value); ?>" 
                min="0" 
                step="1" 
                class="small-text" />
        <p class="description">
            <?php esc_html_e(
                'How long to cache API responses in seconds. Set to 0 to disable caching.',
                'wp-users-table'
            ); ?>
        </p>
        <?php
    }
}
