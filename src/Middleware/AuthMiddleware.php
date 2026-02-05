<?php

namespace App\Middleware;

use App\Utils\SessionManager;
use App\Repository\UserRepository;

/**
 * Authentication Middleware
 * Sprawdza czy użytkownik jest zalogowany i weryfikuje sesję
 */
class AuthMiddleware {
    private static ?UserRepository $userRepository = null;

    /**
     * Get UserRepository singleton
     */
    private static function getUserRepository(): UserRepository {
        if (self::$userRepository === null) {
            self::$userRepository = new UserRepository();
        }
        return self::$userRepository;
    }

    /**
     * Check if user is authenticated
     */
    public static function isAuthenticated(): bool {
        SessionManager::init();
        
        // Check basic session data
        if (!SessionManager::has('user_id') || !SessionManager::has('username')) {
            return false;
        }
        
        // Check if session is still valid (not expired/idle)
        if (!SessionManager::isValid()) {
            SessionManager::destroy();
            return false;
        }
        
        return true;
    }

    /**
     * Verify user still exists and sync role from database
     * Call this periodically or on sensitive operations
     */
    public static function verifyAndSyncUser(): bool {
        if (!self::isAuthenticated()) {
            return false;
        }
        
        $userId = SessionManager::get('user_id');
        $user = self::getUserRepository()->getById($userId);
        
        // User deleted or doesn't exist
        if (!$user) {
            SessionManager::destroy();
            return false;
        }
        
        // Sync role from database (in case admin changed it)
        $sessionRole = SessionManager::get('rola');
        if ($sessionRole !== $user['rola']) {
            SessionManager::set('rola', $user['rola']);
        }
        
        return true;
    }

    /**
     * Get current user ID
     */
    public static function getCurrentUserId(): ?int {
        SessionManager::init();
        return SessionManager::get('user_id');
    }

    /**
     * Get current user data from session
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
     * Get current user data fresh from database
     */
    public static function getCurrentUserFresh(): ?array {
        SessionManager::init();
        
        $userId = SessionManager::get('user_id');
        if (!$userId) {
            return null;
        }
        
        $user = self::getUserRepository()->getById($userId);
        if ($user) {
            // Sync session with fresh data
            SessionManager::refreshUserData($user);
            unset($user['haslo'], $user['password']);
        }
        
        return $user;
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
                'message' => 'Unauthorized - please login',
                'session_expired' => !SessionManager::isValid()
            ]);
            exit;
        }
    }

    /**
     * Require authentication with database verification
     */
    public static function requireVerified(): void {
        if (!self::verifyAndSyncUser()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'error',
                'code' => 401,
                'message' => 'Session invalid or user not found'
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

    /**
     * Get session status info
     */
    public static function getSessionStatus(): array {
        SessionManager::init();
        return SessionManager::getSessionInfo();
    }
}
