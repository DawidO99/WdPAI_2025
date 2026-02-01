<?php

namespace App\Utils;

/**
 * Security Utilities
 * XSS Protection, Input Validation, Output Escaping
 */
class Security {
    /**
     * Escape HTML output (XSS protection)
     */
    public static function escape($value): string {
        if (is_array($value)) {
            return json_encode($value);
        }
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitize input string
     */
    public static function sanitizeString(string $input, int $maxLength = 255): string {
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        
        if (strlen($input) > $maxLength) {
            $input = substr($input, 0, $maxLength);
        }
        
        return $input;
    }

    /**
     * Sanitize email
     */
    public static function sanitizeEmail(string $email): string {
        $email = trim($email);
        $email = strtolower($email);
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);
        
        return $email;
    }

    /**
     * Validate email format
     */
    public static function validateEmail(string $email): bool {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate password strength
     * Min 8 chars, at least 1 uppercase, 1 lowercase, 1 digit, 1 special char
     */
    public static function validatePasswordStrength(string $password): bool {
        $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';
        return preg_match($pattern, $password) === 1;
    }

    /**
     * Hash password
     */
    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 19456,
            'time_cost' => 2,
            'threads' => 1,
        ]);
    }

    /**
     * Verify password
     */
    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    /**
     * Validate string length
     */
    public static function validateLength(string $value, int $min = 0, int $max = 255): bool {
        $length = strlen($value);
        return $length >= $min && $length <= $max;
    }

    /**
     * Validate integer in range
     */
    public static function validateIntRange(int $value, int $min, int $max): bool {
        return $value >= $min && $value <= $max;
    }

    /**
     * Validate enum value
     */
    public static function validateEnum(string $value, array $allowedValues): bool {
        return in_array($value, $allowedValues, true);
    }

    /**
     * Generate random token
     */
    public static function generateToken(int $length = 32): string {
        return bin2hex(random_bytes($length));
    }

    /**
     * Get safe request header
     */
    public static function getHeader(string $name, $default = null) {
        $headerName = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $_SERVER[$headerName] ?? $default;
    }

    /**
     * Rate limit check (simple in-memory, use Redis in production)
     */
    public static function checkRateLimit(string $key, int $maxAttempts = 5, int $windowSeconds = 300): bool {
        $cacheKey = "rate_limit:{$key}";
        
        // For now, just use session-based approach
        SessionManager::init();
        $attempts = SessionManager::get($cacheKey) ?? 0;
        
        if ($attempts >= $maxAttempts) {
            return false;
        }
        
        SessionManager::set($cacheKey, $attempts + 1);
        
        return true;
    }

    /**
     * Log security event
     */
    public static function logSecurityEvent(string $type, string $message, string $severity = 'info'): void {
        $logEntry = sprintf(
            "[%s] [%s] [%s] %s (IP: %s, User: %s)\n",
            date('Y-m-d H:i:s'),
            $severity,
            $type,
            $message,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            SessionManager::get('username') ?? 'guest'
        );

        $logFile = dirname(__DIR__, 2) . '/logs/security.log';
        @file_put_contents($logFile, $logEntry, FILE_APPEND);
    }
}
