<?php

namespace App\Controller;

use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Utils\Security;
use App\Utils\CsrfToken;

class BaseController {
    
    /**
     * JSON response
     */
    protected function jsonResponse(array $data, int $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    /**
     * Success response
     */
    protected function success($data = null, int $statusCode = 200) {
        $response = [
            'status' => 'success',
            'code' => $statusCode,
            'data' => $data
        ];
        $this->jsonResponse($response, $statusCode);
    }

    /**
     * Error response
     */
    protected function error(string $message, int $statusCode = 400, array $errors = []) {
        $response = [
            'status' => 'error',
            'code' => $statusCode,
            'message' => $message
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        $this->jsonResponse($response, $statusCode);
    }

    /**
     * Render view
     */
    protected function render(string $view, array $data = []): void {
        extract($data);
        $viewPath = dirname(__DIR__, 2) . "/public/views/{$view}.html";
        
        if (!file_exists($viewPath)) {
            http_response_code(404);
            $viewPath = dirname(__DIR__, 2) . "/public/views/error/404.html";
        }

        include $viewPath;
    }

    /**
     * Redirect
     */
    protected function redirect(string $url): void {
        header("Location: {$url}");
        exit;
    }

    /**
     * Get request method
     */
    protected function getMethod(): string {
        return $_SERVER['REQUEST_METHOD'];
    }

    /**
     * Get POST data
     */
    protected function getPost(): array {
        return $_POST ?? [];
    }

    /**
     * Get JSON body (for API requests)
     */
    protected function getJsonBody(): array {
        $input = file_get_contents('php://input');
        return json_decode($input, true) ?? [];
    }

    /**
     * Get query parameter
     */
    protected function getQuery(string $key, $default = null) {
        return $_GET[$key] ?? $default;
    }

    /**
     * Check if user is authenticated
     */
    protected function isAuthenticated(): bool {
        return AuthMiddleware::isAuthenticated();
    }

    /**
     * Get current user data
     */
    protected function getCurrentUser(): ?array {
        return AuthMiddleware::getCurrentUser();
    }

    /**
     * Require authentication
     */
    protected function requireAuth(): void {
        AuthMiddleware::require();
    }

    /**
     * Require admin role
     */
    protected function requireAdmin(): void {
        RoleMiddleware::requireAdmin();
    }

    /**
     * Require guest (not authenticated)
     */
    protected function requireGuest(): void {
        AuthMiddleware::requireGuest();
    }

    /**
     * Validate CSRF token
     */
    protected function validateCsrfToken(): void {
        CsrfToken::require();
    }

    /**
     * Get CSRF token
     */
    protected function getCsrfToken(): string {
        return CsrfToken::generate();
    }

    /**
     * Escape output for XSS protection
     */
    protected function escape($value): string {
        return Security::escape($value);
    }

    /**
     * Sanitize input string
     */
    protected function sanitizeString(string $input, int $maxLength = 255): string {
        return Security::sanitizeString($input, $maxLength);
    }

    /**
     * Sanitize email
     */
    protected function sanitizeEmail(string $email): string {
        return Security::sanitizeEmail($email);
    }

    /**
     * Validate email format
     */
    protected function validateEmail(string $email): bool {
        return Security::validateEmail($email);
    }

    /**
     * Validate password strength
     */
    protected function validatePasswordStrength(string $password): bool {
        return Security::validatePasswordStrength($password);
    }

    /**
     * Hash password
     */
    protected function hashPassword(string $password): string {
        return Security::hashPassword($password);
    }

    /**
     * Verify password
     */
    protected function verifyPassword(string $password, string $hash): bool {
        return Security::verifyPassword($password, $hash);
    }

    /**
     * Validate length
     */
    protected function validateLength(string $value, int $min = 0, int $max = 255): bool {
        return Security::validateLength($value, $min, $max);
    }

    /**
     * Get current user ID from session (legacy)
     */
    protected function getCurrentUserId() {
        return AuthMiddleware::getCurrentUserId();
    }
}
