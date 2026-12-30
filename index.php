<?php
// صفحه اصلی زنگ (بدون نیاز به ورود)
session_start();
include "functions.php";

$isLoggedIn = isset($_SESSION["userId"]);
?>
<!DOCTYPE html>
<html lang="fa-IR" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>زنگ، سامانه مدیریت مدرسه</title>
    <link rel="stylesheet" href="assets/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/fonts.css">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
</head>

<body class="home">
    <?php include "icons.php"; ?>

    <nav class="app-navbar">
        <div class="container d-flex align-items-center justify-content-between">
            <a href="index.php" class="app-brand">
                <span class="brand-mark"><?php echo icon("bell"); ?></span>
                <span class="brand-name">زنگ</span>
            </a>
            <div class="d-flex gap-2">
                <?php if ($isLoggedIn) { ?>
                    <a href="dashboard.php" class="h-btn small solid">پنل من</a>
                <?php } else { ?>
                    <a href="login/login.php" class="h-btn small">ورود</a>
                    <a href="register/register.php" class="h-btn small solid">ثبت‌نام</a>
                <?php } ?>
            </div>
        </div>
    </nav>

    <header class="intro">
        <div class="container intro-grid">
            <div>
                <h1>زنگ مدرسه،<br>همین‌جا می‌خورد</h1>
                <p>نمره‌ها، کارنامه، برنامه هفتگی و حضور و غیاب را از یک جا ببینید و مدیریت کنید.</p>
                <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
                    <?php if ($isLoggedIn) { ?>
                        <a href="dashboard.php" class="h-btn solid">رفتن به پنل من</a>
                    <?php } else { ?>
                        <a href="login/login.php" class="h-btn solid">ورود به حساب</a>
                        <a href="register/register.php" class="h-btn">ثبت‌نام دانش‌آموز</a>
                    <?php } ?>
                </div>
            </div>
            <img src="assets/img/study-desk.jpg" alt="میز مطالعه با لپ‌تاپ، کتاب‌ها و دفتر برنامه‌ریزی">
        </div>
    </header>

    <main>
        <section class="container roles" aria-label="کاربران زنگ">
            <div><h3>دانش‌آموز</h3><p>نمره‌ها و کارنامه خودش</p></div>
            <div><h3>معاون آموزشی</h3><p>درس‌ها، برنامه و حضور و غیاب</p></div>
            <div><h3>معاون اجرایی</h3><p>کلاس‌ها، پرونده‌ها و نمرات</p></div>
            <div><h3>مدیر</h3><p>تأیید نهایی و تنظیمات</p></div>
        </section>

        <section class="parallax">
            <div class="parallax-bg" aria-hidden="true"></div>
            <div class="container">
                <h2 class="two-tone"><span>مراحل ثبت‌نام و ورود به</span> پنل دانش‌آموز</h2>
                <ol class="steps">
                    <li><b aria-hidden="true">۱</b><h3>ثبت‌نام</h3><p>فرم ثبت‌نام را با کد ملی و مشخصات خود پر کنید.</p></li>
                    <li><b aria-hidden="true">۲</b><h3>تأیید حساب</h3><p>مدیر یا معاون اجرایی حساب شما را تأیید می‌کند.</p></li>
                    <li><b aria-hidden="true">۳</b><h3>ورود به پنل</h3><p>با کد ملی و رمز عبور وارد شوید.</p></li>
                </ol>
            </div>
        </section>

        <?php if (!$isLoggedIn) { ?>
            <section class="strip">
                <div class="container">
                    <h2>دانش‌آموز هستی و هنوز حساب نداری؟</h2>
                    <a href="register/register.php" class="h-btn solid">ثبت‌نام در زنگ</a>
                </div>
            </section>
        <?php } ?>

        <section class="container features">
            <h2 class="two-tone">امکانات پنل دانش‌آموز <span>در زنگ</span></h2>
            <div class="feature-grid">
                <article><h3>نمرات و کارنامه</h3><p>نمره‌ی هر درس و کارنامه‌ی هر نیم‌سال، با امکان چاپ.</p></article>
                <article><h3>برنامه هفتگی</h3><p>کلاس خود و درس هر زنگ را از شنبه تا چهارشنبه ببینید.</p></article>
                <article><h3>غیبت و تأخیر</h3><p>سابقه‌ی غیبت‌ها را ببینید و برای آن‌ها گواهی بفرستید.</p></article>
            </div>
        </section>
    </main>

    <footer class="app-footer">زنگ، سامانه مدیریت مدرسه</footer>

    <button type="button" class="to-top" aria-label="برگشت به بالا"><span aria-hidden="true">↑</span></button>
    <script src="assets/js/home.js"></script>
</body>

</html>
