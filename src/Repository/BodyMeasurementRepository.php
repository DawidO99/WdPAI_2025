<?php

namespace App\Repository;

class BodyMeasurementRepository extends BaseRepository {
    protected $table = 'body_measurements';

    /**
     * Get user's measurements ordered by date
     */
    public function getUserMeasurements(int $userId, int $limit = 100, int $offset = 0): array {
        $query = "SELECT * FROM {$this->table} 
                  WHERE user_id = :user_id 
                  ORDER BY data DESC 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get latest measurement for user
     */
    public function getLatest(int $userId): ?array {
        $query = "SELECT * FROM {$this->table} 
                  WHERE user_id = :user_id 
                  ORDER BY data DESC 
                  LIMIT 1";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Add new measurement
     */
    public function addMeasurement(int $userId, float $waga, ?int $wzrost = null, ?string $date = null): int {
        $data = [
            'user_id' => $userId,
            'waga' => $waga,
            'data' => $date ?? date('Y-m-d H:i:s'),
        ];

        if ($wzrost !== null) {
            $data['wzrost'] = $wzrost;
        }

        return $this->insert($data);
    }

    /**
     * Get measurements for date range (for charts)
     */
    public function getMeasurementsInRange(int $userId, string $startDate, string $endDate): array {
        $query = "SELECT * FROM {$this->table} 
                  WHERE user_id = :user_id 
                    AND data >= :start_date 
                    AND data <= :end_date 
                  ORDER BY data ASC";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':start_date', $startDate);
        $stmt->bindValue(':end_date', $endDate);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Get weight statistics
     */
    public function getWeightStats(int $userId): ?array {
        $query = "SELECT 
                    COUNT(*) as total_measurements,
                    MIN(waga) as min_weight,
                    MAX(waga) as max_weight,
                    AVG(waga) as avg_weight,
                    (SELECT waga FROM {$this->table} WHERE user_id = :user_id ORDER BY data DESC LIMIT 1) as current_weight,
                    (SELECT waga FROM {$this->table} WHERE user_id = :user_id ORDER BY data ASC LIMIT 1) as first_weight
                  FROM {$this->table} 
                  WHERE user_id = :user_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get last N measurements for chart
     */
    public function getLastMeasurements(int $userId, int $count = 30): array {
        $query = "SELECT data, waga, wzrost FROM {$this->table} 
                  WHERE user_id = :user_id 
                  ORDER BY data DESC 
                  LIMIT :count";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':count', $count, \PDO::PARAM_INT);
        $stmt->execute();

        // Return in chronological order for charts
        return array_reverse($stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    /**
     * Delete measurement
     */
    public function deleteMeasurement(int $id, int $userId): bool {
        $query = "DELETE FROM {$this->table} WHERE id = :id AND user_id = :user_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        
        return $stmt->execute() && $stmt->rowCount() > 0;
    }

    /**
     * Update measurement
     */
    public function updateMeasurement(int $id, int $userId, float $waga, ?int $wzrost = null): bool {
        $query = "UPDATE {$this->table} SET waga = :waga";
        
        if ($wzrost !== null) {
            $query .= ", wzrost = :wzrost";
        }
        
        $query .= " WHERE id = :id AND user_id = :user_id";
        
        $stmt = $this->db->prepare($query);
        $stmt->bindValue(':waga', $waga);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        
        if ($wzrost !== null) {
            $stmt->bindValue(':wzrost', $wzrost, \PDO::PARAM_INT);
        }
        
        return $stmt->execute();
    }
}
