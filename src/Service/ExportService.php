<?php

namespace App\Service;

use App\Repository\WorkoutRepository;
use App\Repository\TrainingRepository;
use App\Repository\BodyMeasurementRepository;

/**
 * Export Service
 * Generowanie eksportów CSV i PDF
 */
class ExportService {
    private WorkoutRepository $workoutRepo;
    private TrainingRepository $trainingRepo;
    private BodyMeasurementRepository $measurementRepo;

    public function __construct() {
        $this->workoutRepo = new WorkoutRepository();
        $this->trainingRepo = new TrainingRepository();
        $this->measurementRepo = new BodyMeasurementRepository();
    }

    /**
     * Export workouts to CSV
     */
    public function exportWorkoutsToCSV(int $userId): string {
        $workouts = $this->workoutRepo->getUserWorkouts($userId, 1000, 0);
        
        $csv = "Data,Trening,Czas (min),Notatka,Cwiczenia\n";
        
        foreach ($workouts as $workout) {
            $date = $workout['data'] ?? '';
            $trainingName = $workout['training_nazwa'] ?? 'Quick Workout';
            $duration = $workout['czas_trwania'] ?? 0;
            $note = str_replace(["\n", "\r", ","], [" ", " ", ";"], $workout['notatka'] ?? '');
            
            // Get exercises for this workout
            $exercises = $workout['exercises'] ?? [];
            $exerciseList = [];
            
            if (is_string($exercises)) {
                $exercises = json_decode($exercises, true) ?? [];
            }
            
            foreach ($exercises as $ex) {
                $exerciseList[] = sprintf(
                    "%s: %dx%d@%.1fkg",
                    $ex['nazwa'] ?? 'Ćwiczenie',
                    $ex['serie'] ?? 0,
                    $ex['powtorzenia'] ?? 0,
                    $ex['ciezar'] ?? 0
                );
            }
            
            $csv .= sprintf(
                '"%s","%s",%d,"%s","%s"' . "\n",
                $date,
                $trainingName,
                $duration,
                $note,
                implode('; ', $exerciseList)
            );
        }
        
        return $csv;
    }

    /**
     * Export trainings to CSV
     */
    public function exportTrainingsToCSV(int $userId): string {
        $trainings = $this->trainingRepo->getUserTrainings($userId);
        
        $csv = "Nazwa,Typ,Opis,Liczba cwiczen,Data utworzenia\n";
        
        foreach ($trainings as $training) {
            $name = str_replace(["\n", "\r", ","], [" ", " ", ";"], $training['nazwa'] ?? '');
            $type = $training['typ'] ?? 'custom';
            $desc = str_replace(["\n", "\r", ","], [" ", " ", ";"], $training['opis'] ?? '');
            $exerciseCount = $training['exercise_count'] ?? 0;
            $createdAt = $training['created_at'] ?? '';
            
            $csv .= sprintf(
                '"%s","%s","%s",%d,"%s"' . "\n",
                $name,
                $type,
                $desc,
                $exerciseCount,
                $createdAt
            );
        }
        
        return $csv;
    }

    /**
     * Export body measurements to CSV
     */
    public function exportMeasurementsToCSV(int $userId): string {
        $measurements = $this->measurementRepo->getUserMeasurements($userId, 1000, 0);
        
        $csv = "Data,Waga (kg),Wzrost (cm),BMI\n";
        
        foreach ($measurements as $m) {
            $date = $m['data'] ?? '';
            $weight = $m['waga'] ?? 0;
            $height = $m['wzrost'] ?? 0;
            
            // Calculate BMI
            $bmi = '';
            if ($weight > 0 && $height > 0) {
                $heightM = $height / 100;
                $bmi = round($weight / ($heightM * $heightM), 2);
            }
            
            $csv .= sprintf(
                '"%s",%.1f,%d,%s' . "\n",
                $date,
                $weight,
                $height,
                $bmi
            );
        }
        
        return $csv;
    }

    /**
     * Export all user data to CSV (combined)
     */
    public function exportAllToCSV(int $userId): string {
        $output = "=== DEVLIFT - EKSPORT DANYCH ===\n";
        $output .= "Data eksportu: " . date('Y-m-d H:i:s') . "\n\n";
        
        $output .= "=== TRENINGI ===\n";
        $output .= $this->exportTrainingsToCSV($userId);
        
        $output .= "\n=== SESJE TRENINGOWE ===\n";
        $output .= $this->exportWorkoutsToCSV($userId);
        
        $output .= "\n=== POMIARY CIALA ===\n";
        $output .= $this->exportMeasurementsToCSV($userId);
        
        return $output;
    }

    /**
     * Generate PDF content (HTML for PDF conversion)
     * Note: In production, use library like TCPDF or Dompdf
     */
    public function generatePDFContent(int $userId): string {
        $workouts = $this->workoutRepo->getUserWorkouts($userId, 100, 0);
        $trainings = $this->trainingRepo->getUserTrainings($userId);
        $measurements = $this->measurementRepo->getUserMeasurements($userId, 100, 0);
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>DevLift - Eksport danych</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { color: #333; border-bottom: 2px solid #4CAF50; }
        h2 { color: #4CAF50; margin-top: 30px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #4CAF50; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .header { text-align: center; margin-bottom: 30px; }
        .date { color: #666; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏋️ DevLift - Raport</h1>
        <p class="date">Wygenerowano: ' . date('d.m.Y H:i') . '</p>
    </div>';

        // Trainings section
        $html .= '<h2>📋 Twoje Treningi</h2>';
        if (count($trainings) > 0) {
            $html .= '<table>
                <tr><th>Nazwa</th><th>Typ</th><th>Ćwiczeń</th><th>Data utworzenia</th></tr>';
            foreach ($trainings as $t) {
                $html .= sprintf(
                    '<tr><td>%s</td><td>%s</td><td>%d</td><td>%s</td></tr>',
                    htmlspecialchars($t['nazwa'] ?? ''),
                    $t['typ'] ?? 'custom',
                    $t['exercise_count'] ?? 0,
                    substr($t['created_at'] ?? '', 0, 10)
                );
            }
            $html .= '</table>';
        } else {
            $html .= '<p>Brak treningów</p>';
        }

        // Workouts section
        $html .= '<h2>🏃 Historia Treningów</h2>';
        if (count($workouts) > 0) {
            $html .= '<table>
                <tr><th>Data</th><th>Trening</th><th>Czas</th><th>Notatka</th></tr>';
            foreach (array_slice($workouts, 0, 20) as $w) {
                $html .= sprintf(
                    '<tr><td>%s</td><td>%s</td><td>%d min</td><td>%s</td></tr>',
                    substr($w['data'] ?? '', 0, 10),
                    htmlspecialchars($w['training_nazwa'] ?? 'Quick Workout'),
                    $w['czas_trwania'] ?? 0,
                    htmlspecialchars(substr($w['notatka'] ?? '', 0, 50))
                );
            }
            $html .= '</table>';
        } else {
            $html .= '<p>Brak zapisanych treningów</p>';
        }

        // Measurements section
        $html .= '<h2>⚖️ Pomiary Ciała</h2>';
        if (count($measurements) > 0) {
            $html .= '<table>
                <tr><th>Data</th><th>Waga (kg)</th><th>Wzrost (cm)</th><th>BMI</th></tr>';
            foreach (array_slice($measurements, 0, 20) as $m) {
                $bmi = '';
                if (($m['waga'] ?? 0) > 0 && ($m['wzrost'] ?? 0) > 0) {
                    $heightM = $m['wzrost'] / 100;
                    $bmi = round($m['waga'] / ($heightM * $heightM), 1);
                }
                $html .= sprintf(
                    '<tr><td>%s</td><td>%.1f</td><td>%d</td><td>%s</td></tr>',
                    substr($m['data'] ?? '', 0, 10),
                    $m['waga'] ?? 0,
                    $m['wzrost'] ?? 0,
                    $bmi
                );
            }
            $html .= '</table>';
        } else {
            $html .= '<p>Brak pomiarów</p>';
        }

        $html .= '
    <div style="margin-top: 50px; text-align: center; color: #888; font-size: 12px;">
        <p>DevLift - Commit Your Workout. Refactor Your Body.</p>
    </div>
</body>
</html>';

        return $html;
    }
}
