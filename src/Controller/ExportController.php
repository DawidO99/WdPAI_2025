<?php

namespace App\Controller;

use App\Service\ExportService;
use App\Service\AuthService;
use App\Utils\SessionManager;

/**
 * Export Controller
 * Handles CSV and PDF exports
 */
class ExportController extends BaseController {
    private ExportService $exportService;
    private AuthService $authService;

    public function __construct() {
        SessionManager::init();
        $this->exportService = new ExportService();
        $this->authService = new AuthService();
    }

    /**
     * GET /api/export/csv - Export workouts to CSV
     */
    public function exportCSV(): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        try {
            $userId = $this->authService->getCurrentUserId();
            $type = $this->getQuery('type', 'all'); // all, workouts, trainings, measurements
            
            $csv = match($type) {
                'workouts' => $this->exportService->exportWorkoutsToCSV($userId),
                'trainings' => $this->exportService->exportTrainingsToCSV($userId),
                'measurements' => $this->exportService->exportMeasurementsToCSV($userId),
                default => $this->exportService->exportAllToCSV($userId),
            };

            $filename = "devlift_export_{$type}_" . date('Y-m-d') . ".csv";
            
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-cache, no-store, must-revalidate');
            
            // Add BOM for Excel compatibility with Polish chars
            echo "\xEF\xBB\xBF";
            echo $csv;
            exit;
            
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/export/pdf - Export data to PDF (HTML for printing)
     */
    public function exportPDF(): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        try {
            $userId = $this->authService->getCurrentUserId();
            $html = $this->exportService->generatePDFContent($userId);

            header('Content-Type: text/html; charset=utf-8');
            header('Content-Disposition: inline; filename="devlift_raport_' . date('Y-m-d') . '.html"');
            
            echo $html;
            exit;
            
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/export/types - Get available export types
     */
    public function getExportTypes(): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        $this->success([
            'types' => [
                ['id' => 'all', 'name' => 'Wszystkie dane', 'format' => 'CSV'],
                ['id' => 'workouts', 'name' => 'Historia treningów', 'format' => 'CSV'],
                ['id' => 'trainings', 'name' => 'Plany treningowe', 'format' => 'CSV'],
                ['id' => 'measurements', 'name' => 'Pomiary ciała', 'format' => 'CSV'],
                ['id' => 'pdf', 'name' => 'Raport PDF', 'format' => 'PDF/HTML'],
            ]
        ], 200);
    }
}
