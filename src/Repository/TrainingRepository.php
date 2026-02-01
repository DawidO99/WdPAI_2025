<?php

namespace App\Repository;

class TrainingRepository extends BaseRepository {
    protected $table = 'trainings';

    /**
     * Get trainings by user ID
     */
    public function getByUserId(int $userId, int $limit = null, int $offset = 0): array {
        $query = "SELECT * FROM {$this->table} WHERE user_id = :user_id ORDER BY created_at DESC";
        
        if ($limit) {
            $query .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        
        if ($limit) {
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get training with exercises (detailed view)
     */
    public function getWithExercises(int $trainingId): array {
        $stmt = $this->executeQuery(
            "SELECT t.*, json_agg(json_build_object(
                'id', te.id,
                'exercise_id', e.id,
                'exercise_name', e.nazwa,
                'category', e.kategoria,
                'type', e.typ,
                'order', te.kolejnosc,
                'default_series', te.series_domyslne,
                'default_weight', te.ciezar_domyslny,
                'default_reps', te.powtorzenia_domyslne
            )) as exercises
            FROM {$this->table} t
            LEFT JOIN training_exercises te ON t.id = te.training_id
            LEFT JOIN exercises e ON te.exercise_id = e.id
            WHERE t.id = :id
            GROUP BY t.id",
            [':id' => $trainingId]
        );
        
        return $stmt->fetch();
    }

    /**
     * Create training
     */
    public function createTraining(int $userId, array $data): int {
        $trainingData = [
            'user_id' => $userId,
            'nazwa' => $data['nazwa'],
            'opis' => $data['opis'] ?? null,
            'typ' => $data['typ'] ?? 'custom',
            'is_template' => $data['is_template'] ?? false,
        ];

        return $this->insert($trainingData);
    }

    /**
     * Add exercise to training
     */
    public function addExercise(int $trainingId, int $exerciseId, array $data): int {
        $exerciseData = [
            'training_id' => $trainingId,
            'exercise_id' => $exerciseId,
            'kolejnosc' => $data['kolejnosc'] ?? 0,
            'series_domyslne' => $data['series_domyslne'] ?? 3,
            'ciezar_domyslny' => $data['ciezar_domyslny'] ?? 0,
            'powtorzenia_domyslne' => $data['powtorzenia_domyslne'] ?? 8,
        ];

        $stmt = $this->db->prepare(
            "INSERT INTO training_exercises (training_id, exercise_id, kolejnosc, series_domyslne, ciezar_domyslny, powtorzenia_domyslne) 
             VALUES (:training_id, :exercise_id, :kolejnosc, :series_domyslne, :ciezar_domyslny, :powtorzenia_domyslne)"
        );

        foreach ($exerciseData as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }

        $stmt->execute();
        return (int) $this->db->lastInsertId('training_exercises_id_seq');
    }

    /**
     * Remove exercise from training
     */
    public function removeExercise(int $trainingExerciseId): bool {
        $stmt = $this->db->prepare("DELETE FROM training_exercises WHERE id = :id");
        $stmt->bindValue(':id', $trainingExerciseId, \PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Update exercise in training
     */
    public function updateExerciseInTraining(int $trainingExerciseId, array $data): bool {
        $allowedFields = ['series_domyslne', 'ciezar_domyslny', 'powtorzenia_domyslne', 'kolejnosc'];
        $updateData = [];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            return true;
        }

        $set = implode(', ', array_map(fn($k) => "{$k} = :{$k}", array_keys($updateData)));
        $stmt = $this->db->prepare("UPDATE training_exercises SET {$set} WHERE id = :id");
        $stmt->bindValue(':id', $trainingExerciseId, \PDO::PARAM_INT);

        foreach ($updateData as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }

        return $stmt->execute();
    }

    /**
     * Check if user owns training
     */
    public function userOwnsTraining(int $trainingId, int $userId): bool {
        $stmt = $this->executeQuery(
            "SELECT id FROM {$this->table} WHERE id = :id AND user_id = :user_id",
            [':id' => $trainingId, ':user_id' => $userId]
        );
        
        return $stmt->fetch() !== false;
    }
}
