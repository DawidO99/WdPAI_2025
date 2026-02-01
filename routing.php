<?php

require_once 'autoload.php';

use App\Utils\SessionManager;
use App\Controller\AuthController;
use App\Controller\ExerciseController;
use App\Controller\TrainingController;

class routing {
    public static function run(string $path) {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        
        // Route matching with pattern support - IMPORTANT: specific routes BEFORE generic patterns!
        
        // Auth routes (must be before parameter patterns)
        if (self::route($method, $path, 'POST', '/api/auth/register$', function() {
            (new AuthController())->register();
        })) return;

        if (self::route($method, $path, 'POST', '/api/auth/login$', function() {
            (new AuthController())->login();
        })) return;

        if (self::route($method, $path, 'POST', '/api/auth/logout$', function() {
            (new AuthController())->logout();
        })) return;

        if (self::route($method, $path, 'GET', '/api/auth/me$', function() {
            (new AuthController())->getCurrentUser();
        })) return;

        // Exercise routes - SPECIFIC before GENERIC
        if (self::route($method, $path, 'GET', '/api/exercises/search$', function() {
            (new ExerciseController())->search();
        })) return;

        if (self::route($method, $path, 'GET', '/api/exercises/categories$', function() {
            (new ExerciseController())->getCategories();
        })) return;

        if (self::route($method, $path, 'GET', '/api/exercises/category/(.+)$', function($category) {
            (new ExerciseController())->getByCategory($category);
        })) return;

        if (self::route($method, $path, 'GET', '/api/exercises/(\d+)$', function($id) {
            (new ExerciseController())->getById((int)$id);
        })) return;

        if (self::route($method, $path, 'GET', '/api/exercises$', function() {
            (new ExerciseController())->getAll();
        })) return;

        if (self::route($method, $path, 'POST', '/api/exercises$', function() {
            (new ExerciseController())->create();
        })) return;

        if (self::route($method, $path, 'PUT', '/api/exercises/(\d+)$', function($id) {
            (new ExerciseController())->update((int)$id);
        })) return;

        if (self::route($method, $path, 'DELETE', '/api/exercises/(\d+)$', function($id) {
            (new ExerciseController())->delete((int)$id);
        })) return;

        // Training routes - SPECIFIC before GENERIC
        if (self::route($method, $path, 'GET', '/api/trainings/(\d+)/exercises/(\d+)$', function() {
            // Not implemented yet
        })) return;

        if (self::route($method, $path, 'PUT', '/api/trainings/(\d+)/exercises/(\d+)$', function($trainingId, $exerciseId) {
            (new TrainingController())->updateExercise((int)$trainingId, (int)$exerciseId);
        })) return;

        if (self::route($method, $path, 'DELETE', '/api/trainings/(\d+)/exercises/(\d+)$', function($trainingId, $exerciseId) {
            (new TrainingController())->removeExercise((int)$trainingId, (int)$exerciseId);
        })) return;

        if (self::route($method, $path, 'POST', '/api/trainings/(\d+)/exercises$', function($trainingId) {
            (new TrainingController())->addExercise((int)$trainingId);
        })) return;

        if (self::route($method, $path, 'GET', '/api/trainings/(\d+)$', function($id) {
            (new TrainingController())->getTraining((int)$id);
        })) return;

        if (self::route($method, $path, 'PUT', '/api/trainings/(\d+)$', function($id) {
            (new TrainingController())->update((int)$id);
        })) return;

        if (self::route($method, $path, 'DELETE', '/api/trainings/(\d+)$', function($id) {
            (new TrainingController())->delete((int)$id);
        })) return;

        if (self::route($method, $path, 'GET', '/api/trainings$', function() {
            (new TrainingController())->getMyTrainings();
        })) return;

        if (self::route($method, $path, 'POST', '/api/trainings$', function() {
            (new TrainingController())->create();
        })) return;

        // View routes
        if (self::route($method, $path, 'GET', '/login$', function() {
            (new AuthController())->showLoginForm();
        })) return;

        if (self::route($method, $path, 'GET', '/register$', function() {
            (new AuthController())->showRegisterForm();
        })) return;

        if (self::route($method, $path, 'GET', '/dashboard$', function() {
            (new AuthController())->dashboard();
        })) return;

        // 404
        http_response_code(404);
        include 'public/views/error/404.html';
    }

    private static function route(string $method, string $path, string $expectedMethod, string $pattern, callable $callback): bool {
        if ($method !== $expectedMethod) {
            return false;
        }

        // Pattern already contains ^ and $ anchors, use it directly
        if (preg_match('#' . $pattern . '#', $path, $matches)) {
            try {
                // $matches[0] is full match, $matches[1..n] are capture groups
                if (count($matches) > 1) {
                    // Pass only capture groups, not the full match
                    $params = array_slice($matches, 1);
                    call_user_func_array($callback, $params);
                } else {
                    $callback([]);
                }
            } catch (\Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'status' => 'error',
                    'code' => 500,
                    'message' => 'Internal server error: ' . $e->getMessage()
                ]);
            }
            return true;
        }

        return false;
    }
}