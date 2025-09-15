<?php

declare(strict_types=1);

namespace WpUsersTable\Frontend;

use WpUsersTable\Api\ApiClient;
use WpUsersTable\Exception\ApiException;
use Brain\Monkey\Functions;

/**
 * Handles AJAX requests for user details
 */
final class AjaxHandler
{
    private ApiClient $apiClient;
    public function __construct(ApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }
    /**
     * Handle AJAX request for user details
     */
    public function userDetails(): void
    {
        $userId = $this->validateRequest();
        if ($userId === 0) {
            return;
        }
        try {
            $user = $this->apiClient->userById($userId);
            $html = $this->renderUserDetails($user);
            $this->sendSuccessResponse($html, $user);
            return;
        } catch (ApiException $apiException) {
            $this->sendErrorResponse(
                $apiException->getMessage(),
                $apiException->getCode() ?: 500
            );
        }
    }

    /**
     * Validate nonce and user ID, return sanitized user ID or 0 if invalid
     */
    private function validateRequest(): int
    {
        // Sanitize nonce explicitly
        $nonce = filter_input(INPUT_POST, 'nonce', FILTER_SANITIZE_STRING) ?? '';
        if (!wp_verify_nonce($nonce, 'wp_users_table_nonce')) {
            $this->sendErrorResponse(
                __('Security check failed', 'wp-users-table'),
                403
            );
            return 0;
        }
        // Sanitize user ID explicitly
        $userId = isset($_POST['user_id']) ? absint($_POST['user_id']) : 0;
        if ($userId <= 0) {
            $this->sendErrorResponse(
                __('Invalid user ID', 'wp-users-table'),
                400
            );
            return 0;
        }

        return $userId;
    }

    private function sendErrorResponse(string $message, int $code = 500): void
    {
        wp_send_json_error(['message' => $message], $code);
    }

    private function sendSuccessResponse(string $html, array $user): void
    {
        wp_send_json_success([
            'html' => $html,
            'user' => $user,
        ]);
    }

    private function renderUserDetails(array $user): string
    {
        ob_start();
        ?>
        <div class="user-details-card">
            <?php $this->renderBasicInfo($user); ?>
            <?php $this->renderContactInfo($user); ?>
            <?php $this->renderAddressInfo($user); ?>
            <?php $this->renderCompanyInfo($user); ?>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    private function renderBasicInfo(array $user): void
    {
        ?>
        <div class="user-basic-info">
            <h3><?php echo esc_html($user['name'] ?? ''); ?></h3>
            <p class="username">@<?php echo esc_html($user['username'] ?? ''); ?></p>
        </div>
        <?php
    }

    private function renderContactInfo(array $user): void
    {
        $email = $user['email'] ?? '';
        $phone = $user['phone'] ?? '';
        $website = $user['website'] ?? '';
        ?>
        <div class="user-contact-info">
            <h4><?php esc_html_e('Contact Information', 'wp-users-table'); ?></h4>
            <div class="contact-grid">
                <div class="contact-item">
                    <strong><?php esc_html_e('Email:', 'wp-users-table'); ?></strong>
                    <a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a>
                </div>
                <div class="contact-item">
                    <strong><?php esc_html_e('Phone:', 'wp-users-table'); ?></strong>
                    <a href="tel:<?php echo esc_attr($phone); ?>"><?php echo esc_html($phone); ?></a>
                </div>
                <div class="contact-item">
                    <strong><?php esc_html_e('Website:', 'wp-users-table'); ?></strong>
                    <?php
                    if (!$website) {
                        esc_html_e('Not provided', 'wp-users-table');
                        return;
                    } ?>
                    <a href="<?php echo esc_url($website); ?>" target="_blank" 
                    rel="noopener noreferrer">
                    <?php echo esc_html($website); ?>
</a>
                </div>
            </div>
        </div>
        <?php
    }

    private function renderAddressInfo(array $user): void
    {
        if (empty($user['address'])) {
            return;
        }

        $address = $user['address'];
        $addressParts = [
            $address['street'] ?? '',
            $address['suite'] ?? '',
            $address['city'] ?? '',
            $address['zipcode'] ?? '',
        ];
        $fullAddress = implode(', ', array_filter($addressParts));
        ?>
        <div class="user-address-info">
            <h4><?php esc_html_e('Address', 'wp-users-table'); ?></h4>
            <p><?php echo esc_html($fullAddress); ?></p>
            <?php if (!empty($address['geo']['lat']) && !empty($address['geo']['lng'])) : ?>
                <p class="geo-coordinates">
                    <strong><?php esc_html_e('Coordinates:', 'wp-users-table'); ?></strong>
                    <?php echo esc_html(
                        $address['geo']['lat'] . ', ' . $address['geo']['lng']
                    ); ?>
                </p>
            <?php endif; ?>
        </div>
        <?php
    }

    private function renderCompanyInfo(array $user): void
    {
        if (empty($user['company'])) {
            return;
        }

        $company = $user['company'];
        ?>
        <div class="user-company-info">
            <h4><?php esc_html_e('Company', 'wp-users-table'); ?></h4>
            <p><strong><?php echo esc_html($company['name'] ?? ''); ?></strong></p>
            <?php if (!empty($company['catchPhrase'])) : ?>
                <p class="catchphrase"><?php echo esc_html($company['catchPhrase']); ?></p>
            <?php endif; ?>
            <?php if (!empty($company['bs'])) : ?>
                <p class="business"><?php echo esc_html($company['bs']); ?></p>
            <?php endif; ?>
        </div>
        <?php
    }
}
