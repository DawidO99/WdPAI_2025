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
        ];

        return $this->insert($exerciseData);
    }
}
