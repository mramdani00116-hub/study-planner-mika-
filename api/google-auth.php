<?php
declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function google_auth_reply(int $status, array $body): never {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function b64url_decode_strict(string $value): string|false {
    $value = strtr($value, '-_', '+/');
    $padding = strlen($value) % 4;
    if ($padding !== 0) {
        $value .= str_repeat('=', 4 - $padding);
    }
    return base64_decode($value, true);
}

function der_length(int $length): string {
    if ($length < 0x80) {
        return chr($length);
    }
    $bytes = '';
    while ($length > 0) {
        $bytes = chr($length & 0xff) . $bytes;
        $length >>= 8;
    }
    return chr(0x80 | strlen($bytes)) . $bytes;
}

function der_tlv(int $tag, string $value): string {
    return chr($tag) . der_length(strlen($value)) . $value;
}

function jwk_rsa_to_pem(string $modulusB64, string $exponentB64): string|false {
    $modulus = b64url_decode_strict($modulusB64);
    $exponent = b64url_decode_strict($exponentB64);
    if ($modulus === false || $exponent === false || $modulus === '' || $exponent === '') {
        return false;
    }

    // DER INTEGER values must be positive; prepend 0x00 when the high bit is set.
    $modulus = ltrim($modulus, "\x00");
    $exponent = ltrim($exponent, "\x00");
    if ($modulus === '' || $exponent === '') {
        return false;
    }
    if ((ord($modulus[0]) & 0x80) !== 0) $modulus = "\x00" . $modulus;
    if ((ord($exponent[0]) & 0x80) !== 0) $exponent = "\x00" . $exponent;

    $rsaPublicKey = der_tlv(0x30,
        der_tlv(0x02, $modulus) .
        der_tlv(0x02, $exponent)
    );

    // SubjectPublicKeyInfo algorithm identifier: rsaEncryption + NULL.
    $algorithm = hex2bin('300d06092a864886f70d0101010500');
    if ($algorithm === false) return false;

    $subjectPublicKey = der_tlv(0x03, "\x00" . $rsaPublicKey);
    $spki = der_tlv(0x30, $algorithm . $subjectPublicKey);

    return "-----BEGIN PUBLIC KEY-----\n"
        . chunk_split(base64_encode($spki), 64, "\n")
        . "-----END PUBLIC KEY-----\n";
}

function fetch_google_jwks(): array|false {
    $cacheFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR . 'study-planner-google-jwks.json';

    if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < 21600) {
        $cached = json_decode((string)file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached['keys'])) return $cached;
    }

    if (!function_exists('curl_init')) return false;

    $ch = curl_init('https://www.googleapis.com/oauth2/v3/certs');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!is_string($response) || $status !== 200) return false;
    $jwks = json_decode($response, true);
    if (!is_array($jwks) || empty($jwks['keys']) || !is_array($jwks['keys'])) return false;

    @file_put_contents($cacheFile, $response, LOCK_EX);
    return $jwks;
}

function verify_google_id_token(string $jwt, string $clientId): array|false {
    if (!function_exists('openssl_verify')) return false;

    $parts = explode('.', $jwt);
    if (count($parts) !== 3) return false;

    $headerJson = b64url_decode_strict($parts[0]);
    $payloadJson = b64url_decode_strict($parts[1]);
    $signature = b64url_decode_strict($parts[2]);
    if ($headerJson === false || $payloadJson === false || $signature === false) return false;

    $header = json_decode($headerJson, true);
    $claims = json_decode($payloadJson, true);
    if (!is_array($header) || !is_array($claims)) return false;
    if (($header['alg'] ?? '') !== 'RS256' || empty($header['kid'])) return false;

    $jwks = fetch_google_jwks();
    if ($jwks === false) return false;

    $selectedKey = null;
    foreach ($jwks['keys'] as $key) {
        if (($key['kid'] ?? '') === $header['kid']
            && ($key['kty'] ?? '') === 'RSA'
            && ($key['alg'] ?? 'RS256') === 'RS256') {
            $selectedKey = $key;
            break;
        }
    }
    if (!$selectedKey || empty($selectedKey['n']) || empty($selectedKey['e'])) return false;

    $pem = jwk_rsa_to_pem((string)$selectedKey['n'], (string)$selectedKey['e']);
    if ($pem === false) return false;

    $publicKey = openssl_pkey_get_public($pem);
    if ($publicKey === false) return false;

    $signedData = $parts[0] . '.' . $parts[1];
    $signatureValid = openssl_verify($signedData, $signature, $publicKey, OPENSSL_ALGO_SHA256) === 1;
    if (PHP_VERSION_ID < 80000) {
        @openssl_free_key($publicKey);
    }
    if (!$signatureValid) return false;

    $issuer = (string)($claims['iss'] ?? '');
    if (!in_array($issuer, ['accounts.google.com', 'https://accounts.google.com'], true)) return false;

    $audience = $claims['aud'] ?? null;
    $audiences = is_array($audience) ? $audience : [$audience];
    if (!in_array($clientId, $audiences, true)) return false;

    $now = time();
    if (!isset($claims['exp']) || (int)$claims['exp'] <= $now) return false;
    if (isset($claims['iat']) && (int)$claims['iat'] > ($now + 300)) return false;
    if (isset($claims['nbf']) && (int)$claims['nbf'] > ($now + 60)) return false;
    if (empty($claims['sub']) || empty($claims['email'])) return false;

    $verified = ($claims['email_verified'] ?? false) === true
        || ($claims['email_verified'] ?? '') === 'true';
    if (!$verified) return false;

    return $claims;
}

// Accept only POST JSON.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    google_auth_reply(405, ['ok' => false, 'message' => 'Metode request tidak diizinkan.']);
}

$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
if (!str_contains($contentType, 'application/json')) {
    google_auth_reply(415, ['ok' => false, 'message' => 'Format request tidak valid.']);
}

$body = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($body)) {
    google_auth_reply(400, ['ok' => false, 'message' => 'Data login Google tidak valid.']);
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

$csrf = (string)($body['csrfToken'] ?? '');
$sessionCsrf = (string)($_SESSION['google_oauth_csrf'] ?? '');
if ($csrf === '' || $sessionCsrf === '' || !hash_equals($sessionCsrf, $csrf)) {
    google_auth_reply(403, ['ok' => false, 'message' => 'Sesi keamanan kedaluwarsa. Muat ulang halaman login.']);
}
$sessionNonce = (string)($_SESSION['google_oauth_nonce'] ?? '');
if ($sessionNonce === '') {
    google_auth_reply(403, ['ok' => false, 'message' => 'Nonce keamanan tidak tersedia. Muat ulang halaman login.']);
}

// Also enforce same-origin when the browser supplies Origin.
if (!empty($_SERVER['HTTP_ORIGIN'])) {
    $origin = parse_url((string)$_SERVER['HTTP_ORIGIN']);
    $originHost = strtolower((string)($origin['host'] ?? ''));
    $originPort = isset($origin['port']) ? (int)$origin['port'] : null;
    $requestHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $expectedHost = $originHost . ($originPort ? ':' . $originPort : '');
    if ($originHost === '' || $requestHost === '' || $expectedHost !== $requestHost) {
        google_auth_reply(403, ['ok' => false, 'message' => 'Asal request tidak diizinkan.']);
    }
}

$configFile = dirname(__DIR__) . '/config/google-oauth.php';
$config = is_file($configFile) ? require $configFile : [];
$clientId = is_array($config) ? trim((string)($config['client_id'] ?? '')) : '';
if ($clientId === '' || $clientId === 'GANTI_DENGAN_GOOGLE_OAUTH_CLIENT_ID') {
    google_auth_reply(503, ['ok' => false, 'message' => 'Google OAuth belum dikonfigurasi di server.']);
}

$credential = trim((string)($body['credential'] ?? ''));
if ($credential === '' || strlen($credential) > 12000) {
    google_auth_reply(400, ['ok' => false, 'message' => 'Kredensial Google tidak ditemukan.']);
}

$claims = verify_google_id_token($credential, $clientId);
if ($claims === false) {
    google_auth_reply(401, ['ok' => false, 'message' => 'Token Google tidak valid atau kedaluwarsa. Coba login lagi.']);
}
if (empty($claims['nonce']) || !hash_equals($sessionNonce, (string)$claims['nonce'])) {
    google_auth_reply(401, ['ok' => false, 'message' => 'Nonce Google tidak cocok. Muat ulang halaman login dan coba lagi.']);
}

$email = strtolower(trim((string)$claims['email']));
$googleSub = (string)$claims['sub'];
$displayName = trim((string)($claims['name'] ?? ''));
$isGmail = str_ends_with($email, '@gmail.com');
$isWorkspace = !empty($claims['hd']);

// Connect to existing Study Planner database and user table.
require dirname(__DIR__) . '/db.php';

try {
    // Existing linked Google account.
    $stmt = $conn->prepare('SELECT id, username, email FROM users WHERE google_sub = ? LIMIT 1');
    $stmt->bind_param('s', $googleSub);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        // Match existing account by verified email. Auto-link only where Google
        // is authoritative for the address (Gmail or Google Workspace).
        $stmt = $conn->prepare('SELECT id, username, email, google_sub FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existing) {
            $existingSub = (string)($existing['google_sub'] ?? '');
            if ($existingSub !== '' && !hash_equals($existingSub, $googleSub)) {
                google_auth_reply(409, ['ok' => false, 'message' => 'Email ini sudah terhubung ke akun Google lain. Login dengan metode akun yang sudah terhubung.']);
            }
            if (!$isGmail && !$isWorkspace) {
                google_auth_reply(409, ['ok' => false, 'message' => 'Email ini sudah memiliki akun Study Planner. Login dengan username dan password terlebih dahulu; hubungkan Google setelah masuk.']);
            }
            $stmt = $conn->prepare('UPDATE users SET google_sub = ? WHERE id = ? AND (google_sub IS NULL OR google_sub = ?)');
            $empty = '';
            $userId = (int)$existing['id'];
            $stmt->bind_param('sis', $googleSub, $userId, $empty);
            $stmt->execute();
            $stmt->close();
            $user = ['id' => $userId, 'username' => $existing['username'], 'email' => $existing['email'] ?? $email];
        } else {
            // New Google user: create a local Study Planner account with a
            // random unusable password; the Google sub is the stable identity.
            $localPart = strstr($email, '@', true);
            $base = strtolower((string)$localPart);
            $base = preg_replace('/[^a-z0-9_.-]+/', '', $base) ?? '';
            $base = trim(substr($base !== '' ? $base : 'student', 0, 24), '._-');
            if ($base === '') $base = 'student';

            $username = $base;
            $usernameCheck = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            for ($attempt = 0; $attempt < 8; $attempt++) {
                $usernameCheck->bind_param('s', $username);
                $usernameCheck->execute();
                $taken = $usernameCheck->get_result()->fetch_assoc();
                if (!$taken) break;
                $suffix = (string)random_int(1000, 9999);
                $username = substr($base, 0, 24) . $suffix;
            }
            $usernameCheck->close();

            $randomPassword = bin2hex(random_bytes(32));
            $passwordHash = password_hash($randomPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (username, email, password_hash, google_sub) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $username, $email, $passwordHash, $googleSub);
            $stmt->execute();
            $newId = (int)$conn->insert_id;
            $stmt->close();

            $user = ['id' => $newId, 'username' => $username, 'email' => $email];
        }
    }

    $userEmail = (string)($user['email'] ?? $email);
    $userDisplayName = $displayName !== '' ? $displayName : (string)$user['username'];

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = (string)$user['username'];
    $_SESSION['email'] = $userEmail;
    $_SESSION['name'] = $userDisplayName;
    unset($_SESSION['google_oauth_csrf'], $_SESSION['google_oauth_nonce']);

    google_auth_reply(200, [
        'ok' => true,
        'message' => 'Login Google berhasil.',
        'redirect' => 'index.php',
        'user' => [
            'id' => (int)$user['id'],
            'username' => (string)$user['username'],
            'email' => $userEmail,
            'name' => $userDisplayName
        ]
    ]);
} catch (mysqli_sql_exception $exception) {
    error_log('Google OAuth database error: ' . $exception->getMessage());
    if (str_contains(strtolower($exception->getMessage()), 'google_sub')) {
        google_auth_reply(500, ['ok' => false, 'message' => 'Database belum diperbarui. Jalankan SQL migration Google OAuth yang disertakan dalam ZIP.']);
    }
    google_auth_reply(500, ['ok' => false, 'message' => 'Login Google gagal diproses oleh database. Periksa konfigurasi tabel users.']);
}
