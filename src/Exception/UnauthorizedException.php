<?php

namespace App\Exception;

/**
 * Unauthorized Exception
 * 401 error
 */
class UnauthorizedException extends HttpException {
    public function __construct(string $message = 'Unauthorized - please login') {
        parent::__construct($message, 401);
    }
}
