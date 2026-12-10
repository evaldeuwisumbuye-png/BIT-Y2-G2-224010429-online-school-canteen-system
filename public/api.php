<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => $https,
    'samesite' => 'Lax',
    'path' => '/',
]);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function json_response(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$action = (string) ($_GET['action'] ?? '');
if ($action === 'menu' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $search = trim((string) ($_GET['search'] ?? ''));
        if (strlen($search) > 80) {
            json_response(422, ['message' => 'Search must be 80 characters or fewer.']);
        }
        json_response(200, ['data' => App\Models\MenuItem::all(true, $search)]);
    } catch (PDOException $error) {
        error_log('Canteen menu API failed: ' . $error->getMessage());
        json_response(500, ['message' => 'Menu is temporarily unavailable.']);
    }
}

if ($action === 'orders' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user'])) {
        json_response(401, ['message' => 'Sign in as a student to place an order.']);
    }
    try {
        $user = App\Models\User::find((int) $_SESSION['user']['user_id']);
        if ($user === null || $user['role'] !== 'student') {
            unset($_SESSION['user']);
            json_response(401, ['message' => 'Sign in as a student to place an order.']);
        }
        $_SESSION['user'] = $user;
        $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($csrf) || !hash_equals(csrf_token(), $csrf)) {
            json_response(403, ['message' => 'The security token is invalid. Reload the page and try again.']);
        }
        $body = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($body) || !isset($body['items']) || !is_array($body['items']) || count($body['items']) < 1 || count($body['items']) > 25) {
            json_response(422, ['message' => 'Choose between 1 and 25 menu items.']);
        }
        $quantities = [];
        foreach ($body['items'] as $entry) {
            if (!is_array($entry)) {
                json_response(422, ['message' => 'Each order item must include a menu item and quantity.']);
            }
            $itemId = filter_var($entry['menu_item_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($entry['quantity'] ?? null, FILTER_VALIDATE_INT);
            if ($itemId === false || $itemId < 1 || $quantity === false || $quantity < 1 || $quantity > 25) {
                json_response(422, ['message' => 'Each quantity must be a whole number from 1 to 25.']);
            }
            $quantities[$itemId] = ($quantities[$itemId] ?? 0) + $quantity;
            if ($quantities[$itemId] > 25) {
                json_response(422, ['message' => 'A maximum of 25 of each meal can be ordered at once.']);
            }
        }
        $items = [];
        foreach ($quantities as $itemId => $quantity) {
            $items[] = ['menu_item_id' => (int) $itemId, 'quantity' => $quantity];
        }
        $orderId = App\Models\Order::createFromCart((int) $user['user_id'], $items);
        json_response(201, ['message' => 'Order placed successfully.', 'order_id' => $orderId]);
    } catch (PDOException $error) {
        error_log('Canteen order API failed: ' . $error->getMessage());
        json_response(500, ['message' => 'The order could not be placed. Please try again.']);
    } catch (\JsonException $error) {
        json_response(400, ['message' => 'Request body must be valid JSON.']);
    } catch (RuntimeException $error) {
        json_response(422, ['message' => $error->getMessage()]);
    }
}

if (!in_array($action, ['menu', 'orders'], true)) {
    json_response(404, ['message' => 'API endpoint not found.']);
}
json_response(405, ['message' => 'Method not allowed.']);
