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
        // Only POST
        if ($this->getMethod() !== 'POST') {
            $this->error("Method not allowed", 405);
        }

        // Get JSON body
        $data = $this->getJsonBody();

        // Validate required fields
        $required = ['username', 'email', 'password'];
        foreach ($required as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $this->error("Missing required field: {$field}", 400);
            }
        }

        try {
            $result = $this->authService->register(
                $data['username'],
                $data['email'],
                $data['password'],
                [
                    'imie' => $data['imie'] ?? '',
                    'nazwisko' => $data['nazwisko'] ?? '',
                    'waga' => $data['waga'] ?? null,
                    'wzrost' => $data['wzrost'] ?? null,
                    'wiek' => $data['wiek'] ?? null,
                    'plec' => $data['plec'] ?? null,
                    'cel' => $data['cel'] ?? null,
                ]
            );

            $this->success($result, 201);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /api/auth/login
     */
    public function login(): void {
        // Only POST
        if ($this->getMethod() !== 'POST') {
            $this->error("Method not allowed", 405);
        }

        $data = $this->getJsonBody();

        // Validate required fields
        if (!isset($data['username']) || empty($data['username'])) {
            $this->error("Missing username", 400);
        }

        if (!isset($data['password']) || empty($data['password'])) {
            $this->error("Missing password", 400);
        }

        try {
            $user = $this->authService->login($data['username'], $data['password']);
            $this->success($user, 200);
        } catch (\Exception $e) {
            $this->error($e->getMessage(), 401);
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
     * GET /api/auth/me - Get current user
     */
    public function getCurrentUser(): void {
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
     * GET /api/auth/me - Get current user info
     */
    public function me(): void {
        if (!$this->authService->isLoggedIn()) {
            $this->error("Unauthorized", 401);
        }

        $user = $this->authService->getCurrentUser();
        $this->success($user);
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
}
