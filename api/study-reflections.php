<?php
/**
 * API CRUD Catatan & Refleksi Belajar.
 * Semua operasi dibatasi ke user_id dari session yang sedang aktif.
 */

session_start();
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function reflection_json_response(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function reflection_text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function reflection_read_payload(): array
{
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '', true);
    return is_array($decoded) ? $decoded : [];
}

$userId = (int) ($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    reflection_json_response(401, [
        'ok' => false,
        'message' => 'Sesi login berakhir. Silakan login kembali.'
    ]);
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if (!in_array($method, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, DELETE');
    reflection_json_response(405, ['ok' => false, 'message' => 'Metode permintaan tidak didukung.']);
}

if ($method !== 'GET') {
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    $requestToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($sessionToken === '' || $requestToken === '' || !hash_equals($sessionToken, $requestToken)) {
        reflection_json_response(419, [
            'ok' => false,
            'message' => 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.'
        ]);
    }
}

require_once dirname(__DIR__) . '/db.php';

try {
    // Catatan disimpan dan ditampilkan mengikuti zona waktu Indonesia bagian barat.
    $conn->query("SET time_zone = '+07:00'");

    if ($method === 'GET') {
        $stmt = $conn->prepare(
            'SELECT id, title, mood, session_label, content, takeaway, created_at, updated_at
             FROM study_reflections
             WHERE user_id = ?
             ORDER BY created_at DESC, id DESC'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $entries = [];
        while ($row = $result->fetch_assoc()) {
            $row['id'] = (int) $row['id'];
            $entries[] = $row;
        }
        $stmt->close();

        $countStmt = $conn->prepare('SELECT COUNT(*) AS total FROM study_reflections WHERE user_id = ?');
        $countStmt->bind_param('i', $userId);
        $countStmt->execute();
        $total = (int) ($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
        $countStmt->close();

        $moodStmt = $conn->prepare(
            'SELECT mood, COUNT(*) AS mood_total, MAX(created_at) AS latest_entry
             FROM study_reflections
             WHERE user_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY mood
             ORDER BY mood_total DESC, latest_entry DESC
             LIMIT 1'
        );
        $moodStmt->bind_param('i', $userId);
        $moodStmt->execute();
        $moodRow = $moodStmt->get_result()->fetch_assoc();
        $moodStmt->close();

        $datesStmt = $conn->prepare(
            'SELECT DISTINCT DATE(created_at) AS reflection_date
             FROM study_reflections
             WHERE user_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 366 DAY)
             ORDER BY reflection_date DESC'
        );
        $datesStmt->bind_param('i', $userId);
        $datesStmt->execute();
        $datesResult = $datesStmt->get_result();
        $reflectionDates = [];
        while ($dateRow = $datesResult->fetch_assoc()) {
            $reflectionDates[] = $dateRow['reflection_date'];
        }
        $datesStmt->close();

        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
        $todayString = $today->format('Y-m-d');
        $yesterdayString = $today->modify('-1 day')->format('Y-m-d');
        $streak = 0;
        if (!empty($reflectionDates)) {
            $firstDate = $reflectionDates[0];
            if ($firstDate === $todayString || $firstDate === $yesterdayString) {
                $expected = new DateTimeImmutable($firstDate, new DateTimeZone('Asia/Jakarta'));
                foreach ($reflectionDates as $dateValue) {
                    if ($dateValue !== $expected->format('Y-m-d')) {
                        break;
                    }
                    $streak++;
                    $expected = $expected->modify('-1 day');
                }
            }
        }

        reflection_json_response(200, [
            'ok' => true,
            'entries' => $entries,
            'stats' => [
                'total' => $total,
                'mood' => $moodRow['mood'] ?? 'Belum ada refleksi',
                'streak' => $streak
            ]
        ]);
    }

    if ($method === 'POST' || $method === 'PUT') {
        $payload = reflection_read_payload();
        $title = trim((string) ($payload['title'] ?? ''));
        $mood = trim((string) ($payload['mood'] ?? ''));
        $sessionLabel = trim((string) ($payload['session_label'] ?? ''));
        $content = trim((string) ($payload['content'] ?? ''));
        $takeaway = trim((string) ($payload['takeaway'] ?? ''));
        $allowedMoods = [
            '😊 Tenang & Fokus',
            '🔥 Berenergi Tinggi',
            '🤔 Sedikit Lelah',
            '💡 Penuh Wawasan'
        ];

        if ($title === '' || $content === '') {
            reflection_json_response(422, ['ok' => false, 'message' => 'Judul dan isi refleksi wajib diisi.']);
        }
        if (reflection_text_length($title) > 180) {
            reflection_json_response(422, ['ok' => false, 'message' => 'Judul maksimal 180 karakter.']);
        }
        if (!in_array($mood, $allowedMoods, true)) {
            reflection_json_response(422, ['ok' => false, 'message' => 'Pilihan mood tidak valid.']);
        }
        if ($sessionLabel === '') {
            $sessionLabel = 'Refleksi Harian';
        }
        if (reflection_text_length($sessionLabel) > 120) {
            reflection_json_response(422, ['ok' => false, 'message' => 'Label sesi maksimal 120 karakter.']);
        }
        if (reflection_text_length($takeaway) > 1000) {
            reflection_json_response(422, ['ok' => false, 'message' => 'Pelajaran utama maksimal 1000 karakter.']);
        }
        $takeawayValue = $takeaway === '' ? null : $takeaway;

        if ($method === 'POST') {
            $stmt = $conn->prepare(
                'INSERT INTO study_reflections (user_id, title, mood, session_label, content, takeaway)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('isssss', $userId, $title, $mood, $sessionLabel, $content, $takeawayValue);
            $stmt->execute();
            $newId = (int) $stmt->insert_id;
            $stmt->close();
            reflection_json_response(201, ['ok' => true, 'message' => 'Refleksi berhasil disimpan.', 'id' => $newId]);
        }

        $entryId = (int) ($payload['id'] ?? 0);
        if ($entryId <= 0) {
            reflection_json_response(422, ['ok' => false, 'message' => 'ID refleksi tidak valid.']);
        }
        $stmt = $conn->prepare(
            'UPDATE study_reflections
             SET title = ?, mood = ?, session_label = ?, content = ?, takeaway = ?
             WHERE id = ? AND user_id = ?'
        );
        $stmt->bind_param('sssssii', $title, $mood, $sessionLabel, $content, $takeawayValue, $entryId, $userId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($affected === 0) {
            $checkStmt = $conn->prepare('SELECT id FROM study_reflections WHERE id = ? AND user_id = ? LIMIT 1');
            $checkStmt->bind_param('ii', $entryId, $userId);
            $checkStmt->execute();
            $exists = $checkStmt->get_result()->num_rows > 0;
            $checkStmt->close();
            if (!$exists) {
                reflection_json_response(404, ['ok' => false, 'message' => 'Catatan tidak ditemukan atau bukan milik akun ini.']);
            }
        }
        reflection_json_response(200, ['ok' => true, 'message' => 'Refleksi berhasil diperbarui.']);
    }

    if ($method === 'DELETE') {
        $payload = reflection_read_payload();
        $entryId = (int) ($payload['id'] ?? 0);
        if ($entryId <= 0) {
            reflection_json_response(422, ['ok' => false, 'message' => 'ID refleksi tidak valid.']);
        }
        $stmt = $conn->prepare('DELETE FROM study_reflections WHERE id = ? AND user_id = ?');
        $stmt->bind_param('ii', $entryId, $userId);
        $stmt->execute();
        $deleted = $stmt->affected_rows;
        $stmt->close();
        if ($deleted < 1) {
            reflection_json_response(404, ['ok' => false, 'message' => 'Catatan tidak ditemukan atau bukan milik akun ini.']);
        }
        reflection_json_response(200, ['ok' => true, 'message' => 'Refleksi berhasil dihapus.']);
    }
} catch (mysqli_sql_exception $exception) {
    error_log('[Study Reflections] MySQL error: ' . $exception->getMessage());
    if ((int) $exception->getCode() === 1146) {
        reflection_json_response(500, [
            'ok' => false,
            'message' => 'Tabel study_reflections belum tersedia. Impor database/study_reflections.sql melalui phpMyAdmin.'
        ]);
    }
    reflection_json_response(500, ['ok' => false, 'message' => 'Terjadi kesalahan saat mengakses database refleksi.']);
} catch (Throwable $exception) {
    error_log('[Study Reflections] Server error: ' . $exception->getMessage());
    reflection_json_response(500, ['ok' => false, 'message' => 'Terjadi kesalahan server. Silakan coba lagi.']);
}

reflection_json_response(400, ['ok' => false, 'message' => 'Permintaan tidak dapat diproses.']);
