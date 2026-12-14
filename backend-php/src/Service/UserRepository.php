<?php

declare(strict_types=1);

namespace App\Service;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array{id: int, name: string, email: string, created_at: string}
     */
    public function create(string $name, string $email, string $password): array
    {
        $createdAt = gmdate('Y-m-d\TH:i:s\Z');
        $statement = $this->pdo->prepare(
            'INSERT INTO users (name, email, password_hash, created_at) VALUES (?, ?, ?, ?)'
        );
        $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $createdAt]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'name' => $name,
            'email' => $email,
            'created_at' => $createdAt,
        ];
    }

    public function emailExists(string $email): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $statement->execute([$email]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * @return array{id: int, name: string, email: string, password_hash: string, created_at: string}|null
     */
    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, name, email, password_hash, created_at FROM users WHERE email = ?');
        $statement->execute([$email]);
        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
            'password_hash' => (string) $row['password_hash'],
            'created_at' => (string) $row['created_at'],
        ];
    }

    /**
     * @return array{id: int, name: string, email: string, created_at: string}|null
     */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, name, email, created_at FROM users WHERE id = ?');
        $statement->execute([$id]);
        $row = $statement->fetch();
        if (!is_array($row)) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'email' => (string) $row['email'],
            'created_at' => (string) $row['created_at'],
        ];
    }
}
