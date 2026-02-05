<?php

namespace App\Controller;

use App\Service\AuthService;
use App\Utils\SessionManager;

class AuthController extends BaseController {
    private $authService;

    public function __construct() {
        SessionManager::init();
        $this->authService = new AuthService();
    }

    /**
     * POST /api/auth/register
     */
    public function register(): void {
        $this->requireGuest();
        
        if ($this->getMethod() !== 'POST') {
            $this->error("Method not allowed", 405);
        }

        $data = $this->getJsonBody();

        // Validate required fields
        $required = ['username', 'email', 'password'];
        $errors = [];
        
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $errors[$field] = "Required";
            }
        }

        if (!empty($errors)) {
            $this->error("Validation failed", 400, $errors);
        }

        // Sanitize and validate input
        $username = $this->sanitizeString($data['username'], 50);
        $email = $this->sanitizeEmail($data['email']);
        $password = $data['password']; // Don't sanitize password - user's choice

        if (!$this->validateEmail($email)) {
            $this->error("Invalid email format", 400, ['email' => 'Invalid format']);
        }

        if (!$this->validateLength($username, 3, 50)) {
            $this->error("Username must be 3-50 characters", 400, ['username' => 'Invalid length']);
        }

        if (!$this->validatePasswordStrength($password)) {
            $this->error("Password must have 8+ chars, uppercase, lowercase, digit, special char", 400, 
                ['password' => 'Weak password']);
        }

        try {
            $result = $this->authService->register(
                $username,
                $email,
                $password,
                [
                    'imie' => $this->sanitizeString($data['imie'] ?? '', 100),
                    'nazwisko' => $this->sanitizeString($data['nazwisko'] ?? '', 100),
                    'waga' => isset($data['waga']) ? (float)$data['waga'] : null,
                    'wzrost' => isset($data['wzrost']) ? (int)$data['wzrost'] : null,
                    'wiek' => isset($data['wiek']) ? (int)$data['wiek'] : null,
                    'plec' => isset($data['plec']) ? $this->sanitizeString($data['plec'], 1) : null,
                    'cel' => $this->sanitizeString($data['cel'] ?? '', 255),
                ]
            );

            $this->success($result, 201);
        } catch (\Exception $e) {
            \App\Utils\Security::logSecurityEvent('registration_error', $e->getMessage(), 'error');
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /api/auth/login
     */
    public function login(): void {
        $this->requireGuest();
        
        if ($this->getMethod() !== 'POST') {
            $this->error("Method not allowed", 405);
        }

        $data = $this->getJsonBody();
        $errors = [];

        if (!isset($data['username']) || empty($data['username'])) {
            $errors['username'] = "Required";
        }

        if (!isset($data['password']) || empty($data['password'])) {
            $errors['password'] = "Required";
        }

        if (!empty($errors)) {
            $this->error("Validation failed", 400, $errors);
        }

        // Sanitize input
        $username = $this->sanitizeString($data['username'], 50);
        $password = $data['password']; // Don't sanitize password

        try {
            $user = $this->authService->login($username, $password);
            
            \App\Utils\Security::logSecurityEvent('login_success', "User: {$username}", 'info');
            $this->success($user, 200);
        } catch (\Exception $e) {
            \App\Utils\Security::logSecurityEvent('login_failed', "User: {$username}", 'warning');
            // Generic error message - don't reveal if user exists
            $this->error("Invalid credentials", 401);
        }
    }

    /**
     * POST /api/auth/logout
     */
    public function logout(): void {
        // Only POST
        if ($this->getMethod() !== 'POST') {
            $this->error("Method not allowed", 405);
        }

        $this->authService->logout();
        $this->success(['message' => 'Logged out successfully'], 200);
    }

    /**
     * GET /api/auth/me - Get current user info
     */
    public function me(): void {
        // Only GET
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        $user = $this->authService->getCurrentUser();

        if (!$user) {
            $this->error("User not found", 404);
        }

        $this->success($user, 200);
    }

    /**
     * GET /dashboard - Dashboard view (temporary)
     */
    public function dashboard(): void {
        if (!$this->authService->isLoggedIn()) {
            $this->redirect('/login');
        }

        $user = $this->authService->getCurrentUser();
        $this->render('dashboard', ['user' => $user]);
    }

    /**
     * GET /login - Login view
     */
    public function showLoginForm(): void {
        $this->render('login');
    }

    /**
     * GET /register - Register view
     */
    public function showRegisterForm(): void {
        $this->render('register');
    }

    /**
     * GET /api/auth/session - Get session status
     */
    public function sessionStatus(): void {
        if ($this->getMethod() !== 'GET') {
            $this->error("Method not allowed", 405);
        }

        $isLoggedIn = $this->authService->isLoggedIn();
        
        if (!$isLoggedIn) {
            $this->success([
                'authenticated' => false,
                'session_valid' => false,
            ]);
            return;
        }

        $sessionInfo = SessionManager::getSessionInfo();
        
        $this->success([
            'authenticated' => true,
            'session_valid' => $sessionInfo['is_valid'],
            'user_id' => $sessionInfo['user_id'],
            'username' => $sessionInfo['username'],
            'rola' => $sessionInfo['rola'],
            'remaining_time' => $sessionInfo['remaining_time'],
            'last_activity' => $sessionInfo['last_activity'],
        ]);
    }

    /**
     * POST /api/auth/refresh - Refresh session (keep alive)
     */
    public function refreshSession(): void {
        if ($this->getMethod() !== 'POST') {
            $this->error("Method not allowed", 405);
        }

        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        // Just accessing triggers activity update in SessionManager
        SessionManager::init();
        
        $this->success([
            'message' => 'Session refreshed',
            'remaining_time' => SessionManager::getRemainingTime(),
        ]);
    }
}
