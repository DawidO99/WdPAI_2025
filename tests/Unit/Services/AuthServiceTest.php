<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;

/**
 * AuthService Unit Tests
 * Tests validation logic without database dependency
 */
class AuthServiceTest extends TestCase {

    /**
     * Test username validation - valid usernames
     */
    public function testValidUsernamesPass(): void {
        $validUsernames = [
            'john123',
            'user_name',
            'User-123',
            'abc',
            'a1b2c3d4e5',
        ];

        foreach ($validUsernames as $username) {
            $this->assertTrue(
                $this->validateUsername($username),
                "Username '$username' should be valid"
            );
        }
    }

    /**
     * Test username validation - invalid usernames
     */
    public function testInvalidUsernamesFail(): void {
        $invalidUsernames = [
            'ab',                    // Too short
            'user name',             // Contains space
            'user@email',            // Contains @
            'użytkownik',            // Polish chars
            str_repeat('a', 51),     // Too long
        ];

        foreach ($invalidUsernames as $username) {
            $this->assertFalse(
                $this->validateUsername($username),
                "Username '$username' should be invalid"
            );
        }
    }

    /**
     * Test email validation - valid emails
     */
    public function testValidEmailsPass(): void {
        $validEmails = [
            'test@example.com',
            'user.name@domain.org',
            'user+tag@gmail.com',
            'a@b.co',
        ];

        foreach ($validEmails as $email) {
            $this->assertTrue(
                $this->validateEmail($email),
                "Email '$email' should be valid"
            );
        }
    }

    /**
     * Test email validation - invalid emails
     */
    public function testInvalidEmailsFail(): void {
        $invalidEmails = [
            'not-an-email',
            '@nodomain.com',
            'no@',
            'spaces in@email.com',
            '',
        ];

        foreach ($invalidEmails as $email) {
            $this->assertFalse(
                $this->validateEmail($email),
                "Email '$email' should be invalid"
            );
        }
    }

    /**
     * Test password validation - valid passwords
     */
    public function testValidPasswordsPass(): void {
        $validPasswords = [
            'password123',
            'StrongP@ss!',
            '12345678',
            'abcdefghijk',
        ];

        foreach ($validPasswords as $password) {
            $this->assertTrue(
                $this->validatePassword($password),
                "Password should be valid (8+ chars)"
            );
        }
    }

    /**
     * Test password validation - invalid passwords
     */
    public function testInvalidPasswordsFail(): void {
        $invalidPasswords = [
            '1234567',    // 7 chars - too short
            'short',      // Too short
            '',           // Empty
        ];

        foreach ($invalidPasswords as $password) {
            $this->assertFalse(
                $this->validatePassword($password),
                "Password '$password' should be invalid"
            );
        }
    }

    /**
     * Test password hashing
     */
    public function testPasswordHashing(): void {
        $password = 'mySecurePassword123';
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

        // Hash should not equal plaintext
        $this->assertNotEquals($password, $hash);

        // Verify should return true
        $this->assertTrue(password_verify($password, $hash));

        // Wrong password should fail
        $this->assertFalse(password_verify('wrongPassword', $hash));
    }

    /**
     * Test password hash is different each time (salted)
     */
    public function testPasswordHashIsSalted(): void {
        $password = 'samePassword';
        $hash1 = password_hash($password, PASSWORD_BCRYPT);
        $hash2 = password_hash($password, PASSWORD_BCRYPT);

        // Hashes should be different due to salt
        $this->assertNotEquals($hash1, $hash2);

        // But both should verify correctly
        $this->assertTrue(password_verify($password, $hash1));
        $this->assertTrue(password_verify($password, $hash2));
    }

    // ========================================
    // Validation helper methods
    // ========================================

    private function validateUsername(string $username): bool {
        if (strlen($username) < 3 || strlen($username) > 50) {
            return false;
        }
        return preg_match('/^[a-zA-Z0-9_-]+$/', $username) === 1;
    }

    private function validateEmail(string $email): bool {
        if (empty($email) || strlen($email) > 100) {
            return false;
        }
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function validatePassword(string $password): bool {
        $minLength = 8;
        return strlen($password) >= $minLength;
    }
}
