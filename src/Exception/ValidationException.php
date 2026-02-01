<?php

namespace App\Exception;

/**
 * Validation Exception
 * Rzuca wyjątek przy błędzie walidacji
 */
class ValidationException extends HttpException {
    public function __construct(string $message = 'Validation failed', array $errors = []) {
        parent::__construct($message, 400, $errors);
    }
}
