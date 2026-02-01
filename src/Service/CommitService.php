<?php

namespace App\Service;

use App\Repository\TrainingRepository;
use App\Repository\WorkoutRepository;
use App\Model\TrainingCommit;

/**
 * Commit Service
 * Zarządzanie git-like commits (history zmian treningów)
 */
class CommitService {
    private TrainingRepository $trainingRepo;
    private WorkoutRepository $workoutRepo;

    public function __construct() {
        $this->trainingRepo = new TrainingRepository();
        $this->workoutRepo = new WorkoutRepository();
    }

    /**
     * Create commit after training change
     */
    public function createTrainingCommit(
        int $userId,
        int $trainingId,
        string $type,
        string $description,
        ?array $oldValue = null,
        ?array $newValue = null
    ): int {
        try {
            $commit = new TrainingCommit(
                $userId,
                $trainingId,
                $type,
                $description,
                $oldValue ? json_encode($oldValue) : null,
                $newValue ? json_encode($newValue) : null
            );

            return $this->trainingRepo->createCommit($commit);
        } catch (\Exception $e) {
            throw new \Exception("Failed to create commit: " . $e->getMessage());
        }
    }

    /**
     * Get training commits history
     */
    public function getTrainingHistory(int $trainingId, int $limit = 50): array {
        try {
            return $this->trainingRepo->getCommits($trainingId, $limit);
        } catch (\Exception $e) {
            throw new \Exception("Failed to get training history: " . $e->getMessage());
        }
    }

    /**
     * Get user's commits
     */
    public function getUserCommits(int $userId, int $limit = 100): array {
        try {
            return $this->trainingRepo->getUserCommits($userId, $limit);
        } catch (\Exception $e) {
            throw new \Exception("Failed to get user commits: " . $e->getMessage());
        }
    }

    /**
     * Get commit details
     */
    public function getCommitDetails(int $commitId): ?array {
        try {
            return $this->trainingRepo->getCommit($commitId);
        } catch (\Exception $e) {
            throw new \Exception("Failed to get commit details: " . $e->getMessage());
        }
    }

    /**
     * Commit exercise added to training
     */
    public function commitExerciseAdded(
        int $userId,
        int $trainingId,
        string $exerciseName,
        int $series,
        float $weight,
        int $reps
    ): int {
        return $this->createTrainingCommit(
            $userId,
            $trainingId,
            'added_exercise',
            "Added exercise: {$exerciseName}",
            null,
            [
                'exercise' => $exerciseName,
                'series' => $series,
                'weight' => $weight,
                'reps' => $reps,
            ]
        );
    }

    /**
     * Commit exercise removed from training
     */
    public function commitExerciseRemoved(int $userId, int $trainingId, string $exerciseName): int {
        return $this->createTrainingCommit(
            $userId,
            $trainingId,
            'removed_exercise',
            "Removed exercise: {$exerciseName}",
            ['exercise' => $exerciseName],
            null
        );
    }

    /**
     * Commit exercise updated
     */
    public function commitExerciseUpdated(
        int $userId,
        int $trainingId,
        string $exerciseName,
        array $oldValues,
        array $newValues
    ): int {
        return $this->createTrainingCommit(
            $userId,
            $trainingId,
            'updated_exercise',
            "Updated exercise: {$exerciseName}",
            $oldValues,
            $newValues
        );
    }

    /**
     * Commit training created
     */
    public function commitTrainingCreated(int $userId, int $trainingId, string $trainingName): int {
        return $this->createTrainingCommit(
            $userId,
            $trainingId,
            'training_created',
            "Created training: {$trainingName}",
            null,
            ['name' => $trainingName]
        );
    }

    /**
     * Commit training updated
     */
    public function commitTrainingUpdated(
        int $userId,
        int $trainingId,
        string $oldName,
        string $newName
    ): int {
        return $this->createTrainingCommit(
            $userId,
            $trainingId,
            'training_updated',
            "Updated training name",
            ['name' => $oldName],
            ['name' => $newName]
        );
    }
}
