<?php

namespace App\Repository;

class UserRepository extends BaseRepository {
    protected $table = 'users';

    /**
     * Get user by username
     */
    public function getByUsername(string $username) {
        return $this->getOne('username', $username);
    }

    /**
     * Get user by email
     */
    public function getByEmail(string $email) {
        return $this->getOne('email', $email);
    }

    /**
     * Get user by ID (override to exclude password)
     */
    public function getById(int $id) {
        $query = "SELECT id, username, email, imie, nazwisko, waga, wzrost, wiek, plec, cel, rola, motyw, created_at, updated_at FROM {$this->table} WHERE id = :id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }

    /**
     * Get all users (admin only) - exclude password
     */
    public function getAll(int $limit = null, int $offset = 0): array {
        $query = "SELECT id, username, email, imie, nazwisko, rola, created_at FROM {$this->table} ORDER BY id DESC";
        
        if ($limit) {
            $query .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->db->prepare($query);
        
        if ($limit) {
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Check if username exists
     */
    public function usernameExists(string $username): bool {
        return $this->getByUsername($username) !== false;
    }

    /**
     * Check if email exists
     */
    public function emailExists(string $email): bool {
        return $this->getByEmail($email) !== false;
    }

    /**
     * Create new user with hashed password
     */
    public function createUser(array $data): int {
        $userData = [
            'username' => $data['username'],
            'password' => $data['password'],
            'email' => $data['email'],
            'imie' => $data['imie'] ?? '',
            'nazwisko' => $data['nazwisko'] ?? '',
            'waga' => $data['waga'] ?? null,
            'wzrost' => $data['wzrost'] ?? null,
            'wiek' => $data['wiek'] ?? null,
            'plec' => $data['plec'] ?? null,
            'cel' => $data['cel'] ?? null,
            'rola' => $data['rola'] ?? 'user',
            'motyw' => $data['motyw'] ?? 'light',
        ];

        return $this->insert($userData);
    }

    /**
     * Update user theme
     */
    public function updateTheme(int $userId, string $theme): bool {
        return $this->update($userId, ['motyw' => $theme, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Update user profile
     */
    public function updateProfile(int $userId, array $data): bool {
        $updateData = [];
        
        // Allow only specific fields
        $allowedFields = ['imie', 'nazwisko', 'waga', 'wzrost', 'wiek', 'plec', 'cel'];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            return true;
        }

        $updateData['updated_at'] = date('Y-m-d H:i:s');
        return $this->update($userId, $updateData);
    }

    /**
     * Update user password
     */
    public function updatePassword(int $userId, string $hashedPassword): bool {
        return $this->update($userId, ['password' => $hashedPassword, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Change user role (admin only)
     */
    public function changeRole(int $userId, string $role): bool {
        if (!in_array($role, ['user', 'admin'])) {
            throw new \Exception("Invalid role: {$role}");
        }

        return $this->update($userId, ['rola' => $role, 'updated_at' => date('Y-m-d H:i:s')]);
    }
}
