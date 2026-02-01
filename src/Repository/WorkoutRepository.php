<?php

namespace App\Repository;

class WorkoutRepository extends BaseRepository {
    protected $table = 'workout_sessions';

    /**
     * Create a new workout session
     */
    public function createSession(int $userId, ?int $trainingId, ?string $notes = null, ?int $duration = null): int {
        $data = [
            'user_id' => $userId,
            'training_id' => $trainingId,
            'notes' => $notes,
            'duration' => $duration,
            'date' => date('Y-m-d H:i:s'),
        ];

        return $this->insert($data);
    }

    /**
     * Get user's workout sessions with exercise count
     */
    public function getUserWorkouts(int $userId, int $limit = 50, int $offset = 0): array {
        $query = "
            SELECT 
                ws.id,
                ws.user_id,
                ws.training_id,
                ws.date,
                ws.duration,
                ws.notes,
                COUNT(we.id) as exercise_count,
                SUM(COALESCE(ws.fn_calculate_volume(we.series, we.weight, we.reps), 0)) as total_volume
            FROM {$this->table} ws
            LEFT JOIN workout_exercises we ON ws.id = we.session_id
            WHERE ws.user_id = :user_id
            GROUP BY ws.id
            ORDER BY ws.date DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get single workout session with all exercises
     */
    public function getSessionWithExercises(int $sessionId): ?array {
        $query = "
            SELECT 
                ws.id,
                ws.user_id,
                ws.training_id,
                ws.date,
                ws.duration,
                ws.notes,
                json_agg(
                    json_build_object(
                        'id', we.id,
                        'exercise_id', we.exercise_id,
                        'exercise_name', e.nazwa,
                        'series', we.series,
                        'weight', we.weight,
                        'reps', we.reps,
                        'volume', fn_calculate_volume(we.series, we.weight, we.reps)
                    ) ORDER BY we.id
                ) FILTER (WHERE we.id IS NOT NULL) as exercises
            FROM {$this->table} ws
            LEFT JOIN workout_exercises we ON ws.id = we.session_id
            LEFT JOIN exercises e ON we.exercise_id = e.id
            WHERE ws.id = :id
            GROUP BY ws.id
        ";

        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $sessionId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Add exercise to workout session
     */
    public function addExercise(int $sessionId, int $exerciseId, int $series, float $weight, int $reps): int {
        $query = "INSERT INTO workout_exercises (session_id, exercise_id, series, weight, reps) 
                  VALUES (:session_id, :exercise_id, :series, :weight, :reps)";

        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':session_id', $sessionId, \PDO::PARAM_INT);
        $stmt->bindValue(':exercise_id', $exerciseId, \PDO::PARAM_INT);
        $stmt->bindValue(':series', $series, \PDO::PARAM_INT);
        $stmt->bindValue(':weight', $weight);
        $stmt->bindValue(':reps', $reps, \PDO::PARAM_INT);
        $stmt->execute();

        return (int) $this->db->lastInsertId('workout_exercises_id_seq');
    }

    /**
     * Check if user owns workout session
     */
    public function userOwnsSession(int $sessionId, int $userId): bool {
        $query = "SELECT 1 FROM {$this->table} WHERE id = :id AND user_id = :user_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $sessionId, \PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * Get workout exercise details
     */
    public function getExercise(int $exerciseId): ?array {
        $query = "SELECT * FROM workout_exercises WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $exerciseId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Update workout exercise
     */
    public function updateExercise(int $exerciseId, int $series, float $weight, int $reps): bool {
        $query = "UPDATE workout_exercises SET series = :series, weight = :weight, reps = :reps WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $exerciseId, \PDO::PARAM_INT);
        $stmt->bindValue(':series', $series, \PDO::PARAM_INT);
        $stmt->bindValue(':weight', $weight);
        $stmt->bindValue(':reps', $reps, \PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Delete workout exercise
     */
    public function deleteExercise(int $exerciseId): bool {
        $query = "DELETE FROM workout_exercises WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $exerciseId, \PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Complete workout session (mark as finished)
     */
    public function completeSession(int $sessionId, int $duration): bool {
        $query = "UPDATE {$this->table} SET duration = :duration WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':duration', $duration, \PDO::PARAM_INT);
        $stmt->bindValue(':id', $sessionId, \PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Get user's stats from view
     */
    public function getUserStats(int $userId): ?array {
        $query = "SELECT * FROM v_user_stats WHERE user_id = :user_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }
}
