<?php

namespace App\Middleware;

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
}
