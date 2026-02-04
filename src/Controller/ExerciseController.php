<?php

namespace App\Controller;

use App\Service\ExerciseService;
use App\Service\AuthService;
use App\Utils\SessionManager;

class ExerciseController extends BaseController {
    private $exerciseService;
    private $authService;

    public function __construct() {
        SessionManager::init();
        $this->exerciseService = new ExerciseService();
        $this->authService = new AuthService();
    }

    /**
     * GET /api/exercises - Get all exercises (global + user's personal)
     */
    public function getAll(): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        try {
            $limit = $this->getQuery('limit', 50);
            $offset = $this->getQuery('offset', 0);

            $limit = min((int)$limit, 100); // Max 100
            $offset = max((int)$offset, 0);
            
            // Get current user ID (null if not logged in)
            $userId = $this->getCurrentUserId();

            $exercises = $this->exerciseService->getAllForUser($userId, $limit, $offset);
            $this->success(['exercises' => $exercises, 'count' => count($exercises)], 200);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/exercises/:id - Get exercise by ID
     */
    public function getById(int $id): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        try {
            $exercise = $this->exerciseService->getById($id);
            
            if (!$exercise) {
                $this->error("Exercise not found", 404);
            }

            $this->success($exercise, 200);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/exercises/category/:category - Get exercises by category
     */
    public function getByCategory(string $category): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        try {
            $exercises = $this->exerciseService->getByCategory($category);
            $this->success(['exercises' => $exercises, 'count' => count($exercises)], 200);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/exercises/search - Search exercises
     */
    public function search(): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        try {
            $query = $this->getQuery('q', '');
            
            if (empty($query)) {
                $this->error("Search query required", 400);
            }

            $exercises = $this->exerciseService->search($query);
            $this->success(['exercises' => $exercises, 'count' => count($exercises)], 200);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/exercises/categories - Get all categories
     */
    public function getCategories(): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        try {
            $categories = $this->exerciseService->getCategories();
            $this->success(['categories' => $categories], 200);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /api/exercises - Create new exercise (logged in users)
     * Users create personal exercises (user_id set), admins create global (user_id NULL)
     */
    public function create(): void {
        if ($this->getMethod() !== 'POST') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        $data = $this->getJsonBody();

        // Validate required fields
        if (!isset($data['nazwa']) || !isset($data['kategoria'])) {
            $this->error("Missing required fields: nazwa, kategoria", 400);
        }
        
        // Set default type if not provided
        if (!isset($data['typ'])) {
            $data['typ'] = 'compound'; // default type
        }
        
        // Set user_id: NULL for admin (global), current user for regular users
        if ($this->authService->isAdmin()) {
            $data['user_id'] = null; // Global exercise
        } else {
            $data['user_id'] = $this->getCurrentUserId(); // Personal exercise
        }

        try {
            $id = $this->exerciseService->create($data);
            $this->success(['id' => $id, 'message' => 'Exercise created'], 201);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * PUT /api/exercises/:id - Update exercise (owner or admin)
     */
    public function update(int $id): void {
        if ($this->getMethod() !== 'PUT') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        // Check ownership or admin
        $exercise = $this->exerciseService->getById($id);
        if (!$exercise) {
            $this->error("Exercise not found", 404);
        }
        
        $currentUserId = $this->getCurrentUserId();
        $isOwner = $exercise['user_id'] !== null && $exercise['user_id'] == $currentUserId;
        $isAdmin = $this->authService->isAdmin();
        
        if (!$isOwner && !$isAdmin) {
            $this->error("Forbidden - you can only edit your own exercises", 403);
        }

        $data = $this->getJsonBody();

        try {
            $this->exerciseService->update($id, $data);
            $this->success(['message' => 'Exercise updated'], 200);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * DELETE /api/exercises/:id - Delete exercise (owner or admin)
     */
    public function delete(int $id): void {
        if ($this->getMethod() !== 'DELETE') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        // Check ownership or admin
        $exercise = $this->exerciseService->getById($id);
        if (!$exercise) {
            $this->error("Exercise not found", 404);
        }
        
        $currentUserId = $this->getCurrentUserId();
        $isOwner = $exercise['user_id'] !== null && $exercise['user_id'] == $currentUserId;
        $isAdmin = $this->authService->isAdmin();
        
        if (!$isOwner && !$isAdmin) {
            $this->error("Forbidden - you can only delete your own exercises", 403);
        }

        try {
            $result = $this->exerciseService->delete($id);
            if ($result) {
                $this->success(['message' => 'Exercise deleted'], 200);
            } else {
                $this->error("Failed to delete exercise", 400);
            }
        } catch (\PDOException $e) {
            $this->error("Database error: " . $e->getMessage(), 400);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    // ========================================
    // FAVORITES - Ulubione ćwiczenia (N:N)
    // ========================================

    /**
     * GET /api/exercises/favorites - Get user's favorite exercises
     */
    public function getFavorites(): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        try {
            $userId = $this->authService->getCurrentUserId();
            $favorites = $this->exerciseService->getUserFavorites($userId);
            $this->success([
                'favorites' => $favorites, 
                'count' => count($favorites)
            ], 200);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /api/exercises/:id/favorite - Add exercise to favorites
     */
    public function addFavorite(int $exerciseId): void {
        if ($this->getMethod() !== 'POST') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        try {
            $userId = $this->authService->getCurrentUserId();
            
            // Check if exercise exists
            $exercise = $this->exerciseService->getById($exerciseId);
            if (!$exercise) {
                $this->error("Exercise not found", 404);
            }

            $result = $this->exerciseService->addToFavorites($userId, $exerciseId);
            
            if ($result) {
                $this->success(['message' => 'Added to favorites'], 201);
            } else {
                $this->success(['message' => 'Already in favorites'], 200);
            }
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * DELETE /api/exercises/:id/favorite - Remove exercise from favorites
     */
    public function removeFavorite(int $exerciseId): void {
        if ($this->getMethod() !== 'DELETE') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        try {
            $userId = $this->authService->getCurrentUserId();
            $result = $this->exerciseService->removeFromFavorites($userId, $exerciseId);
            
            if ($result) {
                $this->success(['message' => 'Removed from favorites'], 200);
            } else {
                $this->error("Not in favorites", 404);
            }
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/exercises/:id/favorite - Check if exercise is favorite
     */
    public function checkFavorite(int $exerciseId): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        try {
            $userId = $this->authService->getCurrentUserId();
            $isFavorite = $this->exerciseService->isFavorite($userId, $exerciseId);
            $this->success(['is_favorite' => $isFavorite], 200);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }
}
