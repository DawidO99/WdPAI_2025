<?php

namespace App\Service;

abstract class BaseService {
    protected $repository;

    public function __construct() {
        // Repository should be set in child classes
    }

    /**
     * Get all records
     */
    public function getAll(int $limit = null, int $offset = 0): array {
        return $this->repository->getAll($limit, $offset);
    }

    /**
     * Get by ID
     */
    public function getById(int $id) {
        return $this->repository->getById($id);
    }

    /**
     * Create new record
     */
    public function create(array $data) {
        $this->validate($data);
        return $this->repository->insert($data);
    }

    /**
     * Update record
     */
    public function update(int $id, array $data): bool {
        if (!$this->repository->exists($id)) {
            throw new \Exception("Record not found");
        }
        
        $this->validate($data);
        return $this->repository->update($id, $data);
    }

    /**
     * Delete record
     */
    public function delete(int $id): bool {
        if (!$this->repository->exists($id)) {
            throw new \Exception("Record not found");
        }
        
        return $this->repository->delete($id);
    }

    /**
     * Count all records
     */
    public function count(): int {
        return $this->repository->count();
    }

    /**
     * Validate data - implement in child classes
     */
    protected function validate(array $data): void {
        // Override in child services
    }
}
