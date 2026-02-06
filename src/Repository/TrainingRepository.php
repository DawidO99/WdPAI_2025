<?php

namespace App\Repository;

class TrainingRepository extends BaseRepository {
    protected $table = 'trainings';

    /**
     * Get trainings by user ID
     */
    public function getByUserId(int $userId, int $limit = null, int $offset = 0): array {
        $query = "SELECT t.*, COUNT(te.id) as exercise_count 
                  FROM {$this->table} t
                  LEFT JOIN training_exercises te ON t.id = te.training_id
                  WHERE t.user_id = :user_id OR t.is_template = true
                  GROUP BY t.id
                  ORDER BY t.is_template DESC, t.created_at DESC";
        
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
            "SELECT t.*, (
                SELECT json_agg(exercise_data ORDER BY exercise_data->>'order')
                FROM (
                    SELECT json_build_object(
                        'id', te.id,
                        'exercise_id', e.id,
                        'exercise_name', e.nazwa,
                        'category', e.kategoria,
                        'type', e.typ,
                        'order', te.kolejnosc,
                        'default_series', te.series_domyslne,
                        'default_weight', te.ciezar_domyslny,
                        'default_reps', te.powtorzenia_domyslne
                    ) as exercise_data
                    FROM training_exercises te
                    JOIN exercises e ON te.exercise_id = e.id
                    WHERE te.training_id = t.id
                    ORDER BY te.kolejnosc ASC
                ) sub
            ) as exercises
            FROM {$this->table} t
            WHERE t.id = :id",
            [':id' => $trainingId]
        );
        
        $result = $stmt->fetch();
        
        // Decode JSON exercises
        if ($result && isset($result['exercises'])) {
            $decoded = json_decode($result['exercises'], true);
            // json_agg returns [null] when there are no exercises
            $result['exercises'] = ($decoded && !($decoded[0] === null)) ? $decoded : [];
        }
        
        return $result;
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

    /**
     * Create commit for training change
     */
    public function createCommit(\App\Model\TrainingCommit $commit): int {
        $stmt = $this->db->prepare(
            "INSERT INTO training_commits (user_id, training_id, typ_zmian, opis, stara_wartosc, nowa_wartosc) 
             VALUES (:user_id, :training_id, :typ_zmian, :opis, :stara_wartosc, :nowa_wartosc)"
        );

        $stmt->bindValue(':user_id', $commit->getUserId(), \PDO::PARAM_INT);
        $stmt->bindValue(':training_id', $commit->getTrainingId(), \PDO::PARAM_INT);
        $stmt->bindValue(':typ_zmian', $commit->getTypZmian());
        $stmt->bindValue(':opis', $commit->getOpis());
        $stmt->bindValue(':stara_wartosc', $commit->getStaraWartosc());
        $stmt->bindValue(':nowa_wartosc', $commit->getNowaWartosc());

        $stmt->execute();
        return (int) $this->db->lastInsertId('training_commits_id_seq');
    }

    /**
     * Get commits for training
     */
    public function getCommits(int $trainingId, int $limit = 50): array {
        $query = "SELECT * FROM training_commits WHERE training_id = :training_id ORDER BY created_at DESC LIMIT :limit";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':training_id', $trainingId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get user's commits
     */
    public function getUserCommits(int $userId, int $limit = 100): array {
        $query = "SELECT tc.*, t.nazwa as training_name 
                  FROM training_commits tc
                  JOIN trainings t ON tc.training_id = t.id
                  WHERE tc.user_id = :user_id 
                  ORDER BY tc.created_at DESC 
                  LIMIT :limit";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get single commit
     */
    public function getCommit(int $commitId): ?array {
        $query = "SELECT tc.*, t.nazwa as training_name, u.username
                  FROM training_commits tc
                  JOIN trainings t ON tc.training_id = t.id
                  JOIN users u ON tc.user_id = u.id
                  WHERE tc.id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $commitId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }
}
