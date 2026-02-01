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
            $this->success($stats);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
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
            $this->success($result);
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
                      ORDER BY times_performed DESC";

            $db = \App\Config\Database::getInstance();
            $stmt = $db->prepare($query);
            $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $stmt->execute();

            $results = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            $this->success(['exercises' => $results, 'count' => count($results)]);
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

            $query = "SELECT DATE(ws.date) as date, COUNT(DISTINCT ws.id) as workouts,
                        SUM(fn_calculate_volume(we.series, we.weight, we.reps)) as total_volume
                      FROM workout_sessions ws
                      LEFT JOIN workout_exercises we ON ws.id = we.session_id
                      WHERE ws.user_id = :user_id
                        AND EXTRACT(YEAR FROM ws.date) = :year
                        AND EXTRACT(MONTH FROM ws.date) = :month
                      GROUP BY DATE(ws.date) ORDER BY date DESC";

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
