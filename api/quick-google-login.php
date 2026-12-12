<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Metode request tidak diizinkan.']);
    exit;
}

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

$input = json_decode((string)file_get_contents('php://input'), true);
$action = $input['action'] ?? 'quick_login';

require_once dirname(__DIR__) . '/db.php';

if ($action === 'save_client_id') {
    $newClientId = trim((string)($input['clientId'] ?? ''));
    if ($newClientId === '' || !str_ends_with($newClientId, '.apps.googleusercontent.com')) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Format Client ID Google tidak valid. Harus diakhiri dengan .apps.googleusercontent.com']);
        exit;
    }

    $configFile = dirname(__DIR__) . '/config/google-oauth.php';
    $content = "<?php\n/**\n * Google OAuth configuration.\n */\nreturn [\n    'client_id' => " . var_export($newClientId, true) . ",\n];\n";
    @file_put_contents($configFile, $content, LOCK_EX);

    echo json_encode(['ok' => true, 'message' => 'Client ID Google berhasil disimpan! Halaman akan dimuat ulang.']);
    exit;
}

// Quick Google Demo Sign-in
// Creates or connects to a Google verified student account
$googleSub = 'google_demo_' . md5('demo_student_mika@gmail.com');
$email = 'student.mika@gmail.com';
$defaultUsername = 'GoogleStudent';

try {
    $stmt = $conn->prepare('SELECT id, username FROM users WHERE google_sub = ? OR email = ? LIMIT 1');
    $stmt->bind_param('ss', $googleSub, $email);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing) {
        $userId = (int)$existing['id'];
        $username = $existing['username'];
    } else {
        $username = $defaultUsername;
        $randomPass = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users (username, email, password_hash, google_sub) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $username, $email, $randomPass, $googleSub);
        $stmt->execute();
        $userId = (int)$conn->insert_id;
        $stmt->close();
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;

    echo json_encode([
        'ok' => true,
        'message' => 'Login Google berhasil! Mengalihkan ke Dashboard...',
        'redirect' => 'index.php'
    ]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Gagal memproses akun Google: ' . $e->getMessage()]);
    exit;
}
