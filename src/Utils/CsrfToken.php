<?php

namespace App\Utils;

/**
 * CSRF Token Protection
 * Generowanie i walidacja tokenów CSRF
 */
class CsrfToken {
    private const TOKEN_KEY = '_csrf_token';
    private const TOKEN_NAME = 'csrf_token';

    /**
     * Generate or get existing CSRF token
     */
    public static function generate(): string {
        SessionManager::init();
        
        if (!SessionManager::has(self::TOKEN_KEY)) {
            $token = bin2hex(random_bytes(32));
            SessionManager::set(self::TOKEN_KEY, $token);
        }
        
        return SessionManager::get(self::TOKEN_KEY);
    }

    /**
     * Get token name for form field
     */
    public static function getTokenName(): string {
        return self::TOKEN_NAME;
    }

    /**
     * Validate CSRF token from request
     */
    public static function validate($token = null): bool {
        SessionManager::init();
        
        // Get token from parameter, POST, or header
        $token = $token ?? $_POST[self::TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        
        if (!$token) {
            return false;
        }

        $storedToken = SessionManager::get(self::TOKEN_KEY);
        
        if (!$storedToken || $storedToken !== $token) {
            return false;
        }

        return true;
    }

    /**
     * Require valid CSRF token - throw 403 if invalid
     */
    public static function require(): void {
        if (!self::validate()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'error',
                'code' => 403,
                'message' => 'CSRF token validation failed'
            ]);
            exit;
        }
    }

    /**
     * Regenerate token
     */
    public static function regenerate(): string {
        SessionManager::init();
        SessionManager::delete(self::TOKEN_KEY);
        return self::generate();
    }
}
