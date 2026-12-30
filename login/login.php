<?php
session_start();
include "../functions.php";

// redirect to dashboard if user's already logged in
if (isset($_SESSION["userId"])) {
    header("location: ../dashboard.php");
    exit;
}

$errors = [];
$old = [];
$success = "";

if (isset($_SESSION["errors"])) {
    $errors = $_SESSION["errors"];
    unset($_SESSION["errors"]);
}
if (isset($_SESSION["old"])) {
    $old = $_SESSION["old"];
    unset($_SESSION["old"]);
}
if (isset($_SESSION["success"])) {
    $success = $_SESSION["success"];
    unset($_SESSION["success"]);
}
?>
<!DOCTYPE html>
<html lang="fa-IR" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ورود به زنگ</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/fonts.css">
    <link rel="stylesheet" href="../assets/css/creative.css">
    <link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg">
</head>

<body>
    <?php include "../icons.php"; ?>

    <div class="auth-wrapper">
        <main class="auth-main">
            <div class="auth-box">
                <h1 class="auth-title">ورود به حساب کاربری</h1>
                <p class="auth-subtitle">برای ادامه، کد ملی و رمز عبور خود را وارد کنید.</p>

                <?php if ($success !== "") { ?>
                    <div class="alert-soft success">
                        <?php echo icon("check"); ?>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php } ?>

                <?php if (isset($errors["general"])) { ?>
                    <div class="alert-soft error">
                        <?php echo icon("alert"); ?>
                        <span><?php echo htmlspecialchars($errors["general"]); ?></span>
                    </div>
                <?php } ?>

                <form action="login-action.php" method="POST">
                    <div class="mb-3">
                        <label for="national-code" class="form-label">کد ملی</label>
                        <div class="input-wrap">
                            <?php echo icon("id", "field-icon"); ?>
                            <input type="tel" class="<?php echo inputClass($errors, "nationalCode"); ?>" name="nationalCode" id="national-code" maxlength="10" autocomplete="username" placeholder="1234567890" value="<?php echo oldValue($old, "nationalCode"); ?>">
                        </div>
                        <?php showError($errors, "nationalCode"); ?>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">رمز عبور</label>
                        <div class="input-wrap">
                            <?php echo icon("lock", "field-icon"); ?>
                            <input type="password" class="<?php echo inputClass($errors, "password"); ?> has-toggle" name="password" id="password" autocomplete="current-password">
                            <button type="button" class="toggle-pass" data-target="password" aria-label="نمایش رمز عبور">
                                <?php echo icon("eye", "eye-on"); ?>
                                <?php echo icon("eye-off", "eye-off d-none"); ?>
                            </button>
                        </div>
                        <?php showError($errors, "password"); ?>
                    </div>

                    <button type="submit" class="btn btn-brand w-100">ورود</button>
                </form>

                <p class="auth-switch mb-0">
                    حساب ندارید؟ <a href="../register/register.php">ثبت‌نام کنید</a>
                </p>
            </div>
        </main>

        <aside class="auth-side gradient-surface board-side">
            <a href="../index.php" class="brand text-decoration-none" title="صفحه اصلی">
                <div class="brand-logo"><?php echo icon("bell"); ?></div>
                <span class="brand-word">زنگ</span>
            </a>
            <h2>زنگ مدرسه خورد!</h2>
            <p>مدیریت یکپارچه امور آموزشی و اجرایی مدرسه، با سطح دسترسی مشخص برای هر نقش.</p>
            <ul class="auth-features">
                <li><span class="feature-icon"><?php echo icon("shield"); ?></span>ورود امن با کد ملی و رمز عبور رمزنگاری‌شده</li>
                <li><span class="feature-icon"><?php echo icon("users"); ?></span>چهار پنل: مدیر، معاون آموزشی، معاون اجرایی و دانش‌آموز</li>
                <li><span class="feature-icon"><?php echo icon("chart"); ?></span>مشاهده نمرات، غیبت و برنامه هفتگی</li>
            </ul>
        </aside>
    </div>

    <script src="../assets/js/auth.js"></script>
    <script src="../assets/js/creative.js"></script>
</body>

</html>
