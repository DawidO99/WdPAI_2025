<?php

namespace App\Service;

use App\Repository\BodyMeasurementRepository;

class BodyMeasurementService extends BaseService {
    protected $repository;

    public function __construct() {
        $this->repository = new BodyMeasurementRepository();
    }

    /**
     * Get user's measurements
     */
    public function getUserMeasurements(int $userId, int $limit = 100): array {
        return $this->repository->getUserMeasurements($userId, $limit);
    }

    /**
     * Get latest measurement
     */
    public function getLatest(int $userId): ?array {
        return $this->repository->getLatest($userId);
    }

    /**
     * Add new measurement with validation
     */
    public function addMeasurement(int $userId, float $waga, ?int $wzrost = null, ?string $date = null): array {
        // Validate weight
        if ($waga <= 0 || $waga > 500) {
            throw new \Exception("Waga musi być między 0 a 500 kg");
        }

        // Validate height
        if ($wzrost !== null && ($wzrost < 50 || $wzrost > 300)) {
            throw new \Exception("Wzrost musi być między 50 a 300 cm");
        }

        $id = $this->repository->addMeasurement($userId, $waga, $wzrost, $date);

        $bmi = null;
        if ($wzrost) {
            $bmi = $this->calculateBMI($waga, $wzrost);
        }

        return [
            'id' => $id,
            'waga' => $waga,
            'wzrost' => $wzrost,
            'bmi' => $bmi,
            'bmi_category' => $bmi ? $this->getBMICategory($bmi) : null,
        ];
    }

    /**
     * Calculate BMI
     */
    public function calculateBMI(float $waga, int $wzrost): float {
        $wzrostM = $wzrost / 100; // cm to m
        return round($waga / ($wzrostM * $wzrostM), 1);
    }

    /**
     * Get BMI category
     */
    public function getBMICategory(float $bmi): array {
        if ($bmi < 18.5) {
            return ['category' => 'underweight', 'label' => 'Niedowaga', 'color' => '#3498db'];
        } elseif ($bmi < 25) {
            return ['category' => 'normal', 'label' => 'Norma', 'color' => '#2ecc71'];
        } elseif ($bmi < 30) {
            return ['category' => 'overweight', 'label' => 'Nadwaga', 'color' => '#f39c12'];
        } else {
            return ['category' => 'obese', 'label' => 'Otyłość', 'color' => '#e74c3c'];
        }
    }

    /**
     * Get weight statistics with BMI
     */
    public function getStats(int $userId): array {
        $stats = $this->repository->getWeightStats($userId);
        $latest = $this->repository->getLatest($userId);

        $result = [
            'total_measurements' => (int)($stats['total_measurements'] ?? 0),
            'current_weight' => $stats['current_weight'] ? (float)$stats['current_weight'] : null,
            'min_weight' => $stats['min_weight'] ? (float)$stats['min_weight'] : null,
            'max_weight' => $stats['max_weight'] ? (float)$stats['max_weight'] : null,
            'avg_weight' => $stats['avg_weight'] ? round((float)$stats['avg_weight'], 1) : null,
            'first_weight' => $stats['first_weight'] ? (float)$stats['first_weight'] : null,
            'weight_change' => null,
            'bmi' => null,
            'bmi_category' => null,
        ];

        // Calculate weight change
        if ($result['current_weight'] && $result['first_weight']) {
            $result['weight_change'] = round($result['current_weight'] - $result['first_weight'], 1);
        }

        // Calculate BMI if we have height
        if ($latest && $latest['wzrost'] && $result['current_weight']) {
            $result['bmi'] = $this->calculateBMI($result['current_weight'], (int)$latest['wzrost']);
            $result['bmi_category'] = $this->getBMICategory($result['bmi']);
        }

        return $result;
    }

    /**
     * Get chart data
     */
    public function getChartData(int $userId, int $days = 90): array {
        $measurements = $this->repository->getLastMeasurements($userId, $days);

        $labels = [];
        $weights = [];
        $bmis = [];

        foreach ($measurements as $m) {
            $labels[] = date('d.m', strtotime($m['data']));
            $weights[] = (float)$m['waga'];
            
            if ($m['wzrost']) {
                $bmis[] = $this->calculateBMI((float)$m['waga'], (int)$m['wzrost']);
            } else {
                $bmis[] = null;
            }
        }

        return [
            'labels' => $labels,
            'weights' => $weights,
            'bmis' => $bmis,
        ];
    }

    /**
     * Delete measurement
     */
    public function deleteMeasurement(int $id, int $userId): bool {
        return $this->repository->deleteMeasurement($id, $userId);
    }

    /**
     * Update measurement
     */
    public function updateMeasurement(int $id, int $userId, float $waga, ?int $wzrost = null): bool {
        if ($waga <= 0 || $waga > 500) {
            throw new \Exception("Waga musi być między 0 a 500 kg");
        }

        if ($wzrost !== null && ($wzrost < 50 || $wzrost > 300)) {
            throw new \Exception("Wzrost musi być między 50 a 300 cm");
        }

        return $this->repository->updateMeasurement($id, $userId, $waga, $wzrost);
    }
}
