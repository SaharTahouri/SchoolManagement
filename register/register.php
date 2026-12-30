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

if (isset($_SESSION["errors"])) {
    $errors = $_SESSION["errors"];
    unset($_SESSION["errors"]);
}
if (isset($_SESSION["old"])) {
    $old = $_SESSION["old"];
    unset($_SESSION["old"]);
}
?>
<!DOCTYPE html>
<html lang="fa-IR" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ثبت‌نام در زنگ</title>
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
            <div class="auth-box wide">
                <h1 class="auth-title">ثبت‌نام دانش‌آموز</h1>
                <p class="auth-subtitle">اطلاعات خود را وارد کنید. پس از تأیید مدیر یا معاون اجرایی می‌توانید وارد شوید.</p>

                <form action="register-action.php" method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="first-name" class="form-label">نام</label>
                            <div class="input-wrap">
                                <?php echo icon("user", "field-icon"); ?>
                                <input type="text" class="<?php echo inputClass($errors, "firstName"); ?>" name="firstName" id="first-name" placeholder="کیمیا" value="<?php echo oldValue($old, "firstName"); ?>">
                            </div>
                            <?php showError($errors, "firstName"); ?>
                        </div>

                        <div class="col-md-6">
                            <label for="last-name" class="form-label">نام خانوادگی</label>
                            <div class="input-wrap">
                                <?php echo icon("user", "field-icon"); ?>
                                <input type="text" class="<?php echo inputClass($errors, "lastName"); ?>" name="lastName" id="last-name" placeholder="حسینی" value="<?php echo oldValue($old, "lastName"); ?>">
                            </div>
                            <?php showError($errors, "lastName"); ?>
                        </div>

                        <div class="col-md-6">
                            <label for="father-name" class="form-label">نام پدر</label>
                            <div class="input-wrap">
                                <?php echo icon("user", "field-icon"); ?>
                                <input type="text" class="<?php echo inputClass($errors, "fatherName"); ?>" name="fatherName" id="father-name" placeholder="غلام" value="<?php echo oldValue($old, "fatherName"); ?>">
                            </div>
                            <?php showError($errors, "fatherName"); ?>
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label">شماره تلفن</label>
                            <div class="input-wrap">
                                <?php echo icon("phone", "field-icon"); ?>
                                <input type="tel" class="<?php echo inputClass($errors, "phoneNumber"); ?>" name="phoneNumber" id="phone" maxlength="11" placeholder="09123456789" value="<?php echo oldValue($old, "phoneNumber"); ?>">
                            </div>
                            <?php showError($errors, "phoneNumber"); ?>
                        </div>

                        <div class="col-12">
                            <label for="national-code" class="form-label">کد ملی</label>
                            <div class="input-wrap">
                                <?php echo icon("id", "field-icon"); ?>
                                <input type="tel" class="<?php echo inputClass($errors, "nationalCode"); ?>" name="nationalCode" id="national-code" maxlength="10" autocomplete="username" placeholder="1234567890" value="<?php echo oldValue($old, "nationalCode"); ?>">
                            </div>
                            <?php showError($errors, "nationalCode"); ?>
                        </div>

                        <div class="col-12">
                            <label for="password" class="form-label">رمز عبور</label>
                            <div class="input-wrap">
                                <?php echo icon("lock", "field-icon"); ?>
                                <input type="password" class="<?php echo inputClass($errors, "password"); ?> has-toggle" name="password" id="password" autocomplete="new-password">
                                <button type="button" class="toggle-pass" data-target="password" aria-label="نمایش رمز عبور">
                                    <?php echo icon("eye", "eye-on"); ?>
                                    <?php echo icon("eye-off", "eye-off d-none"); ?>
                                </button>
                            </div>
                            <?php showError($errors, "password"); ?>

                            <div class="strength">
                                <div id="strength-bar" data-level="0"></div>
                            </div>
                            <ul class="rules">
                                <li data-rule="length">حداقل ۸ کاراکتر</li>
                                <li data-rule="lower">یک حرف کوچک انگلیسی</li>
                                <li data-rule="upper">یک حرف بزرگ انگلیسی</li>
                                <li data-rule="digit">یک عدد</li>
                                <li data-rule="special">یک کاراکتر خاص</li>
                            </ul>
                        </div>

                        <div class="col-12">
                            <label for="repeat-password" class="form-label">تکرار رمز عبور</label>
                            <div class="input-wrap">
                                <?php echo icon("lock", "field-icon"); ?>
                                <input type="password" class="<?php echo inputClass($errors, "repeatPassword"); ?> has-toggle" name="repeatPassword" id="repeat-password" autocomplete="new-password">
                                <button type="button" class="toggle-pass" data-target="repeat-password" aria-label="نمایش تکرار رمز عبور">
                                    <?php echo icon("eye", "eye-on"); ?>
                                    <?php echo icon("eye-off", "eye-off d-none"); ?>
                                </button>
                            </div>
                            <?php showError($errors, "repeatPassword"); ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-brand w-100 mt-4">ثبت‌نام</button>
                </form>

                <p class="auth-switch mb-0">
                    قبلاً ثبت‌نام کرده‌اید؟ <a href="../login/login.php">وارد شوید</a>
                </p>
            </div>
        </main>

        <aside class="auth-side gradient-surface board-side">
            <a href="../index.php" class="brand text-decoration-none" title="صفحه اصلی">
                <div class="brand-logo"><?php echo icon("bell"); ?></div>
                <span class="brand-word">زنگ</span>
            </a>
            <h2>به زنگ خوش آمدی!</h2>
            <p>ثبت‌نام در سه مرحله ساده انجام می‌شود.</p>
            <div class="id-card" aria-hidden="true">
                <div class="id-head">کارت دانش‌آموزی <span><?php echo icon("bell"); ?></span></div>
                <div class="id-body">
                    <div class="id-photo" data-initial="؟"></div>
                    <dl>
                        <dt>نام</dt><dd data-from="first-name last-name">……</dd>
                        <dt>نام پدر</dt><dd data-from="father-name">……</dd>
                        <dt>کد ملی</dt><dd data-from="national-code">……</dd>
                    </dl>
                </div>
                <div class="id-stamp">در انتظار تأیید</div>
            </div>
            <ul class="auth-features">
                <li><span class="feature-icon"><?php echo icon("user"); ?></span><b class="period">زنگ اول</b>اطلاعات خود را در فرم وارد کنید</li>
                <li><span class="feature-icon"><?php echo icon("shield"); ?></span><b class="period">زنگ دوم</b>مدیر یا معاون اجرایی حساب شما را تأیید می‌کند</li>
                <li><span class="feature-icon"><?php echo icon("lock"); ?></span><b class="period">زنگ سوم</b>با کد ملی و رمز عبور وارد شوید</li>
            </ul>
        </aside>
    </div>

    <script src="../assets/js/auth.js"></script>
    <script src="../assets/js/creative.js"></script>
</body>

</html>
