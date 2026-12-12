<?php
declare(strict_types=1);

/**
 * Creates a short-lived, single-use Gemini Live API token.
 * The permanent Gemini API key is read from an environment variable or
 * C:\laragon\private\gemini-key.php (outside the public www directory).
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

function mika_json_error(int $status, string $message)
{
    http_response_code($status);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    mika_json_error(405, 'Gunakan metode POST.');
}

// Reject cross-origin browser requests. Same-origin fetches send Origin on POST.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
    $requestHost = strtolower((string) preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    $isLocal = in_array($originHost, ['localhost', '127.0.0.1'], true) && in_array($requestHost, ['localhost', '127.0.0.1'], true);
    if (!$isLocal && !hash_equals($requestHost, $originHost)) {
        mika_json_error(403, 'Permintaan lintas origin ditolak.');
    }
}

$userId = (int) ($_SESSION['user_id'] ?? 0);
if ($userId < 1) {
    mika_json_error(401, 'Silakan login kembali ke Study Planner.');
}

// Light per-session throttle: no more than 25 token requests in 60 seconds.
$nowSeconds = time();
$recent = $_SESSION['mika_token_requests'] ?? [];
if (!is_array($recent)) {
    $recent = [];
}
$recent = array_values(array_filter(
    $recent,
    static fn($timestamp): bool => is_int($timestamp) && $timestamp > ($nowSeconds - 60)
));
if (count($recent) >= 25) {
    mika_json_error(429, 'Terlalu banyak permintaan koneksi. Tunggu sebentar lalu coba lagi.');
}
$recent[] = $nowSeconds;
$_SESSION['mika_token_requests'] = $recent;

// Confirm the PHP session still maps to an existing MySQL account.
require_once __DIR__ . '/../db.php';
$stmt = $conn->prepare('SELECT username FROM users WHERE id = ? LIMIT 1');
if (!$stmt) {
    error_log('[Mika Gemini] Gagal menyiapkan verifikasi pengguna MySQL.');
    mika_json_error(500, 'Tidak dapat memverifikasi akun Study Planner.');
}
$stmt->bind_param('i', $userId);
$stmt->execute();
$userResult = $stmt->get_result();
$user = $userResult ? $userResult->fetch_assoc() : null;
$stmt->close();

if (!$user) {
    unset($_SESSION['user_id'], $_SESSION['username']);
    mika_json_error(401, 'Akun tidak ditemukan. Silakan login kembali.');
}
$userName = trim((string) ($user['username'] ?? 'Teman'));
if ($userName === '') {
    $userName = 'Teman';
}

// Permanent key: environment variable first, then a private file outside htdocs.
$apiKey = trim((string) getenv('GEMINI_API_KEY'));
if ($apiKey === '') {
    $privateKeyFile = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'private'
        . DIRECTORY_SEPARATOR . 'gemini-key.php';
    if (is_file($privateKeyFile)) {
        $loadedKey = require $privateKeyFile;
        if (is_string($loadedKey)) {
            $apiKey = trim($loadedKey);
        } elseif (is_array($loadedKey)) {
            $apiKey = trim((string) ($loadedKey['api_key'] ?? ''));
        }
    }
}

if ($apiKey === '') {
    mika_json_error(
        503,
        'API Key Gemini belum dipasang. Ikuti MIKA_GEMINI_LIVE_SETUP.md.'
    );
}

if (!function_exists('curl_init')) {
    error_log('[Mika Gemini] PHP cURL extension belum aktif.');
    mika_json_error(500, 'Ekstensi PHP cURL belum aktif di Laragon/PHP.');
}

$model = 'models/gemini-3.8-live';

$payload = [
    'uses' => 1,

    'expireTime' => gmdate(
        'Y-m-d\TH:i:s\Z',
        time() + 1800
    ),

    'newSessionExpireTime' => gmdate(
        'Y-m-d\TH:i:s\Z',
        time() + 60
    )
];



$curl = curl_init('https://generativelanguage.googleapis.com/v1beta/auth_tokens');
curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 8,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => [
        'x-goog-api-key: ' . $apiKey,
        'Content-Type: application/json'
    ],
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES)
]);


$responseBody = curl_exec($curl);
$curlError = curl_error($curl);
$curlErrno = curl_errno($curl);
$httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);

curl_close($curl);

// Periksa kegagalan koneksi cURL.
if ($responseBody === false) {
    error_log('[Mika Gemini] cURL error: ' . $curlError);

    http_response_code(502);
    echo json_encode([
        'error' => 'Koneksi ke Google gagal.',
        'curl_errno' => $curlErrno,
        'curl_message' => $curlError
    ]);
    exit;
}

// Baca respons Google.
$responseData = json_decode((string) $responseBody, true);

$tokenName = is_array($responseData)
    ? (string) ($responseData['name'] ?? '')
    : '';

if ($httpStatus < 200 || $httpStatus >= 300 || $tokenName === '') {

    $googleMessage = is_array($responseData)
        ? (string) ($responseData['error']['message'] ?? '')
        : '';

    $googleStatus = is_array($responseData)
        ? (string) ($responseData['error']['status'] ?? '')
        : '';

    error_log(
        '[Mika Gemini] Google HTTP ' . $httpStatus
        . ' | ' . $googleStatus
        . ' | ' . $googleMessage
    );

    http_response_code(502);

    echo json_encode([
        'error' => 'Google menolak permintaan token.',
        'google_http' => $httpStatus,
        'google_status' => $googleStatus,
        'google_message' => $googleMessage ?: 'Respons Google tidak terbaca.'
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

echo json_encode([
    'token' => $tokenName,
    'model' => $model,
    'userName' => $userName
], JSON_UNESCAPED_UNICODE);
exit;
