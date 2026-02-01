<?php

namespace App\Exception;

/**
 * Forbidden Exception
 * 403 error
 */
class ForbiddenException extends HttpException {
    public function __construct(string $message = 'Forbidden - access denied') {
        parent::__construct($message, 403);
    }
}
