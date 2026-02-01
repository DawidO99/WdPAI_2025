<?php

namespace App\Repository;

use App\Config\Database;
use \PDO;

abstract class BaseRepository {
    protected $db;
    protected $table;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all records
     */
    public function getAll(int $limit = null, int $offset = 0): array {
        $query = "SELECT * FROM {$this->table} ORDER BY id DESC";
        
        if ($limit) {
            $query .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->db->prepare($query);
        
        if ($limit) {
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get by ID
     */
    public function getById(int $id) {
        $query = "SELECT * FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    /**
     * Get one record by condition
     */
    public function getOne(string $column, $value) {
        $query = "SELECT * FROM {$this->table} WHERE {$column} = :value";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':value', $value);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    /**
     * Get multiple records by condition
     */
    public function getBy(string $column, $value): array {
        $query = "SELECT * FROM {$this->table} WHERE {$column} = :value";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':value', $value);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    /**
     * Insert new record
     */
    public function insert(array $data): int {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_map(fn($k) => ":{$k}", array_keys($data)));
        
        $query = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $this->db->prepare($query);

        foreach ($data as $key => $value) {
            $type = $this->getPdoType($value);
            $stmt->bindValue(":{$key}", $value, $type);
        }

        $stmt->execute();
        return (int) $this->db->lastInsertId("{$this->table}_id_seq");
    }
    
    /**
     * Get PDO param type for value
     */
    protected function getPdoType($value): int {
        if (is_bool($value)) {
            return PDO::PARAM_BOOL;
        } elseif (is_int($value)) {
            return PDO::PARAM_INT;
        } elseif (is_null($value)) {
            return PDO::PARAM_NULL;
        }
        return PDO::PARAM_STR;
    }

    /**
     * Update record
     */
    public function update(int $id, array $data): bool {
        $set = implode(', ', array_map(fn($k) => "{$k} = :{$k}", array_keys($data)));
        $query = "UPDATE {$this->table} SET {$set} WHERE id = :id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        foreach ($data as $key => $value) {
            $stmt->bindValue(":{$key}", $value);
        }

        return $stmt->execute();
    }

    /**
     * Delete record
     */
    public function delete(int $id): bool {
        $query = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }

    /**
     * Count all records
     */
    public function count(): int {
        $query = "SELECT COUNT(*) as count FROM {$this->table}";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return (int) $stmt->fetch()['count'];
    }

    /**
     * Check if exists
     */
    public function exists(int $id): bool {
        return $this->getById($id) !== false;
    }

    /**
     * Execute raw query (for complex queries)
     */
    public function executeQuery(string $query, array $params = []): \PDOStatement {
        $stmt = $this->db->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        return $stmt;
    }
}
