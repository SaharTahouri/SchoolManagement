<?php
session_start();
include "../config.php";
include "../functions.php";

// فقط متد POST می‌تواند به این صفحه درخواست بزند
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: login.php");
    exit;
}

// چک کردن این‌که آیا کاربر به‌خاطر تلاش‌های زیاد، موقتاً مسدود شده است یا نه
if (isset($_SESSION["lockUntil"]) && $_SESSION["lockUntil"] > time()) {
    $remainingMinutes = ceil(($_SESSION["lockUntil"] - time()) / 60);
    $_SESSION["errors"] = ["general" => "تعداد تلاش‌های ناموفق زیاد بوده است. " . $remainingMinutes . " دقیقه دیگر دوباره تلاش کنید."];
    header("location: login.php");
    exit;
}

$loginNationalCode = toEnglishDigits(postValue("nationalCode"));
$loginPassword = postValue("password", false);

$errors = [];

if (strlen($loginNationalCode) != 10 || !is_numeric($loginNationalCode)) {
    $errors["nationalCode"] = "کد ملی باید ۱۰ رقم باشد.";
}

if ($loginPassword === "") {
    $errors["password"] = "رمز عبور را وارد کنید.";
}

if (count($errors) > 0) {
    $_SESSION["errors"] = $errors;
    $_SESSION["old"] = ["nationalCode" => $loginNationalCode];
    header("location: login.php");
    exit;
}

$conn = new mysqli($server, $user, $password, $database);
$conn->set_charset("utf8mb4");

$stm = $conn->prepare("SELECT id, firstName, lastName, password, role, status FROM users WHERE nationalCode=?");
$stm->bind_param("s", $loginNationalCode);
$stm->execute();
$result = $stm->get_result();
$account = $result->fetch_assoc();
$stm->close();
$conn->close();

// چک کردن این‌که حساب وجود نداشته باشد و پسورد نادرست باشد
if ($account === null || !password_verify($loginPassword, $account["password"])) {
    $failedAttempts = 0;
    if (isset($_SESSION["failedAttempts"])) {
        $failedAttempts = $_SESSION["failedAttempts"];
    }
    $failedAttempts++;

    // بعدار ۵ تلاش ناموفق، برای ۵ دفیفه کاربر را مسدود می‌کند
    if ($failedAttempts >= 5) {
        $_SESSION["lockUntil"] = time() + 5 * 60;
        $failedAttempts = 0;
    }
    $_SESSION["failedAttempts"] = $failedAttempts;

    $_SESSION["errors"] = ["general" => "کد ملی یا رمز عبور اشتباه است."];
    $_SESSION["old"] = ["nationalCode" => $loginNationalCode];
    header("location: login.php");
    exit;
}

// اگر حساب غیرفعال باشد
if ($account["status"] !== "active") {
    $statusMessages = [
        "pending" => "ثبت‌نام شما هنوز تأیید نشده است. لطفاً منتظر تأیید مدیر یا معاون اجرایی باشید.",
        "rejected" => "ثبت‌نام شما رد شده است.",
        "inactive" => "حساب کاربری شما غیرفعال است."
    ];
    $_SESSION["errors"] = ["general" => $statusMessages[$account["status"]]];
    header("location: login.php");
    exit;
}

// ورود موفق: تعداد تلاش‌های ناموفق و مسدود شدن کاربر، ریست می‌شوند
session_regenerate_id(true);
unset($_SESSION["failedAttempts"]);
unset($_SESSION["lockUntil"]);

$_SESSION["userId"] = $account["id"];
$_SESSION["role"] = $account["role"];
$_SESSION["fullName"] = $account["firstName"] . " " . $account["lastName"];

header("location: ../index.php");
exit;
