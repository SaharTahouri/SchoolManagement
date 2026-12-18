<?php
session_start();
include "functions.php";

// redirect to login page if user isn't logged in
if (!isset($_SESSION["userId"])) {
    header("location: login/login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fa-IR" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>داشبورد</title>
    <link rel="stylesheet" href="assets/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <?php include "icons.php"; ?>

    <nav class="app-navbar">
        <div class="container d-flex align-items-center justify-content-between">
            <a href="dashboard.php" class="app-brand">
                <span class="brand-mark"><?php echo icon("cap"); ?></span>
                <span>سامانه مدیریت مدرسه</span>
            </a>

            <div class="user-chip">
                <div class="avatar"><?php echo htmlspecialchars(mb_substr($_SESSION["fullName"], 0, 1)); ?></div>
                <div class="d-none d-sm-block lh-sm">
                    <div class="fw-bold"><?php echo htmlspecialchars($_SESSION["fullName"]); ?></div>
                    <small class="text-muted"><?php echo roleTitle($_SESSION["role"]); ?></small>
                </div>
                <a href="logout.php" class="btn-logout">
                    <?php echo icon("logout"); ?>
                    <span class="d-none d-sm-inline">خروج</span>
                </a>
            </div>
        </div>
    </nav>

    <main class="container py-4 py-md-5">
        <section class="hero-card gradient-surface">
            <p class="mb-1 opacity-75">خوش آمدید</p>
            <h1 class="fw-bold mb-0"><?php echo htmlspecialchars($_SESSION["fullName"]); ?></h1>
            <span class="role-badge"><?php echo roleTitle($_SESSION["role"]); ?></span>
        </section>

        <p class="text-muted mt-4">بخش‌های مربوط به نقش شما در مراحل بعدی پروژه اضافه می‌شود.</p>
    </main>
</body>

</html>