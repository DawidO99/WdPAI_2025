<?php

require_once 'autoload.php';

use App\Utils\SessionManager;
use App\Controller\AuthController;

class routing {
    private static $routes = [
        // Auth routes
        'POST|/api/auth/register' => ['AuthController', 'register'],
        'POST|/api/auth/login' => ['AuthController', 'login'],
        'POST|/api/auth/logout' => ['AuthController', 'logout'],
        'GET|/api/auth/me' => ['AuthController', 'getCurrentUser'],
        
        // View routes
        'GET|/login' => ['AuthController', 'showLoginForm'],
        'GET|/register' => ['AuthController', 'showRegisterForm'],
        'GET|/dashboard' => ['AuthController', 'dashboard'],
    ];

    public static function run(string $path) {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $routeKey = "{$method}|{$path}";

        // Normalize path
        $path = rtrim($path, '/');

        if (isset(self::$routes[$routeKey])) {
            [$controller, $action] = self::$routes[$routeKey];
            $controllerClass = "App\\Controller\\{$controller}";

            try {
                $instance = new $controllerClass();
                $instance->$action();
            } catch (\Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'code' => 500,
                    'message' => 'Internal server error'
                ]);
            }
        } else {
            http_response_code(404);
            include 'public/views/error/404.html';
        }
    }
}