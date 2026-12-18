<?php
require_once "../guard.php";
requireRole(["principal", "academic_vp", "executive_vp", "student"]);
http_response_code(403);
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8">
    <title>دسترسی ممنوع</title>
</head>

<body>
    <h2>شما به این صفحه دسترسی ندارید</h2>
    <a href="<?= BASE_URL ?>dashboard.php">بازگشت به داشبورد</a>
</body>

</html>