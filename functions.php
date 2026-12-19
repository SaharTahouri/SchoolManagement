<?php

define("BASE_URL", "/school/");

// convert persian & arabic digits to english
function toEnglishDigits($text)
{
    $persian = ["۰", "۱", "۲", "۳", "۴", "۵", "۶", "۷", "۸", "۹"];
    $arabic = ["٠", "١", "٢", "٣", "٤", "٥", "٦", "٧", "٨", "٩"];
    $english = ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"];

    $text = str_replace($persian, $english, $text);
    $text = str_replace($arabic, $english, $text);
    return $text;
}

// check if input value is set (optionally trim whitespace)
function postValue($name, $trim = true)
{
    if (!isset($_POST[$name]) || !is_string($_POST[$name])) {
        return "";
    }
    if ($trim) {
        return trim($_POST[$name]);
    }
    return $_POST[$name];
}

// checksum of national code
function isValidNationalCode($code)
{
    if (!preg_match('/^\d{10}$/', $code)) {
        return false;
    }
    // national code like 1111111111 aren't valid
    if (preg_match('/^(\d)\1{9}$/', $code)) {
        return false;
    }

    $sum = 0;
    for ($i = 0; $i < 9; $i++) {
        $sum += $code[$i] * (10 - $i);
    }
    $remainder = $sum % 11;
    $checkDigit = (int)$code[9];

    if ($remainder < 2) {
        return $checkDigit == $remainder;
    }
    return $checkDigit == 11 - $remainder;
}

// create icon from icons.php
function icon($name, $extraClass = "")
{
    return '<svg class="icon ' . $extraClass . '" aria-hidden="true"><use href="#i-' . $name . '"></use></svg>';
}

// show error message for a specific field
function showError($errors, $field)
{
    if (isset($errors[$field])) {
        echo '<div class="field-error">' . icon("alert") . '<span>' . htmlspecialchars($errors[$field]) . '</span></div>';
    }
}

// add "is-invalid" class to input field if there's an error
function inputClass($errors, $field)
{
    if (isset($errors[$field])) {
        return "form-control is-invalid";
    }
    return "form-control";
}

// get old value to repopulate after validation error
function oldValue($old, $field)
{
    if (isset($old[$field])) {
        return htmlspecialchars($old[$field]);
    }
    return "";
}

// persian role title
function roleTitle($role)
{
    $titles = [
        "principal" => "مدیر مدرسه",
        "academic_vp" => "معاون آموزشی",
        "executive_vp" => "معاون اجرایی",
        "student" => "دانش‌آموز"
    ];
    return $titles[$role];
}

// ===== سحر =====
define("PASS_SCORE", 10);
define("WEAK_AVERAGE", 12);

function logActivity(mysqli $conn, string $action, string $details = ""): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $userId  = isset($_SESSION["userId"]) ? (int)$_SESSION["userId"] : null;
    $action  = mb_substr($action, 0, 100);
    $details = mb_substr($details, 0, 255);

    $stmt = $conn->prepare("INSERT INTO activity_log (userId, action, details) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $action, $details);
    $stmt->execute();
    $stmt->close();
}