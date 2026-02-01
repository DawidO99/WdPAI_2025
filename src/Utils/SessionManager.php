<?php

namespace App\Utils;

class SessionManager {
    private const DEFAULT_LIFETIME = 3600;
    private const COOKIE_SECURE = true;
    private const COOKIE_HTTPONLY = true;
    private const COOKIE_SAMESITE = 'Lax';

    public static function init(): void {
        // Already started - do nothing
        if (session_status() === PHP_SESSION_ACTIVE) {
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
        }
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
}
