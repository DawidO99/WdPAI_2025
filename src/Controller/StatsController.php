<?php

namespace App\Controller;

use App\Service\WorkoutService;
use App\Repository\WorkoutRepository;

class StatsController extends BaseController {
    private $workoutService;
    private $workoutRepository;

    public function __construct() {
        $this->workoutService = new WorkoutService();
        $this->workoutRepository = new WorkoutRepository();
    }

    public function getUserStats() {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $stats = $this->workoutService->getUserStats($userId);
            
            // Map Polish names to English for frontend
            $mappedStats = [
                'total_workouts' => $stats['liczba_treningow'] ?? 0,
                'current_weight' => $stats['aktualna_waga'] ?? null,
                'last_workout' => $stats['ostatni_trening'] ?? null,
                'avg_workout_time' => $stats['sredni_czas_treningu'] ?? null,
                'total_volume' => $this->getTotalVolume($userId),
                'username' => $stats['username'] ?? '',
            ];
            
            $this->success($mappedStats);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }
    
    private function getTotalVolume(int $userId): float {
        try {
            $db = \App\Config\Database::getInstance();
            $query = "SELECT COALESCE(SUM(fn_calculate_volume(we.serie, we.ciezar, we.powtorzenia)), 0) as total
                      FROM workout_exercises we
                      JOIN workout_sessions ws ON we.session_id = ws.id
                      WHERE ws.user_id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            return (float) ($result['total'] ?? 0);
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getExerciseProgress($exerciseId) {
        $exerciseId = (int)$exerciseId;
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $query = "SELECT * FROM v_exercise_progress 
                      WHERE user_id = :user_id AND exercise_id = :exercise_id";

            $db = \App\Config\Database::getInstance();
            $stmt = $db->prepare($query);
            $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $stmt->bindValue(':exercise_id', $exerciseId, \PDO::PARAM_INT);
            $stmt->execute();

            $result = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$result) {
                return $this->error('No data', 404);
            }
            
            // Map to frontend expected names
            $mapped = [
                'exercise_name' => $result['cwiczenie'],
                'category' => $result['kategoria'],
                'max_weight' => $result['max_ciezar'],
                'avg_weight' => $result['sredni_ciezar'],
                'times_done' => $result['ile_razy_wykonano'],
                'last_performed' => $result['ostatnie_wykonanie'],
                'total_volume' => $result['calkowita_objetosc'],
            ];
            $this->success($mapped);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    public function getExercisesProgress() {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $query = "SELECT * FROM v_exercise_progress WHERE user_id = :user_id 
                      ORDER BY ile_razy_wykonano DESC";

            $db = \App\Config\Database::getInstance();
            $stmt = $db->prepare($query);
            $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $stmt->execute();

            $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            // Map to frontend expected names
            $mapped = array_map(function($r) {
                return [
                    'exercise_id' => $r['exercise_id'],
                    'exercise_name' => $r['cwiczenie'],
                    'category' => $r['kategoria'],
                    'max_weight' => $r['max_ciezar'],
                    'avg_weight' => $r['sredni_ciezar'],
                    'times_done' => $r['ile_razy_wykonano'],
                    'last_performed' => $r['ostatnie_wykonanie'],
                    'total_volume' => $r['calkowita_objetosc'],
                ];
            }, $results);
            
            $this->success($mapped);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    public function getMonthlyStats() {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $year = (int)($_GET['year'] ?? date('Y'));
            $month = (int)($_GET['month'] ?? date('m'));

            if ($month < 1 || $month > 12) {
                throw new \Exception("Month must be 1-12");
            }

            $query = "SELECT DATE(ws.data) as date, COUNT(DISTINCT ws.id) as workouts,
                        SUM(fn_calculate_volume(we.series, we.weight, we.reps)) as total_volume
                      FROM workout_sessions ws
                      LEFT JOIN workout_exercises we ON ws.id = we.session_id
                      WHERE ws.user_id = :user_id
                        AND EXTRACT(YEAR FROM ws.data) = :year
                        AND EXTRACT(MONTH FROM ws.data) = :month
                      GROUP BY DATE(ws.data) ORDER BY date DESC";

            $db = \App\Config\Database::getInstance();
            $stmt = $db->prepare($query);
            $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $stmt->bindValue(':year', $year, \PDO::PARAM_INT);
            $stmt->bindValue(':month', $month, \PDO::PARAM_INT);
            $stmt->execute();

            $this->success(['year' => $year, 'month' => $month, 'daily_stats' => $stmt->fetchAll(\PDO::FETCH_ASSOC)]);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    public function getVolumeTrend() {
        $userId = $this->getCurrentUserId();
        if (!$userId) {
            return $this->error('Unauthorized', 401);
        }

        try {
            $limit = min((int)($_GET['limit'] ?? 30), 100);

            $query = "SELECT ws.id, ws.date, COUNT(DISTINCT we.id) as exercises,
                        SUM(fn_calculate_volume(we.series, we.weight, we.reps)) as total_volume
                      FROM workout_sessions ws
                      LEFT JOIN workout_exercises we ON ws.id = we.session_id
                      WHERE ws.user_id = :user_id
                      GROUP BY ws.id, ws.date ORDER BY ws.date DESC LIMIT :limit";

            $db = \App\Config\Database::getInstance();
            $stmt = $db->prepare($query);
            $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->execute();

            $results = array_reverse($stmt->fetchAll(\PDO::FETCH_ASSOC));
            $this->success(['trend' => $results, 'count' => count($results)]);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }
}
