<?php
require_once "../guard.php";
requireRole(["student", "academic_vp", "principal"]);

$role = $_SESSION["role"];
$userId = (int)$_SESSION["userId"];

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

// The file name comes from the database, never from the URL
$stm = $conn->prepare("SELECT j.storedName, j.originalName, a.studentId FROM absence_justifications j JOIN attendance a ON a.id = j.attendanceId WHERE j.id=?");
$stm->bind_param("i", $id);
$stm->execute();
$cert = $stm->get_result()->fetch_assoc();
$stm->close();

// A student can open only his or her own certificate
// (same answer as "not found" so other ids are not revealed)
if ($cert === null || ($role === "student" && (int)$cert["studentId"] !== $userId)) {
    http_response_code(404);
    echo "فایل پیدا نشد.";
    exit;
}

$path = __DIR__ . "/../uploads/certificates/" . basename($cert["storedName"]);
if (!is_file($path)) {
    http_response_code(404);
    echo "فایل پیدا نشد.";
    exit;
}

// Real type of the file content
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$type = finfo_file($finfo, $path);
finfo_close($finfo);

$allowed = ["application/pdf", "image/jpeg", "image/png"];
if (!in_array($type, $allowed, true)) {
    http_response_code(404);
    echo "فایل پیدا نشد.";
    exit;
}

header("Content-Type: " . $type);
header("Content-Length: " . filesize($path));
header("Content-Disposition: inline; filename=\"certificate." . pathinfo($path, PATHINFO_EXTENSION) . "\"");
header("X-Content-Type-Options: nosniff");
readfile($path);
exit;
