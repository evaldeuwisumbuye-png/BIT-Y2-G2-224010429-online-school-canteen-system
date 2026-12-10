<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use PDOException;
use RuntimeException;

final class CanteenController
{
    public function dispatch(string $route): void
    {
        switch ($route) {
            case 'home':
                $this->home();
                return;
            case 'login':
                $this->login();
                return;
            case 'register':
                $this->register();
                return;
            case 'account':
                $this->account();
                return;
            case 'logout':
                $this->logout();
                return;
            case 'menu':
                $this->menu();
                return;
            case 'users':
                $this->users();
                return;
            case 'orders':
                $this->orders();
                return;
            case 'order':
                $this->order();
                return;
            case 'save-user':
                $this->saveUser();
                return;
            case 'delete-user':
                $this->deleteUser();
                return;
            case 'save-menu-item':
                $this->saveMenuItem();
                return;
            case 'delete-menu-item':
                $this->deleteMenuItem();
                return;
            case 'update-order-status':
                $this->updateOrderStatus();
                return;
            case 'delete-order':
                $this->deleteOrder();
                return;
            case 'save-order-item':
                $this->saveOrderItem();
                return;
            case 'delete-order-item':
                $this->deleteOrderItem();
                return;
            default:
                http_response_code(404);
                render('not-found', ['title' => 'Page not found']);
        }
    }

    private function home(): void
    {
        $user = isset($_SESSION['user']) ? require_login() : null;
        $items = MenuItem::all(true);
        $orders = $user ? Order::allForUser($user) : [];
        render('home', [
            'title' => 'Welcome',
            'user' => $user,
            'items' => array_slice($items, 0, 4),
            'recentOrders' => array_slice($orders, 0, 3),
        ]);
    }

    private function login(): void
    {
        if (isset($_SESSION['user'])) {
            redirect('home');
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf($_POST['csrf_token'] ?? null);
            $identity = trim((string) ($_POST['identity'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            if ($identity === '' || $password === '') {
                $errors[] = 'Enter your username or email and password.';
            } else {
                try {
                    $user = User::authenticate($identity, $password);
                    if ($user) {
                        session_regenerate_id(true);
                        $_SESSION['user'] = $user;
                        flash('success', 'Welcome, ' . $user['username'] . '.');
                        redirect('home');
                    }
                    $errors[] = 'The sign-in details were not recognized.';
                } catch (PDOException $error) {
                    error_log('Canteen login failed: ' . $error->getMessage());
                    $errors[] = 'Sign-in is temporarily unavailable. Please try again.';
                }
            }
        }
        render('login', ['title' => 'Sign in', 'errors' => $errors]);
    }

    private function register(): void
    {
        if (isset($_SESSION['user'])) {
            redirect('home');
        }

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf($_POST['csrf_token'] ?? null);
            $username = trim((string) ($_POST['username'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

            if (strlen($username) < 3 || strlen($username) > 40) {
                $errors[] = 'Username must be between 3 and 40 characters.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                $errors[] = 'Enter a valid email address (maximum 190 characters).';
            }
            if (strlen($password) < 8) {
                $errors[] = 'Password must contain at least 8 characters.';
            }
            if ($password !== $passwordConfirmation) {
                $errors[] = 'Password and confirmation do not match.';
            }

            if (!$errors) {
                try {
                    User::create([
                        'username' => $username,
                        'email' => $email,
                        'password' => $password,
                        'role' => 'student',
                    ]);
                    flash('success', 'Student account created. You can now sign in.');
                    redirect('login');
                } catch (PDOException $error) {
                    if ($error->getCode() === '23000') {
                        $errors[] = 'That username or email is already registered. Try signing in or use different details.';
                    } else {
                        error_log('Canteen student registration failed: ' . $error->getMessage());
                        $errors[] = 'Registration is temporarily unavailable. Please try again.';
                    }
                }
            }
        }

        render('register', ['title' => 'Create student account', 'errors' => $errors]);
    }

    private function account(): void
    {
        $user = require_login();
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf($_POST['csrf_token'] ?? null);
            $username = trim((string) ($_POST['username'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $currentPassword = (string) ($_POST['current_password'] ?? '');
            $password = (string) ($_POST['password'] ?? '');
            $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

            if (strlen($username) < 3 || strlen($username) > 40) {
                $errors[] = 'Username must be between 3 and 40 characters.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
                $errors[] = 'Enter a valid email address (maximum 190 characters).';
            }
            try {
                if ($currentPassword === '' || !User::verifyPassword((int) $user['user_id'], $currentPassword)) {
                    $errors[] = 'Your current password is required and must be correct.';
                }
            } catch (PDOException $error) {
                error_log('Canteen account verification failed: ' . $error->getMessage());
                $errors[] = 'Your account could not be verified. Please try again.';
            }
            if ($password !== '' && strlen($password) < 8) {
                $errors[] = 'New password must contain at least 8 characters.';
            }
            if ($password !== $passwordConfirmation) {
                $errors[] = 'New password and confirmation do not match.';
            }

            if (!$errors) {
                try {
                    User::updateCredentials((int) $user['user_id'], compact('username', 'email', 'password'));
                    $user['username'] = $username;
                    $user['email'] = $email;
                    session_regenerate_id(true);
                    $_SESSION['user'] = $user;
                    flash('success', 'Your account credentials have been updated.');
                    redirect('account');
                } catch (PDOException $error) {
                    if ($error->getCode() === '23000') {
                        $errors[] = 'That username or email is already in use.';
                    } else {
                        error_log('Canteen account update failed: ' . $error->getMessage());
                        $errors[] = 'Your account could not be updated. Please try again.';
                    }
                }
            }
        }

        render('account', ['title' => 'Account settings', 'user' => $user, 'errors' => $errors]);
    }

    private function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }
        verify_csrf($_POST['csrf_token'] ?? null);
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $parameters = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $parameters['path'], $parameters['domain'], $parameters['secure'], $parameters['httponly']);
        }
        session_destroy();
        redirect('home');
    }

    private function menu(): void
    {
        $user = isset($_SESSION['user']) ? require_login() : null;
        $canManage = $user && in_array($user['role'], ['staff', 'admin'], true);
        $editing = null;
        if ($canManage && isset($_GET['edit'])) {
            $editing = MenuItem::find($this->positiveId($_GET['edit']));
        }
        render('menu', [
            'title' => 'Menu',
            'user' => $user,
            'canManage' => $canManage,
            'items' => MenuItem::all(),
            'editing' => $editing,
        ]);
    }

    private function users(): void
    {
        require_role(['admin']);
        $editing = isset($_GET['edit']) ? User::find($this->positiveId($_GET['edit'])) : null;
        render('users', ['title' => 'User management', 'users' => User::all(), 'editing' => $editing]);
    }

    private function orders(): void
    {
        $user = require_login();
        render('orders', ['title' => 'Orders', 'user' => $user, 'orders' => Order::allForUser($user)]);
    }

    private function order(): void
    {
        $user = require_login();
        $id = $this->positiveId($_GET['id'] ?? null);
        $order = Order::findWithItems($id);
        if (!$order) {
            http_response_code(404);
            render('not-found', ['title' => 'Order not found']);
            return;
        }
        $isStaff = in_array($user['role'], ['staff', 'admin'], true);
        if (!$isStaff && (int) $order['student_id'] !== (int) $user['user_id']) {
            http_response_code(403);
            render('forbidden', ['title' => 'Access denied']);
            return;
        }
        $canEdit = $isStaff || ($order['status'] === 'pending'
            && (int) $order['student_id'] === (int) $user['user_id']);
        render('order', [
            'title' => 'Order #' . $order['order_id'],
            'user' => $user,
            'order' => $order,
            'canManage' => $isStaff,
            'canEdit' => $canEdit,
            'menuItems' => $canEdit ? MenuItem::all(true) : [],
        ]);
    }

    private function saveUser(): void
    {
        require_role(['admin']);
        $this->mutate('users', 'User saved.', function (): void {
            $id = ($_POST['user_id'] ?? '') === '' ? 0 : $this->positiveId($_POST['user_id']);
            $data = $this->userInput($id > 0);
            if ($id > 0) {
                $existing = User::find($id);
                if ($existing === null) {
                    throw new RuntimeException('User not found.');
                }
                if ($id === (int) $_SESSION['user']['user_id'] && $data['role'] !== 'admin') {
                    throw new RuntimeException('You cannot remove your own administrator role.');
                }
                if ($existing['role'] === 'admin' && $data['role'] !== 'admin') {
                    $adminCount = (int) Database::connection()->query(
                        "SELECT COUNT(*) FROM users WHERE role = 'admin'"
                    )->fetchColumn();
                    if ($adminCount <= 1) {
                        throw new RuntimeException('The last administrator account cannot be demoted.');
                    }
                }
                User::update($id, $data);
            } else {
                User::create($data);
            }
        }, 'Could not save the user. Check that the username and email are unique.');
    }

    private function deleteUser(): void
    {
        require_role(['admin']);
        $this->mutate('users', 'User deleted.', function (): void {
            $id = $this->positiveId($_POST['user_id'] ?? null);
            if ($id === (int) $_SESSION['user']['user_id']) {
                throw new RuntimeException('You cannot delete your own account.');
            }
            $target = User::find($id);
            if (!$target) {
                throw new RuntimeException('User not found.');
            }
            if ($target['role'] === 'admin') {
                $statement = Database::connection()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
                if ((int) $statement->fetchColumn() <= 1) {
                    throw new RuntimeException('The last administrator account cannot be deleted.');
                }
            }
            User::delete($id);
        }, 'Could not delete the user. A user with existing orders cannot be removed.');
    }

    private function saveMenuItem(): void
    {
        require_role(['staff', 'admin']);
        $this->mutate('menu', 'Menu item saved.', function (): void {
            $id = ($_POST['item_id'] ?? '') === '' ? 0 : $this->positiveId($_POST['item_id']);
            $data = $this->menuInput();
            if ($id > 0) {
                if (!MenuItem::find($id)) {
                    throw new RuntimeException('Menu item not found.');
                }
                MenuItem::update($id, $data);
            } else {
                MenuItem::create($data);
            }
        }, 'Could not save the menu item.');
    }

    private function deleteMenuItem(): void
    {
        require_role(['staff', 'admin']);
        $this->mutate('menu', 'Menu item deleted.', function (): void {
            $id = $this->positiveId($_POST['item_id'] ?? null);
            if (!MenuItem::find($id)) {
                throw new RuntimeException('Menu item not found.');
            }
            MenuItem::delete($id);
        }, 'Could not delete the menu item. Items used in orders must remain in the menu.');
    }

    private function updateOrderStatus(): void
    {
        $status = (string) ($_POST['status'] ?? '');
        require_role($status === 'rejected' ? ['admin'] : ['staff', 'admin']);
        $id = $this->positiveId($_POST['order_id'] ?? null);
        $this->mutate('orders', 'Order status updated.', function () use ($id): void {
            $status = (string) ($_POST['status'] ?? '');
            if (!in_array($status, ['paid', 'cancelled', 'rejected'], true)) {
                throw new RuntimeException('Choose a valid order status.');
            }
            Order::updateStatus($id, $status);
        }, 'Could not update the order status.', ['id' => $id]);
    }

    private function deleteOrder(): void
    {
        require_role(['staff', 'admin']);
        $id = $this->positiveId($_POST['order_id'] ?? null);
        $this->mutate('orders', 'Order deleted.', function () use ($id): void {
            Order::delete($id);
        }, 'Could not delete the order.', ['id' => $id]);
    }

    private function saveOrderItem(): void
    {
        $orderId = $this->positiveId($_POST['order_id'] ?? null);
        $this->mutate('orders', 'Order item saved.', function () use ($orderId): void {
            $this->requireOrderEditor($orderId);
            $lineId = (int) ($_POST['line_id'] ?? 0);
            $menuItemId = $this->positiveId($_POST['menu_item_id'] ?? null);
            $quantity = $this->quantity($_POST['quantity'] ?? null);
            if ($lineId > 0) {
                OrderItem::update($orderId, $lineId, $quantity);
            } else {
                OrderItem::add($orderId, $menuItemId, $quantity);
            }
        }, 'Could not save the order item.', ['id' => $orderId]);
    }

    private function deleteOrderItem(): void
    {
        $orderId = $this->positiveId($_POST['order_id'] ?? null);
        $this->mutate('orders', 'Order item deleted.', function () use ($orderId): void {
            $this->requireOrderEditor($orderId);
            OrderItem::delete($orderId, $this->positiveId($_POST['line_id'] ?? null));
        }, 'Could not delete the order item.', ['id' => $orderId]);
    }

    private function requireOrderEditor(int $orderId): void
    {
        $user = require_login();
        if (in_array($user['role'], ['staff', 'admin'], true)) {
            return;
        }

        $order = Order::findWithItems($orderId);
        if (!$order || (int) $order['student_id'] !== (int) $user['user_id']) {
            http_response_code(403);
            throw new RuntimeException('You can only edit your own orders.');
        }
        if ($order['status'] !== 'pending') {
            throw new RuntimeException('Only pending orders can be edited.');
        }
    }

    private function mutate(string $route, string $success, callable $operation, string $databaseFailure, array $parameters = []): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }
        verify_csrf($_POST['csrf_token'] ?? null);
        try {
            $operation();
            flash('success', $success);
        } catch (PDOException $error) {
            error_log('Canteen database operation failed: ' . $error->getMessage());
            flash('error', $databaseFailure);
        } catch (RuntimeException $error) {
            flash('error', $error->getMessage());
        }
        redirect($route, $parameters);
    }

    private function userInput(bool $passwordMayBeBlank): array
    {
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role = (string) ($_POST['role'] ?? '');
        if (strlen($username) < 3 || strlen($username) > 40) {
            throw new RuntimeException('Username must be between 3 and 40 characters.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new RuntimeException('Enter a valid email address (maximum 190 characters).');
        }
        if (!in_array($role, ['student', 'staff', 'admin'], true)) {
            throw new RuntimeException('Choose a valid role.');
        }
        if ((!$passwordMayBeBlank || $password !== '') && strlen($password) < 8) {
            throw new RuntimeException('Password must contain at least 8 characters.');
        }
        return compact('username', 'email', 'password', 'role');
    }

    private function menuInput(): array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
        $available = isset($_POST['available']) ? 1 : 0;
        if ($name === '' || strlen($name) > 120) {
            throw new RuntimeException('Meal name is required and must be 120 characters or fewer.');
        }
        if ($price === false || $price <= 0 || $price > 99999) {
            throw new RuntimeException('Enter a price greater than 0 and no more than 99,999.');
        }
        if ($stock === false || $stock < 0 || $stock > 100000) {
            throw new RuntimeException('Stock must be a whole number between 0 and 100,000.');
        }
        return compact('name', 'price', 'available', 'stock');
    }

    private function positiveId(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            throw new RuntimeException('A valid record ID is required.');
        }
        return $id;
    }

    private function quantity(mixed $value): int
    {
        $quantity = filter_var($value, FILTER_VALIDATE_INT);
        if ($quantity === false || $quantity < 1 || $quantity > 100) {
            throw new RuntimeException('Quantity must be a whole number from 1 to 100.');
        }
        return $quantity;
    }

}
