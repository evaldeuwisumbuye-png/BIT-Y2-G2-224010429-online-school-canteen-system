<?php
declare(strict_types=1);

namespace App\Models;

use App\Database;
use RuntimeException;

final class OrderItem
{
    public static function add(int $orderId, int $menuItemId, int $quantity): void
    {
        $connection = Database::connection();
        $connection->beginTransaction();
        try {
            $orderQuery = $connection->prepare(
                'SELECT status FROM orders WHERE order_id = :id FOR UPDATE'
            );
            $orderQuery->execute(['id' => $orderId]);
            $order = $orderQuery->fetch();
            if (!$order || $order['status'] !== 'pending') {
                throw new RuntimeException('Items can only be added to a pending order.');
            }

            $itemQuery = $connection->prepare(
                'SELECT price, stock FROM menu_items WHERE item_id = :id AND available = 1 FOR UPDATE'
            );
            $itemQuery->execute(['id' => $menuItemId]);
            $item = $itemQuery->fetch();
            if (!$item || (int) $item['stock'] < $quantity) {
                throw new RuntimeException('That meal is unavailable or has insufficient stock.');
            }

            $statement = $connection->prepare(
                'INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price)
                 VALUES (:order_id, :menu_item_id, :quantity, :unit_price)'
            );
            $statement->execute([
                'order_id' => $orderId,
                'menu_item_id' => $menuItemId,
                'quantity' => $quantity,
                'unit_price' => $item['price'],
            ]);
            $connection->prepare('UPDATE menu_items SET stock = stock - :quantity WHERE item_id = :id')
                ->execute(['quantity' => $quantity, 'id' => $menuItemId]);
            self::refreshTotal($orderId);
            $connection->commit();
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    public static function update(int $orderId, int $lineId, int $quantity): void
    {
        $connection = Database::connection();
        $connection->beginTransaction();
        try {
            self::requirePendingOrder($orderId);
            $statement = $connection->prepare(
                'SELECT menu_item_id, quantity FROM order_items WHERE item_id = :line_id AND order_id = :order_id'
            );
            $statement->execute(['line_id' => $lineId, 'order_id' => $orderId]);
            $line = $statement->fetch();
            if (!$line) {
                throw new RuntimeException('Order item not found.');
            }
            $difference = $quantity - (int) $line['quantity'];
            if ($difference > 0) {
                $stock = $connection->prepare(
                    'SELECT stock FROM menu_items WHERE item_id = :id FOR UPDATE'
                );
                $stock->execute(['id' => $line['menu_item_id']]);
                if ((int) $stock->fetchColumn() < $difference) {
                    throw new RuntimeException('There is not enough stock for that quantity.');
                }
            }
            $connection->prepare(
                'UPDATE order_items SET quantity = :quantity WHERE item_id = :line_id AND order_id = :order_id'
            )->execute(['quantity' => $quantity, 'line_id' => $lineId, 'order_id' => $orderId]);
            $connection->prepare(
                'UPDATE menu_items SET stock = stock - :difference WHERE item_id = :id'
            )->execute(['difference' => $difference, 'id' => $line['menu_item_id']]);
            self::refreshTotal($orderId);
            $connection->commit();
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    public static function delete(int $orderId, int $lineId): void
    {
        $connection = Database::connection();
        $connection->beginTransaction();
        try {
            self::requirePendingOrder($orderId);
            $statement = $connection->prepare(
                'SELECT menu_item_id, quantity FROM order_items WHERE item_id = :line_id AND order_id = :order_id'
            );
            $statement->execute(['line_id' => $lineId, 'order_id' => $orderId]);
            $line = $statement->fetch();
            if (!$line) {
                throw new RuntimeException('Order item not found.');
            }
            $connection->prepare('DELETE FROM order_items WHERE item_id = :id')
                ->execute(['id' => $lineId]);
            $connection->prepare('UPDATE menu_items SET stock = stock + :quantity WHERE item_id = :id')
                ->execute(['quantity' => $line['quantity'], 'id' => $line['menu_item_id']]);
            self::refreshTotal($orderId);
            $connection->commit();
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    private static function requirePendingOrder(int $orderId): void
    {
        $statement = Database::connection()->prepare(
            'SELECT status FROM orders WHERE order_id = :id FOR UPDATE'
        );
        $statement->execute(['id' => $orderId]);
        $order = $statement->fetch();
        if (!$order || $order['status'] !== 'pending') {
            throw new RuntimeException('Items can only be changed on a pending order.');
        }
    }

    private static function refreshTotal(int $orderId): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE orders SET total = (
                SELECT COALESCE(SUM(quantity * unit_price), 0)
                FROM order_items WHERE order_id = :line_order_id
             ) WHERE order_id = :order_id'
        );
        $statement->execute(['line_order_id' => $orderId, 'order_id' => $orderId]);
    }
}
