<?php

namespace App\Utils;

use App\Exception\HttpException;

/**
 * Error Handler
 * Globalna obsługa błędów i wyjątków
 */
class ErrorHandler {
    private static bool $debug = false;
    private static string $logPath = '';

    /**
     * Initialize error handler
     */
    public static function init(bool $debug = false, string $logPath = ''): void {
        self::$debug = $debug;
        self::$logPath = $logPath ?: dirname(__DIR__, 2) . '/logs/errors.log';

        // Set error handler
        set_error_handler([self::class, 'handleError']);

        // Set exception handler
        set_exception_handler([self::class, 'handleException']);

        // Set shutdown handler
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    /**
     * Handle errors
     */
    public static function handleError(
        int $errno,
        string $errstr,
        string $errfile = '',
        int $errline = 0
    ): bool {
        $errorType = match($errno) {
            E_ERROR => 'Fatal Error',
            E_WARNING => 'Warning',
            E_PARSE => 'Parse Error',
            E_NOTICE => 'Notice',
            E_CORE_ERROR => 'Core Error',
            E_CORE_WARNING => 'Core Warning',
            E_COMPILE_ERROR => 'Compile Error',
            E_COMPILE_WARNING => 'Compile Warning',
            E_USER_ERROR => 'User Error',
            E_USER_WARNING => 'User Warning',
            E_USER_NOTICE => 'User Notice',
            E_STRICT => 'Strict',
            E_RECOVERABLE_ERROR => 'Recoverable Error',
            E_DEPRECATED => 'Deprecated',
            E_USER_DEPRECATED => 'User Deprecated',
            default => 'Unknown Error',
        };

        $logMessage = sprintf(
            "[%s] %s: %s in %s on line %d\n",
            date('Y-m-d H:i:s'),
            $errorType,
            $errstr,
            $errfile,
            $errline
        );

        self::log($logMessage, 'error');

        // Don't suppress error handling
        return false;
    }

    /**
     * Handle exceptions
     */
    public static function handleException(\Throwable $exception): void {
        $statusCode = 500;
        $responseData = [
            'status' => 'error',
            'code' => 500,
            'message' => 'Internal server error',
        ];

        if ($exception instanceof HttpException) {
            $statusCode = $exception->getStatusCode();
            $responseData = $exception->toArray();
        } else {
            $logMessage = sprintf(
                "[%s] %s: %s in %s:%d\n%s\n",
                date('Y-m-d H:i:s'),
                get_class($exception),
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine(),
                $exception->getTraceAsString()
            );

            self::log($logMessage, 'exception');

            if (self::$debug) {
                $responseData = [
                    'status' => 'error',
                    'code' => 500,
                    'message' => $exception->getMessage(),
                    'exception' => get_class($exception),
                    'file' => $exception->getFile(),
                    'line' => $exception->getLine(),
                    'trace' => $exception->getTrace(),
                ];
            }
        }

        // Check if request expects JSON or HTML
        $acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
        $isApiRequest = strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false;
        $expectsJson = $isApiRequest || strpos($acceptHeader, 'application/json') !== false;

        http_response_code($statusCode);

        if ($expectsJson) {
            // JSON response for API
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($responseData, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        } else {
            // HTML error page for browser
            self::renderErrorPage($statusCode);
        }
        exit;
    }

    /**
     * Render HTML error page
     */
    public static function renderErrorPage(int $statusCode): void {
        $errorPages = [
            400 => 'public/views/error/400.html',
            401 => 'public/views/error/401.html',
            403 => 'public/views/error/403.html',
            404 => 'public/views/error/404.html',
            500 => 'public/views/error/500.html',
        ];

        $basePath = dirname(__DIR__, 2) . '/';
        $pagePath = $errorPages[$statusCode] ?? $errorPages[500];
        $fullPath = $basePath . $pagePath;

        if (file_exists($fullPath)) {
            header('Content-Type: text/html; charset=utf-8');
            readfile($fullPath);
        } else {
            // Fallback
            header('Content-Type: text/html; charset=utf-8');
            echo "<h1>Error $statusCode</h1><p>An error occurred.</p>";
        }
    }

    /**
     * Handle shutdown
     */
    public static function handleShutdown(): void {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            self::handleError(
                $error['type'],
                $error['message'],
                $error['file'],
                $error['line']
            );
        }
    }

    /**
     * Log message
     */
    public static function log(string $message, string $level = 'info'): void {
        if (!self::$logPath) {
            return;
        }

        $logDir = dirname(self::$logPath);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $entry = sprintf(
            "[%s] [%s] %s",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message
        );

        @file_put_contents(self::$logPath, $entry, FILE_APPEND);
    }

    /**
     * Get error response
     */
    public static function getErrorResponse(
        string $message = 'Error',
        int $statusCode = 400,
        array $errors = []
    ): array {
        return [
            'status' => 'error',
            'code' => $statusCode,
            'message' => $message,
            'errors' => !empty($errors) ? $errors : null,
        ];
    }

    /**
     * Get success response
     */
    public static function getSuccessResponse($data = null, int $statusCode = 200): array {
        return [
            'status' => 'success',
            'code' => $statusCode,
            'data' => $data,
        ];
    }
}
