<?php

namespace App\Exception;

/**
 * HTTP Exception
 * Rzuca wyjątek z kodem HTTP
 */
class HttpException extends \Exception {
    private int $statusCode;
    private array $errors;

    public function __construct(
        string $message = '',
        int $statusCode = 400,
        array $errors = [],
        \Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
        $this->statusCode = $statusCode;
        $this->errors = $errors;
    }

    public function getStatusCode(): int {
        return $this->statusCode;
    }

    public function getErrors(): array {
        return $this->errors;
    }

    public function toArray(): array {
        return [
            'status' => 'error',
            'code' => $this->statusCode,
            'message' => $this->getMessage(),
            'errors' => !empty($this->errors) ? $this->errors : null,
        ];
    }
}
