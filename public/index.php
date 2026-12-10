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

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

try {
    $controller = new App\Controllers\CanteenController();
    $controller->dispatch((string) ($_GET['route'] ?? 'home'));
} catch (PDOException $error) {
    error_log('Canteen database connection failed: ' . $error->getMessage());
    http_response_code(500);
    render('error', [
        'title' => 'Service unavailable',
        'message' => 'The canteen database could not be reached. Check the setup instructions and try again.',
    ]);
} catch (RuntimeException $error) {
    http_response_code(http_response_code() >= 400 ? http_response_code() : 400);
    render('error', ['title' => 'Request could not be completed', 'message' => $error->getMessage()]);
}
