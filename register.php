<?php
session_start();
require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.html");
    exit;
}

$username = trim($_POST["username"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if (
    $username === "" ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($password) < 6
) {
    header("Location: login.html?error=register");
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "INSERT INTO users (username, email, password_hash)
     VALUES (?, ?, ?)"
);

$stmt->bind_param("sss", $username, $email, $hash);

if ($stmt->execute()) {
    header("Location: login.html?registered=1");
    exit;
}

if ($stmt->errno === 1062) {
    header("Location: login.html?error=duplicate");
    exit;
}

error_log("Registrasi gagal: " . $stmt->error);
http_response_code(500);
echo "Registrasi gagal karena kesalahan server.";

$stmt->close();
$conn->close();
?>