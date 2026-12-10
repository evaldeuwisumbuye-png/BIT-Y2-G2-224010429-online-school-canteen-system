<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function route_url(string $route, array $parameters = []): string
{
    return 'index.php?' . http_build_query(['route' => $route] + $parameters);
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): void
{
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        throw new RuntimeException('Your form session expired. Reload the page and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function redirect(string $route, array $parameters = []): never
{
    header('Location: ' . route_url($route, $parameters), true, 303);
    exit;
}

function require_login(): array
{
    if (!isset($_SESSION['user'])) {
        flash('error', 'Please sign in to continue.');
        redirect('login');
    }
    $user = \App\Models\User::find((int) $_SESSION['user']['user_id']);
    if ($user === null) {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        flash('error', 'Your account is no longer available. Please sign in again.');
        redirect('login');
    }
    $_SESSION['user'] = $user;
    return $user;
}

function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        throw new RuntimeException('You do not have permission to perform this action.');
    }
    return $user;
}

function render(string $page, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $flashes = take_flashes();
    require dirname(__DIR__) . '/Views/layout.php';
}
