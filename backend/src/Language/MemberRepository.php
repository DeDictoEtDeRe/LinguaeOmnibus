<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use PDO;
use RuntimeException;
use SQLite3;

final class MemberRepository
{
    private static function dbPath(): string
    {
        return getenv('LINGUAEOMNIBUS_DB_PATH')
            ?: __DIR__ . '/../../data/linguaeomnibus.sqlite';
    }

    /**
     * @return array<string, mixed>
     */
    public function create(string $email, string $passwordHash): array
    {
        $db = $this->connect();
        $statement = $db->prepare(
            'INSERT INTO members (email, password_hash, created_at)
             VALUES (:email, :hash, :created_at)'
        );
        $statement->bindValue(':email', $email, PDO::PARAM_STR);
        $statement->bindValue(':hash', $passwordHash, PDO::PARAM_STR);
        $statement->bindValue(':created_at', date('c'), PDO::PARAM_STR);
        $statement->execute();
        $id = (int) $db->lastInsertId();

        return [
            'id' => $id,
            'email' => $email,
            'createdAt' => date('c'),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $db = $this->connect();
        $statement = $db->prepare('SELECT id, email, password_hash, created_at FROM members WHERE email = :email LIMIT 1');
        $statement->bindValue(':email', $email, PDO::PARAM_STR);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        return [
            'id' => (int) $row['id'],
            'email' => $row['email'],
            'passwordHash' => $row['password_hash'],
            'createdAt' => $row['created_at'],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $db = $this->connect();
        $statement = $db->prepare('SELECT id, email, created_at FROM members WHERE id = :id LIMIT 1');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        return [
            'id' => (int) $row['id'],
            'email' => $row['email'],
            'createdAt' => $row['created_at'],
        ];
    }

    private function connect(): PDO
    {
        $directory = dirname(self::dbPath());
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $pdo = new PDO('sqlite:' . self::dbPath());
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA journal_mode=WAL');
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS members (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                created_at TEXT NOT NULL
            )'
        );
        return $pdo;
    }
}
