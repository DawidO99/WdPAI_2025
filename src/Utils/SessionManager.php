<?php

namespace App\Utils;

class SessionManager {
    private const DEFAULT_LIFETIME = 3600;
    private const DEFAULT_IDLE_TIMEOUT = 1800; // 30 min idle timeout
    private const COOKIE_SECURE = true;
    private const COOKIE_HTTPONLY = true;
    private const COOKIE_SAMESITE = 'Lax';

    public static function init(): void {
        // Already started - do nothing
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::checkActivity();
            return;
        }

        // Get session lifetime from env
        $lifetime = (int) getenv('SESSION_LIFETIME') ?: self::DEFAULT_LIFETIME;
        $sessionName = getenv('SESSION_NAME') ?: 'devlift_session';

        // Set session cookie parameters only if session not started
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'domain' => '',
            'secure' => self::COOKIE_SECURE && self::isHttps(),
            'httponly' => self::COOKIE_HTTPONLY,
            'samesite' => self::COOKIE_SAMESITE,
        ]);

        session_name($sessionName);
        session_start();

        // Regenerate session if not already done
        if (!isset($_SESSION['initiated'])) {
            session_regenerate_id(true);
            $_SESSION['initiated'] = true;
            $_SESSION['created_at'] = time();
        }

        // Check session activity timeout
        self::checkActivity();
    }

    /**
     * Check and update last activity - auto logout on idle
     */
    private static function checkActivity(): void {
        $idleTimeout = (int) getenv('SESSION_IDLE_TIMEOUT') ?: self::DEFAULT_IDLE_TIMEOUT;
        $maxLifetime = (int) getenv('SESSION_LIFETIME') ?: self::DEFAULT_LIFETIME;
        
        $now = time();
        
        // Check idle timeout (no activity)
        if (isset($_SESSION['last_activity'])) {
            $idleTime = $now - $_SESSION['last_activity'];
            if ($idleTime > $idleTimeout) {
                self::destroy();
                return;
            }
        }
        
        // Check absolute session lifetime
        if (isset($_SESSION['created_at'])) {
            $sessionAge = $now - $_SESSION['created_at'];
            if ($sessionAge > $maxLifetime) {
                self::destroy();
                return;
            }
        }
        
        // Update last activity
        $_SESSION['last_activity'] = $now;
    }

    /**
     * Check if session is still valid (not expired)
     */
    public static function isValid(): bool {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        $idleTimeout = (int) getenv('SESSION_IDLE_TIMEOUT') ?: self::DEFAULT_IDLE_TIMEOUT;
        $maxLifetime = (int) getenv('SESSION_LIFETIME') ?: self::DEFAULT_LIFETIME;
        $now = time();
        
        // Check idle timeout
        if (isset($_SESSION['last_activity'])) {
            if (($now - $_SESSION['last_activity']) > $idleTimeout) {
                return false;
            }
        }
        
        // Check max lifetime
        if (isset($_SESSION['created_at'])) {
            if (($now - $_SESSION['created_at']) > $maxLifetime) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * Get remaining session time in seconds
     */
    public static function getRemainingTime(): int {
        if (!isset($_SESSION['last_activity'])) {
            return 0;
        }
        
        $idleTimeout = (int) getenv('SESSION_IDLE_TIMEOUT') ?: self::DEFAULT_IDLE_TIMEOUT;
        $remaining = $idleTimeout - (time() - $_SESSION['last_activity']);
        
        return max(0, $remaining);
    }

    /**
     * Set session value
     */
    public static function set(string $key, $value): void {
        $_SESSION[$key] = $value;
    }

    /**
     * Get session value
     */
    public static function get(string $key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Check if key exists
     */
    public static function has(string $key): bool {
        return isset($_SESSION[$key]);
    }

    /**
     * Delete session value
     */
    public static function delete(string $key): void {
        unset($_SESSION[$key]);
    }

    /**
     * Destroy session
     */
    public static function destroy(): void {
        session_destroy();
        $_SESSION = [];
    }

    /**
     * Regenerate session ID
     */
    public static function regenerate(): void {
        session_regenerate_id(true);
    }

    /**
     * Check if HTTPS
     */
    private static function isHttps(): bool {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
            || $_SERVER['SERVER_PORT'] == 443
            || !empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https';
    }

    /**
     * Get session ID
     */
    public static function getId(): string {
        return session_id();
    }

    /**
     * Get all session data
     */
    public static function getAll(): array {
        return $_SESSION;
    }

    /**
     * Clear all session data except initiated flag
     */
    public static function clear(): void {
        $initiated = $_SESSION['initiated'] ?? null;
        $_SESSION = [];
        if ($initiated) {
            $_SESSION['initiated'] = $initiated;
        }
    }

    /**
     * Refresh user data from database (sync role changes)
     */
    public static function refreshUserData(array $userData): void {
        if (isset($userData['id'])) {
            self::set('user_id', $userData['id']);
        }
        if (isset($userData['username'])) {
            self::set('username', $userData['username']);
        }
        if (isset($userData['email'])) {
            self::set('email', $userData['email']);
        }
        if (isset($userData['rola'])) {
            self::set('rola', $userData['rola']);
        }
        if (isset($userData['motyw'])) {
            self::set('motyw', $userData['motyw']);
        }
    }

    /**
     * Get session info for debugging/display
     */
    public static function getSessionInfo(): array {
        return [
            'session_id' => session_id(),
            'user_id' => self::get('user_id'),
            'username' => self::get('username'),
            'rola' => self::get('rola'),
            'created_at' => self::get('created_at'),
            'last_activity' => self::get('last_activity'),
            'remaining_time' => self::getRemainingTime(),
            'is_valid' => self::isValid(),
        ];
    }
}
