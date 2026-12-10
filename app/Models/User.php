<?php
declare(strict_types=1);

namespace App\Models;

use App\Database;
use PDO;

final class User
{
    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT user_id, username, email, role, created_at FROM users ORDER BY username'
        )->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT user_id, username, email, role FROM users WHERE user_id = :id'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();
        return $user ?: null;
    }

    public static function authenticate(string $identity, string $password): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT user_id, username, email, password_hash, role FROM users
             WHERE username = :username OR email = :email LIMIT 1'
        );
        $statement->execute(['username' => $identity, 'email' => $identity]);
        $user = $statement->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        unset($user['password_hash']);
        return $user;
    }

    public static function verifyPassword(int $id, string $password): bool
    {
        $statement = Database::connection()->prepare(
            'SELECT password_hash FROM users WHERE user_id = :id'
        );
        $statement->execute(['id' => $id]);
        $hash = $statement->fetchColumn();
        return is_string($hash) && password_verify($password, $hash);
    }

    public static function updateCredentials(int $id, array $data): void
    {
        $fields = 'username = :username, email = :email';
        $parameters = [
            'username' => $data['username'],
            'email' => $data['email'],
            'id' => $id,
        ];
        if ($data['password'] !== '') {
            $fields .= ', password_hash = :password_hash';
            $parameters['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $statement = Database::connection()->prepare(
            "UPDATE users SET {$fields} WHERE user_id = :id"
        );
        $statement->execute($parameters);
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO users (username, email, password_hash, role)
             VALUES (:username, :email, :password_hash, :role)'
        );
        $statement->execute([
            'username' => $data['username'],
            'email' => $data['email'],
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'role' => $data['role'],
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $connection = Database::connection();
        if ($data['password'] !== '') {
            $statement = $connection->prepare(
                'UPDATE users SET username = :username, email = :email, role = :role,
                 password_hash = :password_hash WHERE user_id = :id'
            );
            $statement->execute([
                'username' => $data['username'],
                'email' => $data['email'],
                'role' => $data['role'],
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'id' => $id,
            ]);
            return;
        }

        $statement = $connection->prepare(
            'UPDATE users SET username = :username, email = :email, role = :role WHERE user_id = :id'
        );
        $statement->execute([
            'username' => $data['username'],
            'email' => $data['email'],
            'role' => $data['role'],
            'id' => $id,
        ]);
    }

    public static function delete(int $id): void
    {
        $statement = Database::connection()->prepare('DELETE FROM users WHERE user_id = :id');
        $statement->execute(['id' => $id]);
    }
}
