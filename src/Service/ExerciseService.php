<?php

namespace App\Service;

use App\Repository\ExerciseRepository;

class ExerciseService extends BaseService {
    protected $repository;

    public function __construct() {
        $this->repository = new ExerciseRepository();
    }

    /**
     * Get all exercises for user (global + personal)
     */
    public function getAllForUser(?int $userId, int $limit = null, int $offset = 0): array {
        return $this->repository->getAllForUser($userId, $limit, $offset);
    }
    
    /**
     * Get all exercises (no filtering)
     */
    public function getAll(int $limit = null, int $offset = 0): array {
        return $this->repository->getAll($limit, $offset);
    }

    /**
     * Get exercise by ID
     */
    public function getById(int $id) {
        return $this->repository->getById($id);
    }

    /**
     * Get exercises by category
     */
    public function getByCategory(string $category): array {
        if (empty($category)) {
            return [];
        }
        return $this->repository->getByCategory($category);
    }

    /**
     * Get exercises by type
     */
    public function getByType(string $type): array {
        if (!in_array($type, ['compound', 'isolation'])) {
            throw new \Exception("Invalid exercise type");
        }
        return $this->repository->getByType($type);
    }

    /**
     * Search exercises
     */
    public function search(string $query): array {
        $query = trim($query);
        if (strlen($query) < 2) {
            throw new \Exception("Search query must be at least 2 characters");
        }
        
        return $this->repository->search($query);
    }

    /**
     * Get all categories
     */
    public function getCategories(): array {
        return $this->repository->getCategories();
    }

    /**
     * Create exercise
     */
    public function create(array $data): int {
        $this->validate($data);
        return $this->repository->createExercise($data);
    }

    /**
     * Update exercise
     */
    public function update(int $id, array $data): bool {
        if (!$this->repository->exists($id)) {
            throw new \Exception("Exercise not found");
        }

        $updateData = [];
        $allowedFields = ['nazwa', 'opis', 'kategoria', 'typ'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (!empty($updateData)) {
            $this->validate($updateData);
            return $this->repository->update($id, $updateData);
        }

        return true;
    }

    /**
     * Delete exercise
     */
    public function delete(int $id): bool {
        return $this->repository->delete($id);
    }

    /**
     * Validate exercise data
     */
    protected function validate(array $data): void {
        if (isset($data['nazwa'])) {
            $nazwa = trim($data['nazwa']);
            if (strlen($nazwa) < 2 || strlen($nazwa) > 100) {
                throw new \Exception("Exercise name must be between 2 and 100 characters");
            }
        }

        if (isset($data['kategoria'])) {
            if (strlen($data['kategoria']) < 2 || strlen($data['kategoria']) > 50) {
                throw new \Exception("Category must be between 2 and 50 characters");
            }
        }

        if (isset($data['typ'])) {
            if (!in_array($data['typ'], ['compound', 'isolation'])) {
                throw new \Exception("Invalid exercise type");
            }
        }
    }

    // ========================================
    // FAVORITES - Ulubione ćwiczenia
    // ========================================

    /**
     * Get user's favorite exercises
     */
    public function getUserFavorites(int $userId): array {
        return $this->repository->getUserFavorites($userId);
    }

    /**
     * Add exercise to favorites
     */
    public function addToFavorites(int $userId, int $exerciseId): bool {
        // Check if exercise exists
        if (!$this->repository->exists($exerciseId)) {
            throw new \Exception("Exercise not found");
        }
        return $this->repository->addToFavorites($userId, $exerciseId);
    }

    /**
     * Remove exercise from favorites
     */
    public function removeFromFavorites(int $userId, int $exerciseId): bool {
        return $this->repository->removeFromFavorites($userId, $exerciseId);
    }

    /**
     * Check if exercise is in user's favorites
     */
    public function isFavorite(int $userId, int $exerciseId): bool {
        return $this->repository->isFavorite($userId, $exerciseId);
    }

    /**
     * Get exercises with favorite status for user
     */
    public function getAllWithFavoriteStatus(int $userId, int $limit = 50, int $offset = 0): array {
        return $this->repository->getAllWithFavoriteStatus($userId, $limit, $offset);
    }

    /**
     * Get user's favorite count
     */
    public function getUserFavoriteCount(int $userId): int {
        return $this->repository->getUserFavoriteCount($userId);
    }
}
