<?php

namespace App\Service;

use App\Repository\WorkoutRepository;
use App\Repository\ExerciseRepository;

/**
 * Statistics Service
 * Business logic dla statystyk i obliczeń
 */
class StatsService {
    private WorkoutRepository $workoutRepo;
    private ExerciseRepository $exerciseRepo;

    public function __construct() {
        $this->workoutRepo = new WorkoutRepository();
        $this->exerciseRepo = new ExerciseRepository();
    }

    /**
     * Calculate total volume for exercise
     * Volume = series * weight * reps
     */
    public function calculateVolume(int $series, float $weight, int $reps): float {
        return $series * $weight * $reps;
    }

    /**
     * Get user total stats
     */
    public function getUserStats(int $userId): ?array {
        try {
            return $this->workoutRepo->getUserStats($userId);
        } catch (\Exception $e) {
            throw new \Exception("Failed to get user stats: " . $e->getMessage());
        }
    }

    /**
     * Get exercise progress for user
     */
    public function getExerciseProgress(int $userId, int $exerciseId): ?array {
        try {
            return $this->workoutRepo->getExerciseProgress($userId, $exerciseId);
        } catch (\Exception $e) {
            throw new \Exception("Failed to get exercise progress: " . $e->getMessage());
        }
    }

    /**
     * Get all exercises progress (v_exercise_progress view)
     */
    public function getAllExercisesProgress(int $userId): array {
        try {
            return $this->workoutRepo->getUserExercisesProgress($userId);
        } catch (\Exception $e) {
            throw new \Exception("Failed to get exercises progress: " . $e->getMessage());
        }
    }

    /**
     * Get monthly stats
     */
    public function getMonthlyStats(int $userId, int $month, int $year): array {
        try {
            $sessions = $this->workoutRepo->getMonthlyWorkouts($userId, $month, $year);
            
            $stats = [
                'month' => $month,
                'year' => $year,
                'workouts_count' => count($sessions),
                'total_duration' => 0,
                'total_volume' => 0,
                'daily_stats' => [],
            ];

            foreach ($sessions as $session) {
                $stats['total_duration'] += $session['czas_trwania'] ?? 0;
                $stats['total_volume'] += $session['total_volume'] ?? 0;
            }

            return $stats;
        } catch (\Exception $e) {
            throw new \Exception("Failed to get monthly stats: " . $e->getMessage());
        }
    }

    /**
     * Get weekly stats
     */
    public function getWeeklyStats(int $userId, \DateTime $date): array {
        try {
            $startOfWeek = clone $date;
            $startOfWeek->modify('Monday this week');
            
            $sessions = $this->workoutRepo->getWorkoutsBetween(
                $userId,
                $startOfWeek,
                (clone $startOfWeek)->modify('+6 days')
            );

            $stats = [
                'week_start' => $startOfWeek->format('Y-m-d'),
                'workouts' => count($sessions),
                'data' => $sessions,
            ];

            return $stats;
        } catch (\Exception $e) {
            throw new \Exception("Failed to get weekly stats: " . $e->getMessage());
        }
    }

    /**
     * Get progress for specific exercise
     */
    public function getExerciseProgressTrend(int $userId, int $exerciseId, int $limit = 30): array {
        try {
            return $this->workoutRepo->getExerciseProgressTrend($userId, $exerciseId, $limit);
        } catch (\Exception $e) {
            throw new \Exception("Failed to get exercise trend: " . $e->getMessage());
        }
    }

    /**
     * Get max weight achieved
     */
    public function getMaxWeight(int $userId, int $exerciseId): ?float {
        try {
            return $this->workoutRepo->getMaxWeight($userId, $exerciseId);
        } catch (\Exception $e) {
            throw new \Exception("Failed to get max weight: " . $e->getMessage());
        }
    }

    /**
     * Get average reps
     */
    public function getAverageReps(int $userId, int $exerciseId): ?float {
        try {
            return $this->workoutRepo->getAverageReps($userId, $exerciseId);
        } catch (\Exception $e) {
            throw new \Exception("Failed to get average reps: " . $e->getMessage());
        }
    }

    /**
     * Get workouts summary
     */
    public function getWorkoutsSummary(int $userId): array {
        try {
            $stats = $this->getUserStats($userId);
            
            return [
                'total_workouts' => $stats['liczba_treningow'] ?? 0,
                'total_duration' => $stats['sredni_czas_treningu'] ?? 0,
                'last_workout' => $stats['ostatni_trening'] ?? null,
                'current_weight' => $stats['aktualna_waga'] ?? null,
                'min_weight' => $stats['minimalna_waga'] ?? null,
                'measurements_count' => $stats['liczba_pomiarow'] ?? 0,
            ];
        } catch (\Exception $e) {
            throw new \Exception("Failed to get workouts summary: " . $e->getMessage());
        }
    }
}
