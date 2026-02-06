<?php

namespace App\Controller;

use App\Service\WorkoutService;

class WorkoutController extends BaseController {
    private $service;

    public function __construct() {
        $this->service = new WorkoutService();
    }

    public function startSession() {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $data = $this->getJsonBody();
            $trainingId = $data['training_id'] ?? null;
            $notes = $data['notes'] ?? null;
            $date = $data['date'] ?? null;

            $session = $this->service->startSession($userId, $trainingId, $notes, $date);
            $this->success($session, 201);
        } catch (\Exception $e) {
            $code = ($e->getMessage() === 'Unauthorized') ? 403 : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    public function getMyWorkouts() {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $limit = min((int)($_GET['limit'] ?? 50), 100);
            $offset = (int)($_GET['offset'] ?? 0);

            $workouts = $this->service->getUserWorkouts($userId, $limit, $offset);
            $this->success($workouts);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    public function getWorkout($id) {
        $id = (int)$id;
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $workout = $this->service->getSession($id, $userId);
            $this->success($workout);
        } catch (\Exception $e) {
            if ($e->getMessage() === 'Unauthorized') {
                return $this->error('Forbidden', 403);
            }
            $this->error($e->getMessage(), 404);
        }
    }

    public function addExercise($id) {
        $id = (int)$id;
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $data = $this->getJsonBody();
            
            if (!isset($data['exercise_id']) || !isset($data['series']) || 
                !isset($data['weight']) || !isset($data['reps'])) {
                throw new \Exception("Missing required fields");
            }

            $exercise = $this->service->addExercise(
                $id, $userId, (int)$data['exercise_id'],
                (int)$data['series'], (float)$data['weight'], (int)$data['reps']
            );

            $this->success($exercise, 201);
        } catch (\Exception $e) {
            if ($e->getMessage() === 'Unauthorized') {
                return $this->error('Forbidden', 403);
            }
            $this->error($e->getMessage(), 400);
        }
    }

    public function updateExercise($id, $exerciseId) {
        $id = (int)$id;
        $exerciseId = (int)$exerciseId;
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $data = $this->getJsonBody();
            $kolejnosc = isset($data['kolejnosc']) ? (int)$data['kolejnosc'] : null;
            $this->service->updateExercise($exerciseId, $userId, $id,
                (int)$data['series'], (float)$data['weight'], (int)$data['reps'], $kolejnosc);
            $this->success(['message' => 'Updated']);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), ($e->getMessage() === 'Unauthorized' ? 403 : 400));
        }
    }

    public function removeExercise($id, $exerciseId) {
        $id = (int)$id;
        $exerciseId = (int)$exerciseId;
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $this->service->removeExercise($exerciseId, $userId, $id);
            $this->success(['message' => 'Removed']);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), ($e->getMessage() === 'Unauthorized' ? 403 : 404));
        }
    }

    public function completeWorkout($id) {
        $id = (int)$id;
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $data = $this->getJsonBody();
            if (!isset($data['duration'])) {
                throw new \Exception("duration is required");
            }
            $this->service->completeSession($id, $userId, (int)$data['duration']);
            $this->success(['message' => 'Completed']);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    public function copyFromPlan($workoutId, $planId) {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $result = $this->service->copyExercisesFromPlan($workoutId, $planId, $userId);
            $this->success($result, 201);
        } catch (\Exception $e) {
            if ($e->getMessage() === 'Unauthorized') {
                return $this->error('Forbidden', 403);
            }
            $this->error($e->getMessage(), 400);
        }
    }

    public function updateWorkout($id) {
        $id = (int)$id;
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $data = $this->getJsonBody();
            $date = $data['date'] ?? null;
            $duration = isset($data['duration']) ? (int)$data['duration'] : null;
            $notes = $data['notes'] ?? null;

            $this->service->updateSession($id, $userId, $date, $duration, $notes);
            $this->success(['message' => 'Updated']);
        } catch (\Exception $e) {
            if ($e->getMessage() === 'Unauthorized') {
                return $this->error('Forbidden', 403);
            }
            $this->error($e->getMessage(), 400);
        }
    }
}
