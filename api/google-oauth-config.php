<?php
declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (empty($_SESSION['google_oauth_csrf'])) {
    $_SESSION['google_oauth_csrf'] = bin2hex(random_bytes(32));
}
if (empty($_SESSION['google_oauth_nonce'])) {
    $_SESSION['google_oauth_nonce'] = bin2hex(random_bytes(32));
}

$configFile = dirname(__DIR__) . '/config/google-oauth.php';
$config = is_file($configFile) ? require $configFile : [];
$clientId = is_array($config) ? trim((string)($config['client_id'] ?? '')) : '';
$configured = $clientId !== ''
    && $clientId !== 'GANTI_DENGAN_GOOGLE_OAUTH_CLIENT_ID'
    && str_ends_with($clientId, '.apps.googleusercontent.com');

echo json_encode([
    'configured' => $configured,
    'clientId' => $configured ? $clientId : null,
    'csrfToken' => $_SESSION['google_oauth_csrf'],
    'nonce' => $_SESSION['google_oauth_nonce'],
], JSON_UNESCAPED_SLASHES);
