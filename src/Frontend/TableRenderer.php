<?php

declare(strict_types=1);

namespace WpUsersTable\Frontend;

use WpUsersTable\Api\ApiException;
use WpUsersTable\Core\Plugin;

final class TableRenderer
{
    public function render(): void
    {
        try {
            $plugin = Plugin::instance();
            $users = $plugin->apiClient()->users();

            $this->renderTable($users);
            $this->renderUserDetailsContainer();
        } catch (ApiException $apiException) {
            $this->renderError($apiException->getMessage());
        }
    }

    /**
     * Render the full users table including <thead> and <tbody>.
     *
     * @param array $users
     */
    private function renderTable(array $users): void
    {
        ?>
        <div class="wp-users-table-wrapper">
            <table class="wp-users-table wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th scope="col"><?php esc_html_e('ID', 'wp-users-table'); ?></th>
                        <th scope="col"><?php esc_html_e('Name', 'wp-users-table'); ?></th>
                        <th scope="col"><?php esc_html_e('Username', 'wp-users-table'); ?></th>
                        <th scope="col"><?php esc_html_e('Email', 'wp-users-table'); ?></th>
                        <th scope="col"><?php esc_html_e('Phone', 'wp-users-table'); ?></th>
                        <th scope="col"><?php esc_html_e('Website', 'wp-users-table'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $this->renderTableBody($users); ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * Render the <tbody> rows of the users table.
     *
     * @param array $users
     */
    private function renderTableBody(array $users): void
    {
        foreach ($users as $user) {
            ?>
            <tr>
                <td><?php $this->renderUserLink($user, 'id'); ?></td>
                <td><?php $this->renderUserLink($user, 'name'); ?></td>
                <td><?php $this->renderUserLink($user, 'username'); ?></td>
                <td><?php echo esc_html($user['email'] ?? ''); ?></td>
                <td><?php echo esc_html($user['phone'] ?? ''); ?></td>
                <td><?php $this->renderUserWebsite($user); ?></td>
            </tr>
            <?php
        }
    }

    /**
     * Render clickable user link for ID, name, or username.
     *
     * @param array  $user
     * @param string $field
     */
    private function renderUserLink(array $user, string $field): void
    {
        ?>
        <a href="#"
        class="user-detail-link"
        data-user-id="<?php echo esc_attr((string) ($user['id'] ?? '')); ?>">
            <?php echo esc_html($user[$field] ?? ''); ?>
        </a>
        <?php
    }

    /**
     * Render user's website link if available.
     *
     * @param array $user
     */
    private function renderUserWebsite(array $user): void
    {
        if (empty($user['website'])) {
            return;
        }

        ?>
        <a href="<?php echo esc_url($user['website']); ?>"
            target="_blank"
            rel="noopener noreferrer">
            <?php echo esc_html($user['website']); ?>
        </a>
        <?php
    }

    /**
     * Render the user details container.
     */
    private function renderUserDetailsContainer(): void
    {
        ?>
        <div id="user-details-container" class="wp-user-details" style="display: none;">
            <div class="user-details-header">
                <h2><?php esc_html_e('User Details', 'wp-users-table'); ?></h2>
                <button type="button" id="close-user-details" class="button">
                    <?php esc_html_e('X', 'wp-users-table'); ?>
                </button>
            </div>
            <div id="user-details-content" class="user-details-content">
                <div class="loading">
                    <?php esc_html_e('Loading user details...', 'wp-users-table'); ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render error message.
     *
     * @param string $message
     */
    private function renderError(string $message): void
    {
        ?>
        <div class="notice notice-error">
            <p>
                <strong><?php esc_html_e('Error:', 'wp-users-table'); ?></strong>
                <?php echo esc_html($message); ?>
            </p>
        </div>
        <?php
    }
}
