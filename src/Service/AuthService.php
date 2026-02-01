<?php

namespace App\Service;

use App\Repository\UserRepository;
use App\Utils\SessionManager;

class AuthService extends BaseService {
    private $userRepository;

    public function __construct() {
        $this->userRepository = new UserRepository();
    }

    /**
     * Register new user
     */
    public function register(string $username, string $email, string $password, array $userData = []): array {
        // Validation
        $this->validateUsername($username);
        $this->validateEmail($email);
        $this->validatePassword($password);

        // Check if user exists
        if ($this->userRepository->usernameExists($username)) {
            throw new \Exception("Username already exists");
        }

        if ($this->userRepository->emailExists($email)) {
            throw new \Exception("Email already exists");
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

        // Prepare user data
        $data = array_merge($userData, [
            'username' => $username,
            'email' => $email,
            'password' => $hashedPassword,
        ]);

        // Create user
        $userId = $this->userRepository->createUser($data);

        return [
            'id' => $userId,
            'username' => $username,
            'email' => $email,
        ];
    }

    /**
     * Login user
     */
    public function login(string $username, string $password): array {
        $user = $this->userRepository->getByUsername($username);

        // User doesn't exist or password incorrect
        if (!$user || !password_verify($password, $user['password'])) {
            // Log failed attempt
            $this->logFailedAttempt($username, $_SERVER['REMOTE_ADDR'] ?? 'unknown');
            
            // Don't reveal if user exists
            throw new \Exception("Invalid username or password");
        }

        // Check brute force
        if ($this->isLockedOut($username)) {
            throw new \Exception("Too many failed attempts. Please try again later.");
        }

        // Regenerate session
        SessionManager::regenerate();

        // Store user in session
        SessionManager::set('user_id', $user['id']);
        SessionManager::set('username', $user['username']);
        SessionManager::set('rola', $user['rola']);

        // Clear failed attempts
        $this->clearFailedAttempts($username);

        return [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'rola' => $user['rola'],
        ];
    }

    /**
     * Logout user
     */
    public function logout(): void {
        SessionManager::destroy();
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn(): bool {
        return SessionManager::has('user_id') && SessionManager::has('username');
    }

    /**
     * Get current user ID
     */
    public function getCurrentUserId(): ?int {
        return SessionManager::get('user_id');
    }

    /**
     * Get current user data
     */
    public function getCurrentUser(): ?array {
        $userId = $this->getCurrentUserId();
        
        if (!$userId) {
            return null;
        }

        return $this->userRepository->getById($userId);
    }

    /**
     * Verify user is admin
     */
    public function isAdmin(): bool {
        return SessionManager::get('rola') === 'admin';
    }

    /**
     * Change password
     */
    public function changePassword(int $userId, string $oldPassword, string $newPassword): bool {
        $user = $this->userRepository->getById($userId);

        if (!$user) {
            throw new \Exception("User not found");
        }

        // Verify old password
        if (!password_verify($oldPassword, $user['password'])) {
            throw new \Exception("Current password is incorrect");
        }

        // Validate new password
        $this->validatePassword($newPassword);

        // Hash new password
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 10]);

        return $this->userRepository->updatePassword($userId, $hashedPassword);
    }

    /**
     * Validate username format
     */
    private function validateUsername(string $username): void {
        if (strlen($username) < 3 || strlen($username) > 50) {
            throw new \Exception("Username must be between 3 and 50 characters");
        }

        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $username)) {
            throw new \Exception("Username can only contain letters, numbers, underscore and hyphen");
        }
    }

    /**
     * Validate email format
     */
    private function validateEmail(string $email): void {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \Exception("Invalid email format");
        }

        if (strlen($email) > 100) {
            throw new \Exception("Email is too long");
        }
    }

    /**
     * Validate password strength
     */
    private function validatePassword(string $password): void {
        $minLength = (int) getenv('PASSWORD_MIN_LENGTH') ?: 8;

        if (strlen($password) < $minLength) {
            throw new \Exception("Password must be at least {$minLength} characters");
        }

        // Optional: require mix of chars
        // if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        //     throw new \Exception("Password must contain uppercase, lowercase and numbers");
        // }
    }

    /**
     * Log failed login attempt
     */
    private function logFailedAttempt(string $username, string $ipAddress): void {
        try {
            $stmt = $this->userRepository->executeQuery(
                "INSERT INTO failed_login_attempts (username, ip_address) VALUES (:username, :ip)",
                [':username' => $username, ':ip' => $ipAddress]
            );
        } catch (\Exception $e) {
            // Silently fail - don't break auth on logging error
        }
    }

    /**
     * Check if user is locked out due to brute force
     */
    private function isLockedOut(string $username): bool {
        $timeout = (int) getenv('BRUTE_FORCE_TIMEOUT') ?: 900; // 15 minutes
        $attempts = (int) getenv('BRUTE_FORCE_ATTEMPTS') ?: 5;

        try {
            $stmt = $this->userRepository->executeQuery(
                "SELECT COUNT(*) as count FROM failed_login_attempts 
                 WHERE username = :username AND attempted_at > NOW() - INTERVAL ':timeout seconds'",
                [':username' => $username, ':timeout' => $timeout]
            );
            
            $result = $stmt->fetch();
            return $result['count'] >= $attempts;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Clear failed login attempts
     */
    private function clearFailedAttempts(string $username): void {
        try {
            $this->userRepository->executeQuery(
                "DELETE FROM failed_login_attempts WHERE username = :username",
                [':username' => $username]
            );
        } catch (\Exception $e) {
            // Silently fail
        }
    }
}
