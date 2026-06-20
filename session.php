<?php
// session.php — Database-backed session starter.
// This allows high-availability stateless routing between multiple EC2 instances.

require_once __DIR__ . '/config.php';

class DatabaseSessionHandler implements SessionHandlerInterface {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function open($savePath, $sessionName): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }

    public function read($id): string {
        try {
            $stmt = $this->pdo->prepare("SELECT data FROM php_sessions WHERE id = ?");
            $stmt->execute([$id]);
            if ($row = $stmt->fetch()) {
                return $row['data'];
            }
        } catch (PDOException $e) {
            // Table might not exist yet, attempt to create it
            $this->createTable();
        }
        return '';
    }

    public function write($id, $data): bool {
        try {
            $access = time();
            $stmt = $this->pdo->prepare("REPLACE INTO php_sessions (id, data, access) VALUES (?, ?, ?)");
            return $stmt->execute([$id, $data, $access]);
        } catch (PDOException $e) {
            $this->createTable();
            $access = time();
            $stmt = $this->pdo->prepare("REPLACE INTO php_sessions (id, data, access) VALUES (?, ?, ?)");
            return $stmt->execute([$id, $data, $access]);
        }
    }

    public function destroy($id): bool {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM php_sessions WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function gc($maxlifetime): int|false {
        try {
            $old = time() - $maxlifetime;
            $stmt = $this->pdo->prepare("DELETE FROM php_sessions WHERE access < ?");
            $stmt->execute([$old]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    private function createTable(): void {
        $sql = "CREATE TABLE IF NOT EXISTS `php_sessions` (
            `id` VARCHAR(128) NOT NULL,
            `data` TEXT NOT NULL,
            `access` INT(10) UNSIGNED NOT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $this->pdo->exec($sql);
    }
}

if (session_status() === PHP_SESSION_NONE) {
    global $pdo;
    $handler = new DatabaseSessionHandler($pdo);
    session_set_save_handler($handler, true);
    session_start();
}

