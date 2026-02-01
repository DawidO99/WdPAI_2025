<?php

namespace App\Service;

use App\Repository\TrainingRepository;
use App\Repository\ExerciseRepository;

class TrainingService extends BaseService {
    protected $repository;
    protected $exerciseRepository;

    public function __construct() {
        $this->repository = new TrainingRepository();
        $this->exerciseRepository = new ExerciseRepository();
    }

    /**
     * Get user's trainings
     */
    public function getUserTrainings(int $userId, int $limit = null, int $offset = 0): array {
        return $this->repository->getByUserId($userId, $limit, $offset);
    }

    /**
     * Get training with exercises
     */
    public function getTrainingWithExercises(int $trainingId) {
        return $this->repository->getWithExercises($trainingId);
    }

    /**
     * Get training by ID
     */
    public function getById(int $id) {
        return $this->repository->getById($id);
    }

    /**
     * Create training for user
     */
    public function createTraining(int $userId, array $data): int {
        $this->validate($data);
        return $this->repository->createTraining($userId, $data);
    }

    /**
     * Update training for user
     */
    public function updateTraining(int $trainingId, int $userId, array $data): bool {
        if (!$this->repository->userOwnsTraining($trainingId, $userId)) {
            throw new \Exception("Unauthorized - you don't own this training");
        }

        $updateData = [];
        $allowedFields = ['nazwa', 'opis', 'typ'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (!empty($updateData)) {
            $this->validate($updateData);
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            return $this->repository->update($trainingId, $updateData);
        }

        return true;
    }

    /**
     * Delete training for user
     */
    public function deleteTraining(int $trainingId, int $userId): bool {
        if (!$this->repository->userOwnsTraining($trainingId, $userId)) {
            throw new \Exception("Unauthorized - you don't own this training");
        }

        return $this->repository->delete($trainingId);
    }

    /**
     * Add exercise to training
     */
    public function addExercise(int $trainingId, int $userId, array $data): int {
        if (!$this->repository->userOwnsTraining($trainingId, $userId)) {
            throw new \Exception("Unauthorized - you don't own this training");
        }

        $this->validateExerciseData($data);

        if (!$this->exerciseRepository->exists($data['exercise_id'])) {
            throw new \Exception("Exercise not found");
        }

        return $this->repository->addExercise($trainingId, $data['exercise_id'], $data);
    }

    /**
     * Remove exercise from training
     */
    public function removeExercise(int $trainingId, int $trainingExerciseId, int $userId): bool {
        if (!$this->repository->userOwnsTraining($trainingId, $userId)) {
            throw new \Exception("Unauthorized - you don't own this training");
        }

        return $this->repository->removeExercise($trainingExerciseId);
    }

    /**
     * Update exercise in training
     */
    public function updateExerciseInTraining(int $trainingId, int $trainingExerciseId, int $userId, array $data): bool {
        if (!$this->repository->userOwnsTraining($trainingId, $userId)) {
            throw new \Exception("Unauthorized - you don't own this training");
        }

        return $this->repository->updateExerciseInTraining($trainingExerciseId, $data);
    }

    /**
     * Validate training data
     */
    protected function validate(array $data): void {
        if (isset($data['nazwa'])) {
            $nazwa = trim($data['nazwa']);
            if (strlen($nazwa) < 2 || strlen($nazwa) > 100) {
                throw new \Exception("Training name must be between 2 and 100 characters");
            }
        }

        if (isset($data['typ'])) {
            if (!in_array($data['typ'], ['custom', 'framework'])) {
                throw new \Exception("Invalid training type");
            }
        }
    }

    /**
     * Validate exercise data
     */
    private function validateExerciseData(array $data): void {
        if (!isset($data['exercise_id']) || empty($data['exercise_id'])) {
            throw new \Exception("Missing exercise_id");
        }

        if (!is_int($data['exercise_id'])) {
            throw new \Exception("Invalid exercise_id");
        }

        // Optional fields validation
        if (isset($data['series_domyslne']) && ($data['series_domyslne'] < 1 || $data['series_domyslne'] > 100)) {
            throw new \Exception("Series must be between 1 and 100");
        }

        if (isset($data['ciezar_domyslny']) && $data['ciezar_domyslny'] < 0) {
            throw new \Exception("Weight cannot be negative");
        }

        if (isset($data['powtorzenia_domyslne']) && ($data['powtorzenia_domyslne'] < 1 || $data['powtorzenia_domyslne'] > 1000)) {
            throw new \Exception("Reps must be between 1 and 1000");
        }
    }
}
