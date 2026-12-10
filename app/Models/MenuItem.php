<?php
declare(strict_types=1);

namespace App\Models;

use App\Database;

final class MenuItem
{
    public static function all(bool $availableOnly = false, string $search = ''): array
    {
        $sql = 'SELECT item_id, name, price, available, stock FROM menu_items';
        $conditions = [];
        $parameters = [];

        if ($availableOnly) {
            $conditions[] = 'available = 1 AND stock > 0';
        }
        if ($search !== '') {
            $conditions[] = 'name LIKE :search';
            $parameters['search'] = '%' . $search . '%';
        }
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY name';

        $statement = Database::connection()->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT item_id, name, price, available, stock FROM menu_items WHERE item_id = :id'
        );
        $statement->execute(['id' => $id]);
        $item = $statement->fetch();
        return $item ?: null;
    }

    public static function create(array $data): int
    {
        $statement = Database::connection()->prepare(
            'INSERT INTO menu_items (name, price, available, stock)
             VALUES (:name, :price, :available, :stock)'
        );
        $statement->execute($data);
        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE menu_items SET name = :name, price = :price, available = :available,
             stock = :stock WHERE item_id = :id'
        );
        $statement->execute($data + ['id' => $id]);
    }

    public static function delete(int $id): void
    {
        $statement = Database::connection()->prepare('DELETE FROM menu_items WHERE item_id = :id');
        $statement->execute(['id' => $id]);
    }
}
