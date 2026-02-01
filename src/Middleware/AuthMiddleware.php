<?php

namespace App\Middleware;

use App\Utils\SessionManager;

/**
 * Authentication Middleware
 * Sprawdza czy użytkownik jest zalogowany
 */
class AuthMiddleware {
    /**
     * Check if user is authenticated
     */
    public static function isAuthenticated(): bool {
        SessionManager::init();
        return SessionManager::has('user_id') && SessionManager::has('username');
    }

    /**
     * Get current user ID
     */
    public static function getCurrentUserId(): ?int {
        SessionManager::init();
        return SessionManager::get('user_id');
    }

    /**
     * Get current user data
     */
    public static function getCurrentUser(): ?array {
        SessionManager::init();
        
        if (!self::isAuthenticated()) {
            return null;
        }

        return [
            'id' => SessionManager::get('user_id'),
            'username' => SessionManager::get('username'),
            'email' => SessionManager::get('email'),
            'rola' => SessionManager::get('rola'),
            'motyw' => SessionManager::get('motyw'),
        ];
    }

    /**
     * Require authentication - throw 401 if not authenticated
     */
    public static function require(): void {
        if (!self::isAuthenticated()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'error',
                'code' => 401,
                'message' => 'Unauthorized - please login'
            ]);
            exit;
        }
    }

    /**
     * Require guest (not authenticated) - redirect to dashboard if already logged in
     */
    public static function requireGuest(): void {
        if (self::isAuthenticated()) {
            header('Location: /dashboard');
            exit;
        }
    }
}
