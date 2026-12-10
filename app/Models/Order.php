<?php
declare(strict_types=1);

namespace App\Models;

use App\Database;
use PDO;
use RuntimeException;

final class Order
{
    public static function allForUser(array $user): array
    {
        $connection = Database::connection();
        if (in_array($user['role'], ['staff', 'admin'], true)) {
            return $connection->query(
                'SELECT o.order_id, o.student_id, o.order_time, o.status, o.total, u.username
                 FROM orders o JOIN users u ON u.user_id = o.student_id
                 ORDER BY o.order_time DESC'
            )->fetchAll();
        }

        $statement = $connection->prepare(
            'SELECT o.order_id, o.student_id, o.order_time, o.status, o.total, u.username
             FROM orders o JOIN users u ON u.user_id = o.student_id
             WHERE o.student_id = :student_id ORDER BY o.order_time DESC'
        );
        $statement->execute(['student_id' => $user['user_id']]);
        return $statement->fetchAll();
    }

    public static function findWithItems(int $id): ?array
    {
        $connection = Database::connection();
        $statement = $connection->prepare(
            'SELECT o.order_id, o.student_id, o.order_time, o.status, o.total, u.username
             FROM orders o JOIN users u ON u.user_id = o.student_id WHERE o.order_id = :id'
        );
        $statement->execute(['id' => $id]);
        $order = $statement->fetch();
        if (!$order) {
            return null;
        }

        $statement = $connection->prepare(
            'SELECT oi.item_id, oi.menu_item_id, oi.quantity, oi.unit_price, mi.name
             FROM order_items oi JOIN menu_items mi ON mi.item_id = oi.menu_item_id
             WHERE oi.order_id = :order_id ORDER BY oi.item_id'
        );
        $statement->execute(['order_id' => $id]);
        $order['items'] = $statement->fetchAll();
        return $order;
    }

    public static function createFromCart(int $studentId, array $requestedItems): int
    {
        $connection = Database::connection();
        $connection->beginTransaction();
        try {
            $items = [];
            $total = 0.0;
            $itemQuery = $connection->prepare(
                'SELECT item_id, name, price, stock FROM menu_items
                 WHERE item_id = :id AND available = 1 FOR UPDATE'
            );
            foreach ($requestedItems as $requested) {
                $itemQuery->execute(['id' => $requested['menu_item_id']]);
                $item = $itemQuery->fetch();
                if (!$item || (int) $item['stock'] < $requested['quantity']) {
                    throw new RuntimeException('A selected meal is no longer available in that quantity.');
                }
                $item['quantity'] = $requested['quantity'];
                $items[] = $item;
                $total += (float) $item['price'] * $requested['quantity'];
            }

            $statement = $connection->prepare(
                'INSERT INTO orders (student_id, status, total) VALUES (:student_id, :status, :total)'
            );
            $statement->execute(['student_id' => $studentId, 'status' => 'pending', 'total' => $total]);
            $orderId = (int) $connection->lastInsertId();

            $lineInsert = $connection->prepare(
                'INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price)
                 VALUES (:order_id, :menu_item_id, :quantity, :unit_price)'
            );
            $stockUpdate = $connection->prepare(
                'UPDATE menu_items SET stock = stock - :quantity WHERE item_id = :id'
            );
            foreach ($items as $item) {
                $lineInsert->execute([
                    'order_id' => $orderId,
                    'menu_item_id' => $item['item_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                ]);
                $stockUpdate->execute(['quantity' => $item['quantity'], 'id' => $item['item_id']]);
            }

            $connection->commit();
            return $orderId;
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    public static function updateStatus(int $id, string $status): void
    {
        if (!in_array($status, ['paid', 'cancelled', 'rejected'], true)) {
            throw new RuntimeException('Choose a valid order status.');
        }
        $connection = Database::connection();
        $connection->beginTransaction();
        try {
            $statement = $connection->prepare('SELECT status FROM orders WHERE order_id = :id FOR UPDATE');
            $statement->execute(['id' => $id]);
            $order = $statement->fetch();
            if (!$order) {
                throw new RuntimeException('Order not found.');
            }
            if ($order['status'] !== 'pending') {
                throw new RuntimeException('Only pending orders can be paid, cancelled or rejected.');
            }

            if (in_array($status, ['cancelled', 'rejected'], true)) {
                $lines = $connection->prepare(
                    'SELECT menu_item_id, quantity FROM order_items WHERE order_id = :id'
                );
                $lines->execute(['id' => $id]);
                $restoreStock = $connection->prepare(
                    'UPDATE menu_items SET stock = stock + :quantity WHERE item_id = :item_id'
                );
                foreach ($lines->fetchAll() as $line) {
                    $restoreStock->execute([
                        'quantity' => $line['quantity'],
                        'item_id' => $line['menu_item_id'],
                    ]);
                }
            }

            $statement = $connection->prepare(
                'UPDATE orders SET status = :status WHERE order_id = :id'
            );
            $statement->execute(['status' => $status, 'id' => $id]);
            $connection->commit();
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    public static function delete(int $id): void
    {
        $connection = Database::connection();
        $connection->beginTransaction();
        try {
            $statement = $connection->prepare('SELECT status FROM orders WHERE order_id = :id FOR UPDATE');
            $statement->execute(['id' => $id]);
            $order = $statement->fetch();
            if (!$order) {
                throw new RuntimeException('Order not found.');
            }
            if ($order['status'] === 'paid') {
                throw new RuntimeException('Paid orders cannot be deleted.');
            }
            if ($order['status'] === 'pending') {
                $lines = $connection->prepare(
                    'SELECT menu_item_id, quantity FROM order_items WHERE order_id = :id'
                );
                $lines->execute(['id' => $id]);
                $restoreStock = $connection->prepare(
                    'UPDATE menu_items SET stock = stock + :quantity WHERE item_id = :item_id'
                );
                foreach ($lines->fetchAll() as $line) {
                    $restoreStock->execute([
                        'quantity' => $line['quantity'],
                        'item_id' => $line['menu_item_id'],
                    ]);
                }
            }
            $statement = $connection->prepare('DELETE FROM orders WHERE order_id = :id');
            $statement->execute(['id' => $id]);
            $connection->commit();
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }
}
