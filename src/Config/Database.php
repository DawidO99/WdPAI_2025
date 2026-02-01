<?php

namespace App\Config;

class Database {
    private static $instance = null;
    private $pdo;
    private $host;
    private $port;
    private $db;
    private $user;
    private $password;

    private function __construct() {
        $this->loadEnv();
        $this->connect();
    }

    /**
     * Load environment variables from .env file
     */
    private function loadEnv() {
        $envFile = dirname(__DIR__, 2) . '/.env';
        
        if (!file_exists($envFile)) {
            throw new \Exception('.env file not found. Copy .env.example to .env');
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            if (strpos($line, '#') === 0 || strpos($line, '=') === false) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            $_ENV[$key] = $value;
        }

        $this->host = $_ENV['DB_HOST'] ?? 'db';
        $this->port = $_ENV['DB_PORT'] ?? 5432;
        $this->db = $_ENV['DB_NAME'] ?? 'devlift';
        $this->user = $_ENV['DB_USER'] ?? 'devlift_user';
        $this->password = $_ENV['DB_PASSWORD'] ?? 'devlift_secure_password';
    }

    /**
     * Establish database connection
     */
    private function connect() {
        try {
            $dsn = "pgsql:host={$this->host};port={$this->port};dbname={$this->db}";
            
            $this->pdo = new \PDO(
                $dsn,
                $this->user,
                $this->password,
                [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );

            // Set timezone
            $this->pdo->exec("SET TIME ZONE 'UTC'");
        } catch (\PDOException $e) {
            throw new \Exception("Database connection failed: " . $e->getMessage());
        }
    }

    /**
     * Get singleton instance
     */
    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get PDO connection
     */
    public function getConnection(): \PDO {
        return $this->pdo;
    }

    /**
     * Execute prepared statement
     */
    public function prepare(string $query) {
        return $this->pdo->prepare($query);
    }

    /**
     * Begin transaction
     */
    public function beginTransaction() {
        $this->pdo->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public function commit() {
        $this->pdo->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback() {
        $this->pdo->rollBack();
    }
}
