<?php

namespace App\Repository;

class WorkoutRepository extends BaseRepository {
    protected $table = 'workout_sessions';

    /**
     * Create a new workout session
     */
    public function createSession(int $userId, ?int $trainingId, ?string $notatka = null, ?int $czas_trwania = null, ?string $date = null): int {
        $data = [
            'user_id' => $userId,
            'training_id' => $trainingId,
            'notatka' => $notatka,
            'czas_trwania' => $czas_trwania,
            'data' => $date ?? date('Y-m-d H:i:s'),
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
                t.nazwa as training_name,
                ws.data as start_time,
                ws.czas_trwania as duration_minutes,
                ws.notatka as notes,
                COUNT(we.id) as exercise_count,
                SUM(COALESCE(fn_calculate_volume(we.serie, we.ciezar, we.powtorzenia), 0)) as total_volume
            FROM {$this->table} ws
            LEFT JOIN trainings t ON ws.training_id = t.id
            LEFT JOIN workout_exercises we ON ws.id = we.session_id
            WHERE ws.user_id = :user_id
            GROUP BY ws.id, t.nazwa
            ORDER BY ws.data DESC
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
                ws.data as start_time,
                ws.czas_trwania as duration_minutes,
                ws.notatka as notes,
                json_agg(
                    json_build_object(
                        'id', we.id,
                        'exercise_id', we.exercise_id,
                        'exercise_name', e.nazwa,
                        'series', we.serie,
                        'weight', we.ciezar,
                        'reps', we.powtorzenia,
                        'kolejnosc', we.kolejnosc,
                        'volume', fn_calculate_volume(we.serie, we.ciezar, we.powtorzenia)
                    ) ORDER BY we.kolejnosc, we.id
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

        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($result && isset($result['exercises']) && is_string($result['exercises'])) {
            $result['exercises'] = json_decode($result['exercises'], true) ?: [];
        }
        return $result ?: null;
    }

    /**
     * Add exercise to workout session
     */
    public function addExercise(int $sessionId, int $exerciseId, int $series, float $weight, int $reps): int {
        $query = "INSERT INTO workout_exercises (session_id, exercise_id, serie, ciezar, powtorzenia) 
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
    public function updateExercise(int $exerciseId, int $series, float $weight, int $reps, ?int $kolejnosc = null): bool {
        $query = "UPDATE workout_exercises SET serie = :series, ciezar = :weight, powtorzenia = :reps";
        if ($kolejnosc !== null) {
            $query .= ", kolejnosc = :kolejnosc";
        }
        $query .= " WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $exerciseId, \PDO::PARAM_INT);
        $stmt->bindValue(':series', $series, \PDO::PARAM_INT);
        $stmt->bindValue(':weight', $weight);
        $stmt->bindValue(':reps', $reps, \PDO::PARAM_INT);
        if ($kolejnosc !== null) {
            $stmt->bindValue(':kolejnosc', $kolejnosc, \PDO::PARAM_INT);
        }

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
        $query = "UPDATE {$this->table} SET czas_trwania = :duration WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':duration', $duration, \PDO::PARAM_INT);
        $stmt->bindValue(':id', $sessionId, \PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * Update workout session (date, duration, notes)
     */
    public function updateSession(int $sessionId, ?string $date, ?int $duration, ?string $notes): bool {
        $setParts = [];
        $params = ['id' => $sessionId];

        if ($date !== null) {
            $setParts[] = "data = :date";
            $params['date'] = $date;
        }
        if ($duration !== null) {
            $setParts[] = "czas_trwania = :duration";
            $params['duration'] = $duration;
        }
        if ($notes !== null) {
            $setParts[] = "notatka = :notes";
            $params['notes'] = $notes;
        }

        if (empty($setParts)) {
            return true; // Nothing to update
        }

        $query = "UPDATE {$this->table} SET " . implode(', ', $setParts) . " WHERE id = :id";
        $stmt = $this->db->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }

        return $stmt->execute();
    }

    /**
     * Get user's stats from view
     */
    public function getUserStats(int $userId): ?array {
        $query = "SELECT * FROM v_user_stats WHERE id = :user_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get exercise progress from view
     */
    public function getExerciseProgress(int $userId, int $exerciseId): ?array {
        $query = "SELECT * FROM v_exercise_progress WHERE id = :user_id AND exercise_id = :exercise_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':exercise_id', $exerciseId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get all user's exercises progress
     */
    public function getUserExercisesProgress(int $userId): array {
        $query = "SELECT * FROM v_exercise_progress WHERE id = :user_id ORDER BY cwiczenie";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get monthly workouts
     */
    public function getMonthlyWorkouts(int $userId, int $month, int $year): array {
        $query = "SELECT ws.*, 
                    SUM(fn_calculate_volume(we.series, we.weight, we.reps)) as total_volume
                  FROM {$this->table} ws
                  LEFT JOIN workout_exercises we ON ws.id = we.session_id
                  WHERE ws.user_id = :user_id 
                    AND EXTRACT(MONTH FROM ws.date) = :month
                    AND EXTRACT(YEAR FROM ws.date) = :year
                  GROUP BY ws.id
                  ORDER BY ws.date DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':month', $month, \PDO::PARAM_INT);
        $stmt->bindValue(':year', $year, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get workouts between dates
     */
    public function getWorkoutsBetween(int $userId, \DateTime $start, \DateTime $end): array {
        $query = "SELECT * FROM {$this->table} 
                  WHERE user_id = :user_id 
                    AND date >= :start_date 
                    AND date <= :end_date
                  ORDER BY date DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':start_date', $start->format('Y-m-d'));
        $stmt->bindValue(':end_date', $end->format('Y-m-d'));
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get exercise progress trend (history)
     */
    public function getExerciseProgressTrend(int $userId, int $exerciseId, int $limit = 30): array {
        $query = "SELECT we.*, ws.date, e.nazwa as exercise_name
                  FROM workout_exercises we
                  JOIN workout_sessions ws ON we.session_id = ws.id
                  JOIN exercises e ON we.exercise_id = e.id
                  WHERE ws.user_id = :user_id AND we.exercise_id = :exercise_id
                  ORDER BY ws.date DESC
                  LIMIT :limit";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':exercise_id', $exerciseId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get max weight for exercise
     */
    public function getMaxWeight(int $userId, int $exerciseId): ?float {
        $query = "SELECT MAX(we.weight) as max_weight
                  FROM workout_exercises we
                  JOIN workout_sessions ws ON we.session_id = ws.id
                  WHERE ws.user_id = :user_id AND we.exercise_id = :exercise_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':exercise_id', $exerciseId, \PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $result ? (float)$result['max_weight'] : null;
    }

    /**
     * Get average reps for exercise
     */
    public function getAverageReps(int $userId, int $exerciseId): ?float {
        $query = "SELECT AVG(we.reps) as avg_reps
                  FROM workout_exercises we
                  JOIN workout_sessions ws ON we.session_id = ws.id
                  WHERE ws.user_id = :user_id AND we.exercise_id = :exercise_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':exercise_id', $exerciseId, \PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $result ? (float)$result['avg_reps'] : null;
    }
}
