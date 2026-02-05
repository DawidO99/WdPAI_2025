<?php

require_once 'autoload.php';

use App\Utils\SessionManager;
use App\Controller\AuthController;
use App\Controller\ExerciseController;
use App\Controller\TrainingController;
use App\Controller\WorkoutController;
use App\Controller\StatsController;
use App\Controller\BodyMeasurementController;
use App\Controller\ExportController;
use App\Controller\AdminController;

class routing {
    public static function run(string $path) {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        // Start session if not already started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Route matching with pattern support - IMPORTANT: specific routes BEFORE generic patterns!
        
        // Admin routes
        if (self::route($method, $path, 'GET', '/api/admin/users$', function() {
            (new AdminController())->getUsers();
        })) return;

        if (self::route($method, $path, 'GET', '/api/admin/users/(\d+)$', function($id) {
            (new AdminController())->getUser((int)$id);
        })) return;

        if (self::route($method, $path, 'PUT', '/api/admin/users/(\d+)$', function($id) {
            (new AdminController())->updateUser((int)$id);
        })) return;

        if (self::route($method, $path, 'DELETE', '/api/admin/users/(\d+)$', function($id) {
            (new AdminController())->deleteUser((int)$id);
        })) return;

        if (self::route($method, $path, 'GET', '/api/admin/stats$', function() {
            (new AdminController())->getSystemStats();
        })) return;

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
            (new AuthController())->me();
        })) return;

        if (self::route($method, $path, 'GET', '/api/auth/session$', function() {
            (new AuthController())->sessionStatus();
        })) return;

        if (self::route($method, $path, 'POST', '/api/auth/refresh$', function() {
            (new AuthController())->refreshSession();
        })) return;

        // Export routes
        if (self::route($method, $path, 'GET', '/api/export/csv$', function() {
            (new ExportController())->exportCSV();
        })) return;

        if (self::route($method, $path, 'GET', '/api/export/pdf$', function() {
            (new ExportController())->exportPDF();
        })) return;

        if (self::route($method, $path, 'GET', '/api/export/types$', function() {
            (new ExportController())->getExportTypes();
        })) return;

        // Exercise routes - SPECIFIC before GENERIC
        
        // FAVORITES routes (before other exercise routes!)
        if (self::route($method, $path, 'GET', '/api/exercises/favorites$', function() {
            (new ExerciseController())->getFavorites();
        })) return;

        if (self::route($method, $path, 'POST', '/api/exercises/(\d+)/favorite$', function($id) {
            (new ExerciseController())->addFavorite((int)$id);
        })) return;

        if (self::route($method, $path, 'DELETE', '/api/exercises/(\d+)/favorite$', function($id) {
            (new ExerciseController())->removeFavorite((int)$id);
        })) return;

        if (self::route($method, $path, 'GET', '/api/exercises/(\d+)/favorite$', function($id) {
            (new ExerciseController())->checkFavorite((int)$id);
        })) return;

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

        // Workout routes - SPECIFIC before GENERIC
        if (self::route($method, $path, 'POST', '/api/workouts/(\d+)/from-plan/(\d+)$', function($workoutId, $planId) {
            (new WorkoutController())->copyFromPlan((int)$workoutId, (int)$planId);
        })) return;

        if (self::route($method, $path, 'PUT', '/api/workouts/(\d+)/complete$', function($id) {
            (new WorkoutController())->completeWorkout((int)$id);
        })) return;

        if (self::route($method, $path, 'PUT', '/api/workouts/(\d+)/exercises/(\d+)$', function($id, $exerciseId) {
            (new WorkoutController())->updateExercise((int)$id, (int)$exerciseId);
        })) return;

        if (self::route($method, $path, 'PUT', '/api/workouts/(\d+)$', function($id) {
            (new WorkoutController())->updateWorkout((int)$id);
        })) return;

        if (self::route($method, $path, 'DELETE', '/api/workouts/(\d+)/exercises/(\d+)$', function($id, $exerciseId) {
            (new WorkoutController())->removeExercise((int)$id, (int)$exerciseId);
        })) return;

        if (self::route($method, $path, 'POST', '/api/workouts/(\d+)/exercises$', function($id) {
            (new WorkoutController())->addExercise((int)$id);
        })) return;

        if (self::route($method, $path, 'GET', '/api/workouts/(\d+)$', function($id) {
            (new WorkoutController())->getWorkout((int)$id);
        })) return;

        if (self::route($method, $path, 'GET', '/api/workouts$', function() {
            (new WorkoutController())->getMyWorkouts();
        })) return;

        if (self::route($method, $path, 'POST', '/api/workouts$', function() {
            (new WorkoutController())->startSession();
        })) return;

        // Stats routes - SPECIFIC before GENERIC
        if (self::route($method, $path, 'GET', '/api/stats/monthly$', function() {
            (new StatsController())->getMonthlyStats();
        })) return;

        if (self::route($method, $path, 'GET', '/api/stats/exercises$', function() {
            (new StatsController())->getExercisesProgress();
        })) return;

        if (self::route($method, $path, 'GET', '/api/stats/volume-over-time$', function() {
            (new StatsController())->getVolumeTrend();
        })) return;

        if (self::route($method, $path, 'GET', '/api/stats/progress/(\d+)$', function($exerciseId) {
            (new StatsController())->getExerciseProgress((int)$exerciseId);
        })) return;

        if (self::route($method, $path, 'GET', '/api/stats$', function() {
            (new StatsController())->getUserStats();
        })) return;

        // Body Measurements routes
        if (self::route($method, $path, 'GET', '/api/measurements/latest$', function() {
            (new BodyMeasurementController())->latest();
        })) return;

        if (self::route($method, $path, 'GET', '/api/measurements/stats$', function() {
            (new BodyMeasurementController())->stats();
        })) return;

        if (self::route($method, $path, 'GET', '/api/measurements/chart$', function() {
            (new BodyMeasurementController())->chart();
        })) return;

        if (self::route($method, $path, 'GET', '/api/measurements$', function() {
            (new BodyMeasurementController())->index();
        })) return;

        if (self::route($method, $path, 'POST', '/api/measurements$', function() {
            (new BodyMeasurementController())->store();
        })) return;

        if (self::route($method, $path, 'PUT', '/api/measurements/(\d+)$', function($id) {
            (new BodyMeasurementController())->update((int)$id);
        })) return;

        if (self::route($method, $path, 'DELETE', '/api/measurements/(\d+)$', function($id) {
            (new BodyMeasurementController())->destroy((int)$id);
        })) return;

        // View routes
        if (self::route($method, $path, 'GET', '^/$', function() {
            // Redirect to login or dashboard based on auth status
            if (isset($_SESSION['user_id'])) {
                header('Location: /dashboard');
            } else {
                header('Location: /login');
            }
            exit;
        })) return;

        if (self::route($method, $path, 'GET', '/login$', function() {
            (new AuthController())->showLoginForm();
        })) return;

        if (self::route($method, $path, 'GET', '/register$', function() {
            (new AuthController())->showRegisterForm();
        })) return;

        if (self::route($method, $path, 'GET', '/dashboard$', function() {
            (new AuthController())->dashboard();
        })) return;

        if (self::route($method, $path, 'GET', '/admin$', function() {
            // Serve admin panel (access control in JS)
            include 'public/views/admin.html';
            exit;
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