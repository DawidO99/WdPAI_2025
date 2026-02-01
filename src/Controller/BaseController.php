<?php

namespace App\Controller;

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
     * Validate CSRF token
     */
    protected function validateCSRFToken(): bool {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            return true;
        }

        $token = $_POST[getenv('CSRF_TOKEN_NAME')] ?? null;
        
        if (!$token || $token !== $_SESSION[getenv('CSRF_TOKEN_NAME')] ?? null) {
            return false;
        }

        return true;
    }

    /**
     * Generate CSRF token
     */
    protected function generateCSRFToken(): string {
        $token = bin2hex(random_bytes(32));
        $_SESSION[getenv('CSRF_TOKEN_NAME')] = $token;
        return $token;
    }

    /**
     * Get current user ID from session
     */
    protected function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }
}
