<?php
// Shared top of every panel page.
// Before including it, a page can set: $pageTitle = "...";
require_once __DIR__ . "/../functions.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Find the project's base URL from its folder (works for /School/ and /school/)
$projectRoot = str_replace("\\", "/", realpath(__DIR__ . "/.."));
$docRoot = str_replace("\\", "/", realpath($_SERVER["DOCUMENT_ROOT"]));
$baseUrl = substr($projectRoot, strlen($docRoot)) . "/";

// Only logged-in users can see panel pages
if (!isset($_SESSION["userId"])) {
    header("location: " . $baseUrl . "login/login.php");
    exit;
}

if (!isset($pageTitle)) {
    $pageTitle = "زنگ";
}

// One-time message (success or error) saved by setFlash()
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="fa-IR" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>assets/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>assets/css/style.css">
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>assets/css/fonts.css">
    <link rel="stylesheet" href="<?php echo $baseUrl; ?>assets/css/creative.css">
    <link rel="icon" type="image/svg+xml" href="<?php echo $baseUrl; ?>assets/img/favicon.svg">
</head>
<body>
<?php include __DIR__ . "/../icons.php"; ?>

<nav class="app-navbar">
    <div class="container-fluid px-3 px-md-4 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
        <button type="button" class="brand-mark ring-bell" title="زنگ بزن!" aria-label="زنگ بزن"><?php echo icon("bell"); ?></button>
        <a href="<?php echo $baseUrl; ?>dashboard.php" class="app-brand">
            <span class="brand-name">زنگ</span>
        </a>
        </div>

        <div class="user-chip">
            <div class="avatar"><?php echo htmlspecialchars(mb_substr($_SESSION["fullName"], 0, 1)); ?></div>
            <div class="d-none d-sm-block lh-sm">
                <div class="fw-bold"><?php echo htmlspecialchars($_SESSION["fullName"]); ?></div>
                <small class="text-muted"><?php echo roleTitle($_SESSION["role"]); ?></small>
            </div>
            <a href="<?php echo $baseUrl; ?>logout.php" class="btn-logout">
                <?php echo icon("logout"); ?>
                <span class="d-none d-sm-inline">خروج</span>
            </a>
        </div>
    </div>
</nav>

<div class="app-layout">
    <?php include __DIR__ . "/sidebar.php"; ?>

    <main class="app-content">
        <?php if ($flash !== null) { ?>
            <div class="alert-soft <?php echo $flash["type"] === "success" ? "success" : "error"; ?>">
                <?php echo icon($flash["type"] === "success" ? "check" : "alert"); ?>
                <span><?php echo htmlspecialchars($flash["message"]); ?></span>
            </div>
        <?php } ?>
