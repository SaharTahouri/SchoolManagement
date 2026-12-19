<?php
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/functions.php";

$conn = new mysqli($server, $user, $password, $database);
if ($conn->connect_error) {
    die("خطا در اتصال به پایگاه داده.");
}
$conn->set_charset("utf8mb4");

function redirectTo(string $path): void
{
    header("Location: " . BASE_URL . $path);
    exit;
}

function requireRole(array $allowedRoles): void
{
    global $conn;

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION["userId"])) {
        redirectTo("login/login.php");
    }

    // نقش و وضعیت هر بار از دیتابیس خوانده می‌شود، نه از نشست
    $userId = (int)$_SESSION["userId"];
    $stmt = $conn->prepare("SELECT role, status FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row || $row["status"] !== "active") {
        session_unset();
        session_destroy();
        redirectTo("login/login.php");
    }

    $_SESSION["role"] = $row["role"];

    if (!in_array($row["role"], $allowedRoles, true)) {
        redirectTo("shared/forbidden.php");
    }
}
