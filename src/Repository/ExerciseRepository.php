<?php

namespace App\Repository;

class ExerciseRepository extends BaseRepository {
    protected $table = 'exercises';

    /**
     * Get exercises by category
     */
    public function getByCategory(string $category): array {
        return $this->getBy('kategoria', $category);
    }

    /**
     * Get exercises by type (compound/isolation)
     */
    public function getByType(string $type): array {
        return $this->getBy('typ', $type);
    }

    /**
     * Search exercises by name
     */
    public function search(string $query): array {
        $q = "%{$query}%";
        $stmt = $this->executeQuery(
            "SELECT * FROM {$this->table} WHERE nazwa ILIKE :query OR opis ILIKE :query ORDER BY nazwa ASC",
            [':query' => $q]
        );
        return $stmt->fetchAll();
    }

    /**
     * Get all categories
     */
    public function getCategories(): array {
        $stmt = $this->executeQuery(
            "SELECT DISTINCT kategoria FROM {$this->table} ORDER BY kategoria ASC"
        );
        return array_column($stmt->fetchAll(), 'kategoria');
    }

    /**
     * Create exercise
     */
    public function createExercise(array $data): int {
        $exerciseData = [
            'nazwa' => $data['nazwa'],
            'opis' => $data['opis'] ?? null,
            'kategoria' => $data['kategoria'],
            'typ' => $data['typ'],
            'user_id' => $data['user_id'] ?? null,
        ];

        return $this->insert($exerciseData);
    }
    
    /**
     * Get exercises for user (global + personal)
     */
    public function getAllForUser(?int $userId, int $limit = null, int $offset = 0): array {
        if ($userId === null) {
            // Not logged in - only global
            return $this->getAll($limit, $offset);
        }
        
        // Get global exercises + user's personal exercises
        $query = "SELECT * FROM {$this->table} 
                  WHERE user_id IS NULL OR user_id = :user_id 
                  ORDER BY nazwa ASC";
        
        if ($limit) {
            $query .= " LIMIT :limit OFFSET :offset";
        }
        
        $params = [':user_id' => $userId];
        if ($limit) {
            $params[':limit'] = $limit;
            $params[':offset'] = $offset;
        }
        
        $stmt = $this->executeQuery($query, $params);
        return $stmt->fetchAll();
    }

    // ========================================
    // FAVORITES - Relacja N:N (user_exercises_favorites)
    // ========================================

    /**
     * Get user's favorite exercises
     */
    public function getUserFavorites(int $userId): array {
        $stmt = $this->executeQuery(
            "SELECT e.*, uef.created_at as favorited_at
             FROM exercises e
             JOIN user_exercises_favorites uef ON e.id = uef.exercise_id
             WHERE uef.user_id = :user_id
             ORDER BY uef.created_at DESC",
            [':user_id' => $userId]
        );
        return $stmt->fetchAll();
    }

    /**
     * Add exercise to user's favorites
     */
    public function addToFavorites(int $userId, int $exerciseId): bool {
        try {
            $this->executeQuery(
                "INSERT INTO user_exercises_favorites (user_id, exercise_id) 
                 VALUES (:user_id, :exercise_id)
                 ON CONFLICT (user_id, exercise_id) DO NOTHING",
                [':user_id' => $userId, ':exercise_id' => $exerciseId]
            );
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Remove exercise from user's favorites
     */
    public function removeFromFavorites(int $userId, int $exerciseId): bool {
        $stmt = $this->executeQuery(
            "DELETE FROM user_exercises_favorites 
             WHERE user_id = :user_id AND exercise_id = :exercise_id",
            [':user_id' => $userId, ':exercise_id' => $exerciseId]
        );
        return $stmt->rowCount() > 0;
    }

    /**
     * Check if exercise is in user's favorites
     */
    public function isFavorite(int $userId, int $exerciseId): bool {
        $stmt = $this->executeQuery(
            "SELECT 1 FROM user_exercises_favorites 
             WHERE user_id = :user_id AND exercise_id = :exercise_id",
            [':user_id' => $userId, ':exercise_id' => $exerciseId]
        );
        return $stmt->fetch() !== false;
    }

    /**
     * Get exercises with favorite status for user
     */
    public function getAllWithFavoriteStatus(int $userId, int $limit = 50, int $offset = 0): array {
        $stmt = $this->executeQuery(
            "SELECT e.*, 
                    CASE WHEN uef.id IS NOT NULL THEN true ELSE false END as is_favorite
             FROM exercises e
             LEFT JOIN user_exercises_favorites uef 
                    ON e.id = uef.exercise_id AND uef.user_id = :user_id
             ORDER BY e.kategoria, e.nazwa
             LIMIT :limit OFFSET :offset",
            [':user_id' => $userId, ':limit' => $limit, ':offset' => $offset]
        );
        return $stmt->fetchAll();
    }

    /**
     * Get favorite count for exercise
     */
    public function getFavoriteCount(int $exerciseId): int {
        $stmt = $this->executeQuery(
            "SELECT COUNT(*) as count FROM user_exercises_favorites WHERE exercise_id = :exercise_id",
            [':exercise_id' => $exerciseId]
        );
        $result = $stmt->fetch();
        return (int)($result['count'] ?? 0);
    }

    /**
     * Get user's favorite count
     */
    public function getUserFavoriteCount(int $userId): int {
        $stmt = $this->executeQuery(
            "SELECT COUNT(*) as count FROM user_exercises_favorites WHERE user_id = :user_id",
            [':user_id' => $userId]
        );
        $result = $stmt->fetch();
        return (int)($result['count'] ?? 0);
    }
}
