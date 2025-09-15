<?php

declare(strict_types=1);

namespace WpUsersTable\Exception;

use Exception;

/**
 * Custom exception for API-related errors
 */
final class ApiException extends Exception
{
    /**
     * Create a new API exception
     *
     * @param string $message
     * @param int $code
     * @param Exception|null $previous
     */
    public function __construct(string $message = '', int $code = 0, ?Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
