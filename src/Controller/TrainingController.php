<?php

namespace App\Controller;

use App\Service\TrainingService;
use App\Service\AuthService;
use App\Utils\SessionManager;

class TrainingController extends BaseController {
    private $trainingService;
    private $authService;

    public function __construct() {
        SessionManager::init();
        $this->trainingService = new TrainingService();
        $this->authService = new AuthService();
    }

    /**
     * GET /api/trainings - Get user's trainings
     */
    public function getMyTrainings(): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        try {
            $userId = $this->authService->getCurrentUserId();
            $limit = $this->getQuery('limit', 50);
            $offset = $this->getQuery('offset', 0);

            $limit = min((int)$limit, 100);
            $offset = max((int)$offset, 0);

            $trainings = $this->trainingService->getUserTrainings($userId, $limit, $offset);
            $this->success(['trainings' => $trainings, 'count' => count($trainings)], 200);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/trainings/:id - Get training with exercises
     */
    public function getTraining(int $id): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        try {
            $training = $this->trainingService->getTrainingWithExercises($id);
            
            if (!$training) {
                $this->error("Training not found", 404);
            }

            $this->success($training, 200);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /api/trainings - Create new training
     */
    public function create(): void {
        if ($this->getMethod() !== 'POST') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        $data = $this->getJsonBody();

        if (!isset($data['nazwa'])) {
            $this->error("Missing required field: nazwa", 400);
        }

        try {
            $userId = $this->authService->getCurrentUserId();
            $id = $this->trainingService->createTraining($userId, $data);
            $this->success(['id' => $id, 'message' => 'Training created'], 201);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * PUT /api/trainings/:id - Update training
     */
    public function update(int $id): void {
        if ($this->getMethod() !== 'PUT') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        $data = $this->getJsonBody();

        try {
            $userId = $this->authService->getCurrentUserId();
            $this->trainingService->updateTraining($id, $userId, $data);
            $this->success(['message' => 'Training updated'], 200);
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'Unauthorized') !== false) {
                $this->error($e->getMessage(), 403);
            }
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * DELETE /api/trainings/:id - Delete training
     */
    public function delete(int $id): void {
        if ($this->getMethod() !== 'DELETE') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        try {
            $userId = $this->authService->getCurrentUserId();
            $this->trainingService->deleteTraining($id, $userId);
            $this->success(['message' => 'Training deleted'], 200);
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'Unauthorized') !== false) {
                $this->error($e->getMessage(), 403);
            }
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /api/trainings/:id/exercises - Add exercise to training
     */
    public function addExercise(int $id): void {
        if ($this->getMethod() !== 'POST') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        $data = $this->getJsonBody();

        if (!isset($data['exercise_id'])) {
            $this->error("Missing required field: exercise_id", 400);
        }

        try {
            $userId = $this->authService->getCurrentUserId();
            $exerciseId = $this->trainingService->addExercise($id, $userId, $data);
            $this->success(['id' => $exerciseId, 'message' => 'Exercise added to training'], 201);
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'Unauthorized') !== false) {
                $this->error($e->getMessage(), 403);
            }
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * DELETE /api/trainings/:id/exercises/:exerciseId - Remove exercise from training
     */
    public function removeExercise(int $id, int $exerciseId): void {
        if ($this->getMethod() !== 'DELETE') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        try {
            $userId = $this->authService->getCurrentUserId();
            $this->trainingService->removeExercise($id, $exerciseId, $userId);
            $this->success(['message' => 'Exercise removed from training'], 200);
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'Unauthorized') !== false) {
                $this->error($e->getMessage(), 403);
            }
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * PUT /api/trainings/:id/exercises/:exerciseId - Update exercise in training
     */
    public function updateExercise(int $id, int $exerciseId): void {
        if ($this->getMethod() !== 'PUT') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        $data = $this->getJsonBody();

        try {
            $userId = $this->authService->getCurrentUserId();
            $this->trainingService->updateExerciseInTraining($id, $exerciseId, $userId, $data);
            $this->success(['message' => 'Exercise updated'], 200);
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'Unauthorized') !== false) {
                $this->error($e->getMessage(), 403);
            }
            $this->error($e->getMessage(), 400);
        }
    }
}
