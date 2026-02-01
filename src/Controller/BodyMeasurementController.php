<?php

namespace App\Controller;

use App\Service\BodyMeasurementService;

class BodyMeasurementController extends BaseController {
    private $service;

    public function __construct() {
        $this->service = new BodyMeasurementService();
    }

    /**
     * GET /api/measurements - Get all measurements
     */
    public function index() {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $measurements = $this->service->getUserMeasurements($userId);
            $this->success($measurements);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /api/measurements - Add new measurement
     */
    public function store() {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $data = $this->getJsonBody();
            
            if (!isset($data['waga'])) {
                return $this->error('Waga jest wymagana', 400);
            }

            $waga = (float)$data['waga'];
            $wzrost = isset($data['wzrost']) ? (int)$data['wzrost'] : null;
            $date = $data['data'] ?? null;

            $result = $this->service->addMeasurement($userId, $waga, $wzrost, $date);
            $this->success($result, 201);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/measurements/latest - Get latest measurement
     */
    public function latest() {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $latest = $this->service->getLatest($userId);
            $this->success($latest);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/measurements/stats - Get weight statistics
     */
    public function stats() {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $stats = $this->service->getStats($userId);
            $this->success($stats);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/measurements/chart - Get chart data
     */
    public function chart() {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $days = (int)($this->getQuery('days') ?? 90);
            $chartData = $this->service->getChartData($userId, $days);
            $this->success($chartData);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * DELETE /api/measurements/:id - Delete measurement
     */
    public function destroy($id) {
        $id = (int)$id;
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $deleted = $this->service->deleteMeasurement($id, $userId);
            if ($deleted) {
                $this->success(['message' => 'Usunięto']);
            } else {
                $this->error('Nie znaleziono pomiaru', 404);
            }
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * PUT /api/measurements/:id - Update measurement
     */
    public function update($id) {
        $id = (int)$id;
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $data = $this->getJsonBody();
            
            if (!isset($data['waga'])) {
                return $this->error('Waga jest wymagana', 400);
            }

            $waga = (float)$data['waga'];
            $wzrost = isset($data['wzrost']) ? (int)$data['wzrost'] : null;

            $updated = $this->service->updateMeasurement($id, $userId, $waga, $wzrost);
            if ($updated) {
                $this->success(['message' => 'Zaktualizowano']);
            } else {
                $this->error('Nie znaleziono pomiaru', 404);
            }
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }
}
