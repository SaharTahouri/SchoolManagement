<?php
session_start();
include "../config.php";
include "../functions.php";

// only POST requests are accepted
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: login.php");
    exit;
}

// check if the user is temporarily locked out because of too many failed attempts
if (isset($_SESSION["lockUntil"]) && $_SESSION["lockUntil"] > time()) {
    $remainingMinutes = ceil(($_SESSION["lockUntil"] - time()) / 60);
    $_SESSION["errors"] = ["general" => "تعداد تلاش‌های ناموفق زیاد بوده است. " . $remainingMinutes . " دقیقه دیگر دوباره تلاش کنید."];
    header("location: login.php");
    exit;
}

$loginNationalCode = toEnglishDigits(postValue("nationalCode"));
$loginPassword = postValue("password", false);

$errors = [];

if (!preg_match('/^\d{10}$/', $loginNationalCode)) {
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

// check if the account exists and the password is correct
if ($account === null || !password_verify($loginPassword, $account["password"])) {
    $failedAttempts = 0;
    if (isset($_SESSION["failedAttempts"])) {
        $failedAttempts = $_SESSION["failedAttempts"];
    }
    $failedAttempts++;

    // lock out for 5 minutes after 5 failed attempts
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

// check if the account is active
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

// successful login, reset failed attempts and lockout
session_regenerate_id(true);
unset($_SESSION["failedAttempts"]);
unset($_SESSION["lockUntil"]);

$_SESSION["userId"] = $account["id"];
$_SESSION["role"] = $account["role"];
$_SESSION["fullName"] = $account["firstName"] . " " . $account["lastName"];

header("location: ../dashboard.php");
exit;
