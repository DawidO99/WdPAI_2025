<?php

namespace App\Service;

use App\Repository\WorkoutRepository;
use App\Repository\TrainingRepository;
use App\Repository\ExerciseRepository;

class WorkoutService extends BaseService {
    protected $repository;
    private $trainingRepository;
    private $exerciseRepository;

    public function __construct() {
        $this->repository = new WorkoutRepository();
        $this->trainingRepository = new TrainingRepository();
        $this->exerciseRepository = new ExerciseRepository();
    }

    /**
     * Start new workout session
     */
    public function startSession(int $userId, ?int $trainingId = null, ?string $notes = null, ?string $date = null): array {
        // Validate training exists if provided
        if ($trainingId !== null) {
            $training = $this->trainingRepository->getById($trainingId);
            if (!$training) {
                throw new \Exception("Training plan not found");
            }
            // Allow if user owns the training OR if it's a public template
            $isTemplate = isset($training['is_template']) && $training['is_template'];
            if ($training['user_id'] != $userId && !$isTemplate) {
                throw new \Exception("Unauthorized");
            }
        }

        $sessionId = $this->repository->createSession($userId, $trainingId, $notes, null, $date);

        return [
            'id' => $sessionId,
            'user_id' => $userId,
            'training_id' => $trainingId,
            'date' => $date ?? date('Y-m-d H:i:s'),
            'exercises' => [],
        ];
    }

    /**
     * Get user's workout history
     */
    public function getUserWorkouts(int $userId, int $limit = 50, int $offset = 0): array {
        $workouts = $this->repository->getUserWorkouts($userId, $limit, $offset);

        return [
            'workouts' => $workouts,
            'count' => count($workouts),
        ];
    }

    /**
     * Get detailed workout session
     */
    public function getSession(int $sessionId, int $userId): array {
        if (!$this->repository->userOwnsSession($sessionId, $userId)) {
            throw new \Exception("Unauthorized");
        }

        $session = $this->repository->getSessionWithExercises($sessionId);
        if (!$session) {
            throw new \Exception("Workout not found");
        }

        return $session;
    }

    /**
     * Add exercise to workout
     * @param int $sessionId
     * @param int $exerciseId
     * @param int $series Number of sets
     * @param float $weight Weight in kg
     * @param int $reps Reps per set
     */
    public function addExercise(int $sessionId, int $userId, int $exerciseId, int $series, float $weight, int $reps): array {
        // Validate session ownership
        if (!$this->repository->userOwnsSession($sessionId, $userId)) {
            throw new \Exception("Unauthorized");
        }

        // Validate exercise exists
        $exercise = $this->exerciseRepository->getById($exerciseId);
        if (!$exercise) {
            throw new \Exception("Exercise not found");
        }

        // Validate input
        if ($series < 1 || $series > 100) {
            throw new \Exception("Series must be between 1 and 100");
        }
        if ($weight < 0 || $weight > 1000) {
            throw new \Exception("Weight must be between 0 and 1000 kg");
        }
        if ($reps < 1 || $reps > 1000) {
            throw new \Exception("Reps must be between 1 and 1000");
        }

        $id = $this->repository->addExercise($sessionId, $exerciseId, $series, $weight, $reps);

        return [
            'id' => $id,
            'exercise_id' => $exerciseId,
            'exercise_name' => $exercise['nazwa'],
            'series' => $series,
            'weight' => $weight,
            'reps' => $reps,
        ];
    }

    /**
     * Update workout exercise
     */
    public function updateExercise(int $exerciseId, int $userId, int $sessionId, int $series, float $weight, int $reps, ?int $kolejnosc = null): bool {
        // Validate session ownership
        if (!$this->repository->userOwnsSession($sessionId, $userId)) {
            throw new \Exception("Unauthorized");
        }

        // Validate exercise exists
        $workoutExercise = $this->repository->getExercise($exerciseId);
        if (!$workoutExercise) {
            throw new \Exception("Exercise record not found");
        }

        // Validate input
        if ($series < 1 || $series > 100) {
            throw new \Exception("Series must be between 1 and 100");
        }
        if ($weight < 0 || $weight > 1000) {
            throw new \Exception("Weight must be between 0 and 1000 kg");
        }
        if ($reps < 1 || $reps > 1000) {
            throw new \Exception("Reps must be between 1 and 1000");
        }

        return $this->repository->updateExercise($exerciseId, $series, $weight, $reps, $kolejnosc);
    }

    /**
     * Remove exercise from workout
     */
    public function removeExercise(int $exerciseId, int $userId, int $sessionId): bool {
        // Validate session ownership
        if (!$this->repository->userOwnsSession($sessionId, $userId)) {
            throw new \Exception("Unauthorized");
        }

        // Validate exercise exists
        $workoutExercise = $this->repository->getExercise($exerciseId);
        if (!$workoutExercise) {
            throw new \Exception("Exercise record not found");
        }

        return $this->repository->deleteExercise($exerciseId);
    }

    /**
     * Complete workout session
     */
    public function completeSession(int $sessionId, int $userId, int $duration): bool {
        if (!$this->repository->userOwnsSession($sessionId, $userId)) {
            throw new \Exception("Unauthorized");
        }

        if ($duration < 0 || $duration > 1440) {
            throw new \Exception("Duration must be between 0 and 1440 minutes");
        }

        return $this->repository->completeSession($sessionId, $duration);
    }

    /**
     * Update workout session (date, duration, notes)
     */
    public function updateSession(int $sessionId, int $userId, ?string $date, ?int $duration, ?string $notes): bool {
        if (!$this->repository->userOwnsSession($sessionId, $userId)) {
            throw new \Exception("Unauthorized");
        }

        if ($duration !== null && ($duration < 0 || $duration > 1440)) {
            throw new \Exception("Duration must be between 0 and 1440 minutes");
        }

        return $this->repository->updateSession($sessionId, $date, $duration, $notes);
    }

    /**
     * Get user stats
     */
    public function getUserStats(int $userId): array {
        $stats = $this->repository->getUserStats($userId);

        if (!$stats) {
            return [
                'total_workouts' => 0,
                'total_volume' => 0,
                'current_weight' => null,
                'last_workout' => null,
            ];
        }

        return $stats;
    }

    /**
     * Copy exercises from training plan to workout
     */
    public function copyExercisesFromPlan(int $workoutId, int $planId, int $userId): array {
        // Validate workout ownership
        if (!$this->repository->userOwnsSession($workoutId, $userId)) {
            throw new \Exception("Unauthorized");
        }

        // Get training with exercises
        $training = $this->trainingRepository->getWithExercises($planId);
        if (!$training) {
            throw new \Exception("Training plan not found");
        }
        
        // Check ownership
        if ($training['user_id'] != $userId) {
            throw new \Exception("Unauthorized");
        }

        $exercises = $training['exercises'] ?? [];
        $added = 0;

        foreach ($exercises as $ex) {
            $exerciseId = $ex['exercise_id'] ?? null;
            if (!$exerciseId) continue;
            
            $this->repository->addExercise(
                $workoutId,
                (int)$exerciseId,
                (int)($ex['default_series'] ?? 3),
                (float)($ex['default_weight'] ?? 0),
                (int)($ex['default_reps'] ?? 10)
            );
            $added++;
        }

        return [
            'message' => 'Exercises copied from plan',
            'exercises_added' => $added
        ];
    }

    /**
     * Validate required parameters for exercise recording
     */
    protected function validate(array $data): void {
        // Implemented in child service if needed
    }
}
