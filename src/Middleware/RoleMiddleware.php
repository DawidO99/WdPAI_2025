<?php

namespace App\Middleware;

use App\Utils\SessionManager;

/**
 * Role-Based Access Control Middleware
 * Sprawdza uprawnienia użytkownika (admin/user)
 */
class RoleMiddleware {
    /**
     * Check if user has specific role
     */
    public static function hasRole(string $requiredRole): bool {
        AuthMiddleware::require();
        
        $user = AuthMiddleware::getCurrentUser();
        return $user && $user['rola'] === $requiredRole;
    }

    /**
     * Check if user has specific role (verified from database)
     */
    public static function hasRoleVerified(string $requiredRole): bool {
        AuthMiddleware::requireVerified();
        
        $user = AuthMiddleware::getCurrentUser();
        return $user && $user['rola'] === $requiredRole;
    }

    /**
     * Check if user has any of the roles
     */
    public static function hasAnyRole(array $roles): bool {
        AuthMiddleware::require();
        
        $user = AuthMiddleware::getCurrentUser();
        return $user && in_array($user['rola'], $roles);
    }

    /**
     * Require admin role - throw 403 if not admin
     */
    public static function requireAdmin(): void {
        AuthMiddleware::require();
        
        if (!self::hasRole('admin')) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'error',
                'code' => 403,
                'message' => 'Forbidden - admin role required'
            ]);
            exit;
        }
    }

    /**
     * Require admin role with database verification
     * Use this for sensitive admin operations
     */
    public static function requireAdminVerified(): void {
        // First verify user exists and sync role
        AuthMiddleware::requireVerified();
        
        // Then check admin role (now synced from DB)
        if (!self::hasRole('admin')) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'error',
                'code' => 403,
                'message' => 'Forbidden - admin role required'
            ]);
            exit;
        }
    }

    /**
     * Require user role (not admin)
     */
    public static function requireUser(): void {
        AuthMiddleware::require();
        
        if (!self::hasRole('user')) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status' => 'error',
                'code' => 403,
                'message' => 'Forbidden - user role required'
            ]);
            exit;
        }
    }

    /**
     * Get current user role
     */
    public static function getRole(): ?string {
        $user = AuthMiddleware::getCurrentUser();
        return $user ? $user['rola'] : null;
    }

    /**
     * Get current user role (verified from database)
     */
    public static function getRoleVerified(): ?string {
        if (!AuthMiddleware::verifyAndSyncUser()) {
            return null;
        }
        return SessionManager::get('rola');
    }
}
