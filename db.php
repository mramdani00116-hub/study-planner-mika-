<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "study_planner";

$conn = new mysqli(
    $host,
    $user,
    $password,
    $database
);

if ($conn->connect_error) {
    error_log("Koneksi database gagal: " . $conn->connect_error);
    if (!headers_sent()) {
        http_response_code(500);
    }
    // Check if request is expecting JSON (e.g. from API)
    $isJson = isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json');
    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => 'Terjadi kesalahan koneksi database MySQL.']);
    } else {
        echo "Terjadi kesalahan koneksi database.";
    }
    exit;
}

$conn->set_charset("utf8mb4");
?>