/**
 * WP Users Table JavaScript
 * Handles AJAX interactions for user details
 */

(function($) {
    'use strict';

    /**
     * users Table Handler Class
     */
    class UsersTableHandler {
        constructor() {
            this.detailsContainer = $('#user-details-container');
            this.detailsContent = $('#user-details-content');
            this.closeButton = $('#close-user-details');
            this.currentRequest = null;
            
            this.init();
        }

        /**
         * initialize event handlers
         */
        init() {
            this.bindEvents();
        }

        /**
         * bind all event handlers
         */
        bindEvents() {
            // handle user detail link clicks
            $(document).on('click', '.user-detail-link', (e) => {
                e.preventDefault();
                const userId = $(e.currentTarget).data('user-id');
                if (userId) {
                    this.loadUserDetails(parseInt(userId, 10));
                }
            });

            // handle close button click
            this.closeButton.on('click', () => {
                this.closeUserDetails();
            });

            // handle escape key
            $(document).on('keydown', (e) => {
                if (e.key === 'Escape' && this.detailsContainer.is(':visible')) {
                    this.closeUserDetails();
                }
            });

            // handle overlay click
            this.detailsContainer.on('click', (e) => {
                if (e.target === this.detailsContainer[0]) {
                    this.closeUserDetails();
                }
            });
        }

        /**
         * load user details via AJAX
         * @param {number} userId
         */
        loadUserDetails(userId) {
            // Cancel any ongoing request
            if (this.currentRequest && this.currentRequest.readyState !== 4) {
                this.currentRequest.abort();
            }

            // Show loading state
            this.showLoadingState();
            this.detailsContainer.show();

            // AJAX request
            this.currentRequest = $.ajax({
                url: WpUsersTable.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'get_user_details',
                    user_id: userId,
                    nonce: WpUsersTable.nonce
                },
                timeout: 30000,
                success: (response) => {
                    this.handleSuccess(response);
                },
                error: (xhr, status, error) => {
                    this.handleError(xhr, status, error);
                },
                complete: () => {
                    this.currentRequest = null;
                }
            });
        }

        /**
         * Handle successful AJAX response
         * @param {Object} response
         */
        handleSuccess(response) {
            if (response.success && response.data && response.data.html) {
                this.detailsContent.html(response.data.html);
                this.animateContent();
            } else {
                this.handleError(null, 'error', response.data?.message || 'Unknown error');
            }
        }

        /**
         * Handle AJAX error
         * @param {Object|null} xhr
         * @param {string} status
         * @param {string} error
         */
        handleError(xhr, status, error) {
            let errorMessage = WpUsersTable.strings.error;
            
            if (status === 'timeout') {
                errorMessage = 'Request timed out. Please try again.';
            } else if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                errorMessage = xhr.responseJSON.data.message;
            } else if (error) {
                errorMessage = error;
            }

            this.detailsContent.html(
                '<div class="error-message">' +
                '<h3>Error Loading User Details</h3>' +
                '<p>' + this.escapeHtml(errorMessage) + '</p>' +
                '<button type="button" class="button retry-button" onclick="location.reload()">Retry</button>' +
                '</div>'
            );
        }

        /**
         * Show loading state
         */
        showLoadingState() {
            this.detailsContent.html(
                '<div class="loading">' +
                '<div class="loading-spinner"></div>' +
                '<p>' + WpUsersTable.strings.loading + '</p>' +
                '</div>'
            );
        }

        /**
         * Animate content appearance
         */
        animateContent() {
            this.detailsContent.hide().fadeIn(300);
        }

        /**
         * Close user details modal
         */
        closeUserDetails() {
            // Cancel any ongoing request
            if (this.currentRequest && this.currentRequest.readyState !== 4) {
                this.currentRequest.abort();
            }

            this.detailsContainer.fadeOut(300);
        }

        /**
         * Escape HTML to prevent XSS
         * @param {string} text
         * @return {string}
         */
        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    }

    /**
     * Initialize when document is ready
     */
    $(document).ready(function() {
        // Check if we're on the users table page
        if ($('.wp-users-table').length > 0) {
            new UsersTableHandler();
        }
    });

})(jQuery);

/* Additional CSS for JavaScript-generated content */
const additionalStyles = `
    <style>
        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #e5e7eb;
            border-top: 4px solid #3b82f6;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .error-message {
            text-align: center;
            padding: 2rem;
            color: #dc2626;
        }

        .error-message h3 {
            color: #dc2626;
            margin-bottom: 1rem;
        }

        .retry-button {
            margin-top: 1rem;
            background: #3b82f6 !important;
            color: white !important;
            border: none !important;
            padding: 0.75rem 1.5rem !important;
            border-radius: 4px !important;
            cursor: pointer !important;
            transition: background 0.2s ease !important;
        }

        .retry-button:hover {
            background: #1d4ed8 !important;
        }
    </style>
`;

// Inject additional styles
if (document.head) {
    document.head.insertAdjacentHTML('beforeend', additionalStyles);
}