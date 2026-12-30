<?php
session_start();
include "../config.php";
include "../functions.php";

// فقط متد POST می‌تواند به این صفحه درخواست بزند
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: register.php");
    exit;
}

$firstName = postValue("firstName");
$lastName = postValue("lastName");
$fatherName = postValue("fatherName");
$phoneNumber = toEnglishDigits(postValue("phoneNumber"));
$nationalCode = toEnglishDigits(postValue("nationalCode"));
$userPassword = postValue("password", false);
$repeatPassword = postValue("repeatPassword", false);

$conn = new mysqli($server, $user, $password, $database);
$conn->set_charset("utf8mb4");

$errors = [];
$namePattern = '/^[\x{0600}-\x{06FF}\x{200C}\s]{2,50}$/u';

if (!preg_match($namePattern, $firstName)) {
    $errors["firstName"] = "نام باید فارسی و بین ۲ تا ۵۰ حرف باشد.";
}

if (!preg_match($namePattern, $lastName)) {
    $errors["lastName"] = "نام خانوادگی باید فارسی و بین ۲ تا ۵۰ حرف باشد.";
}

if (!preg_match($namePattern, $fatherName)) {
    $errors["fatherName"] = "نام پدر باید فارسی و بین ۲ تا ۵۰ حرف باشد.";
}

if (!preg_match('/^09\d{9}$/', $phoneNumber)) {
    $errors["phoneNumber"] = "شماره تلفن باید ۱۱ رقم باشد و با ۰۹ شروع شود.";
}

if (!isValidNationalCode($nationalCode)) {
    $errors["nationalCode"] = "کد ملی نامعتبر است.";
} else {
    // آیا کد ملی از قبل وجود دارد
    $stm = $conn->prepare("SELECT id FROM users WHERE nationalCode=?");
    $stm->bind_param("s", $nationalCode);
    $stm->execute();
    $result = $stm->get_result();
    if ($result->num_rows > 0) {
        $errors["nationalCode"] = "این کد ملی قبلاً ثبت‌نام شده است.";
    }
    $stm->close();
}

if (
    mb_strlen($userPassword) < 8 ||
    !preg_match('/[a-z]/', $userPassword) ||
    !preg_match('/[A-Z]/', $userPassword) ||
    !preg_match('/\d/', $userPassword) ||
    !preg_match('/[^a-zA-Z\d]/', $userPassword)
) {
    $errors["password"] = "رمز عبور باید حداقل ۸ کاراکتر و شامل حرف کوچک، حرف بزرگ، عدد و یک کاراکتر خاص باشد.";
}

if ($userPassword !== $repeatPassword) {
    $errors["repeatPassword"] = "تکرار رمز عبور با رمز عبور یکسان نیست.";
}

// اگر خطای اعتبارسنجی وجود داشته باشد، به صفحهٔ ثبت‌نام برمی‌گردد
if (count($errors) > 0) {
    $_SESSION["errors"] = $errors;
    $_SESSION["old"] = [
        "firstName" => $firstName,
        "lastName" => $lastName,
        "fatherName" => $fatherName,
        "phoneNumber" => $phoneNumber,
        "nationalCode" => $nationalCode
    ];
    $conn->close();
    header("location: register.php");
    exit;
}

// ذخیره کردن کاربر در دیتابیس (با نقش دانش‌آموز و وضعیت (status) pending)
$hashedPassword = password_hash($userPassword, PASSWORD_DEFAULT);

$stm = $conn->prepare("INSERT INTO users (nationalCode, firstName, lastName, fatherName, phoneNumber, password, role, status) VALUES (?, ?, ?, ?, ?, ?, 'student', 'pending')");
$stm->bind_param("ssssss", $nationalCode, $firstName, $lastName, $fatherName, $phoneNumber, $hashedPassword);
$stm->execute();
$stm->close();
$conn->close();

$_SESSION["success"] = "ثبت‌نام شما انجام شد. پس از تأیید مدیر یا معاون اجرایی می‌توانید وارد شوید.";
header("location: ../login/login.php");
exit;
