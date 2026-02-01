<?php

namespace App\Exception;

/**
 * Not Found Exception
 * 404 error
 */
class NotFoundException extends HttpException {
    public function __construct(string $message = 'Resource not found') {
        parent::__construct($message, 404);
    }
}
