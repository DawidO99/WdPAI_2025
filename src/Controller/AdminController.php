<?php

namespace App\Controller;

use App\Service\AuthService;
use App\Repository\UserRepository;
use App\Config\Database;

class AdminController extends BaseController {
    private AuthService $authService;
    private UserRepository $userRepository;

    public function __construct() {
        $this->authService = new AuthService();
        $this->userRepository = new UserRepository();
    }

    /**
     * Check if current user is admin and return result
     */
    private function checkAdminAccess(): bool {
        if (!$this->authService->isLoggedIn()) {
            $this->error('Unauthorized', 401);
            return false;
        }
        
        if (!$this->authService->isAdmin()) {
            $this->error('Forbidden - admin access required', 403);
            return false;
        }
        
        return true;
    }

    /**
     * GET /api/admin/users - Get all users
     */
    public function getUsers(): void {
        if (!$this->checkAdminAccess()) return;

        try {
            $db = Database::getInstance()->getConnection();
            $query = "SELECT id, username, email, imie, nazwisko, rola, created_at 
                      FROM users ORDER BY id ASC";
            $stmt = $db->query($query);
            $users = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            $this->success($users);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/admin/users/:id - Get user by ID
     */
    public function getUser(int $id): void {
        if (!$this->checkAdminAccess()) return;

        try {
            $user = $this->userRepository->getById($id);
            
            if (!$user) {
                $this->error('User not found', 404);
                return;
            }
            
            // Remove sensitive data
            unset($user['haslo']);
            
            $this->success($user);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/admin/users/:id - Update user
     */
    public function updateUser(int $id): void {
        if (!$this->checkAdminAccess()) return;

        $data = $this->getJsonBody();

        try {
            $user = $this->userRepository->getById($id);
            
            if (!$user) {
                $this->error('User not found', 404);
                return;
            }

            $db = Database::getInstance();
            
            $updates = [];
            $params = [':id' => $id];
            
            if (isset($data['email'])) {
                $updates[] = "email = :email";
                $params[':email'] = $data['email'];
            }
            if (isset($data['imie'])) {
                $updates[] = "imie = :imie";
                $params[':imie'] = $data['imie'];
            }
            if (isset($data['nazwisko'])) {
                $updates[] = "nazwisko = :nazwisko";
                $params[':nazwisko'] = $data['nazwisko'];
            }
            if (isset($data['rola']) && in_array($data['rola'], ['user', 'admin'])) {
                $updates[] = "rola = :rola";
                $params[':rola'] = $data['rola'];
            }
            
            if (empty($updates)) {
                $this->error('No valid fields to update', 400);
                return;
            }
            
            $query = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            
            $this->success(['message' => 'User updated']);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/admin/users/:id - Delete user
     */
    public function deleteUser(int $id): void {
        if (!$this->checkAdminAccess()) return;

        try {
            $user = $this->userRepository->getById($id);
            
            if (!$user) {
                $this->error('User not found', 404);
                return;
            }
            
            // Prevent deleting admin
            if ($user['rola'] === 'admin') {
                $this->error('Cannot delete admin user', 403);
                return;
            }
            
            // Prevent self-delete
            $currentUserId = $this->getCurrentUserId();
            if ($id === $currentUserId) {
                $this->error('Cannot delete yourself', 403);
                return;
            }

            $db = Database::getInstance();
            
            // Delete user - CASCADE will handle related data
            $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
            $stmt->execute([':id' => $id]);
            
            $this->success(['message' => 'User deleted']);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 500);
        }
    }

    /**
     * GET /api/admin/stats - Get system statistics
     */
    public function getSystemStats(): void {
        if (!$this->checkAdminAccess()) return;

        try {
            $db = Database::getInstance()->getConnection();
            
            // Total users
            $stmt = $db->query("SELECT COUNT(*) as count FROM users");
            $totalUsers = $stmt->fetch(\PDO::FETCH_ASSOC)['count'];
            
            // Total exercises
            $stmt = $db->query("SELECT COUNT(*) as count FROM exercises");
            $totalExercises = $stmt->fetch(\PDO::FETCH_ASSOC)['count'];
            
            // Total workouts
            $stmt = $db->query("SELECT COUNT(*) as count FROM workout_sessions");
            $totalWorkouts = $stmt->fetch(\PDO::FETCH_ASSOC)['count'];
            
            // Total training plans
            $stmt = $db->query("SELECT COUNT(*) as count FROM trainings");
            $totalPlans = $stmt->fetch(\PDO::FETCH_ASSOC)['count'];
            
            // Recent activity (last 10 workouts)
            $stmt = $db->query("
                SELECT 'workout' as type, u.username, 'zapisał trening' as description, ws.created_at
                FROM workout_sessions ws
                JOIN users u ON ws.user_id = u.id
                ORDER BY ws.created_at DESC
                LIMIT 10
            ");
            $recentActivity = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            
            $this->success([
                'total_users' => (int) $totalUsers,
                'total_exercises' => (int) $totalExercises,
                'total_workouts' => (int) $totalWorkouts,
                'total_plans' => (int) $totalPlans,
                'recent_activity' => $recentActivity
            ]);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 500);
        }
    }
}
