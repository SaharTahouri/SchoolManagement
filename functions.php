<?php

// مسیر مطلق پروژه روی دیسک (برای include, uploads, is_file...)
// Example: C:/xampp/htdocs/school
define("BASE_PATH", str_replace("\\", "/", __DIR__));

// آدرس پوشهٔ پروژه در مرورگر (برای links, css, redirects)
// Example: /school/
$docRoot = str_replace("\\", "/", realpath($_SERVER["DOCUMENT_ROOT"]));
define("BASE_URL", substr(BASE_PATH, strlen($docRoot)) . "/");

// پوشهٔ گواهی‌های آپلودشده
define("CERTIFICATE_PATH", BASE_PATH . "/uploads/certificates/");

// تبدیل اعداد فارسی و عربی به انگلیسی
function toEnglishDigits($text)
{
    $persian = ["۰", "۱", "۲", "۳", "۴", "۵", "۶", "۷", "۸", "۹"];
    $arabic = ["٠", "١", "٢", "٣", "٤", "٥", "٦", "٧", "٨", "٩"];
    $english = ["0", "1", "2", "3", "4", "5", "6", "7", "8", "9"];

    $text = str_replace($persian, $english, $text);
    $text = str_replace($arabic, $english, $text);
    return $text;
}

// آیا مقدار isset شده است (همراه با trim اختیازی)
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

// checksum کد ملی
function isValidNationalCode($code)
{
    if (strlen($code) != 10 || !is_numeric($code) || $code == str_repeat($code[0], 10)) {
        return false;
    }

    $sum = 0;

    for ($i = 0; $i < 9; $i++) {
        $sum += (int)$code[$i] * (10 - $i);
    }

    $remainder = $sum % 11;

    if ($remainder < 2) {
        return (int)$code[9] == $remainder;
    } else {
        return (int)$code[9] == 11 - $remainder;
    }
}

// ساخت آیکون از فایل icons.php
function icon($name, $extraClass = "")
{
    return '<svg class="icon ' . $extraClass . '" aria-hidden="true"><use href="#i-' . $name . '"></use></svg>';
}

// نمایش پیغام خطا برای یک فیلد خاص
function showError($errors, $field)
{
    if (isset($errors[$field])) {
        echo '<div class="field-error">' . icon("alert") . '<span>' . htmlspecialchars($errors[$field]) . '</span></div>';
    }
}

// افزودن کلاس "is-invalid" به اینپوت درصورت وجود خطا
function inputClass($errors, $field)
{
    if (isset($errors[$field])) {
        return "form-control is-invalid";
    }
    return "form-control";
}

// مقدار قبلی اینپوت را بعداز رفرش و خطا، دوباره در اینپوت قرار می‌دهد
function oldValue($old, $field)
{
    if (isset($old[$field])) {
        return htmlspecialchars($old[$field]);
    }
    return "";
}

// تبدیل نقش‌ها به فارسی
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

function logActivity(mysqli $conn, string $action, string $details = "")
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

// پسورد رندوم ۸ کاراکتری
function generatePassword()
{
    $characters = [
        "abcdefghijklmnopqrstuvwxyz",
        "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
        "0123456789",
        "!@#&*_?"
    ];

    $generatedPass = "";

    foreach ($characters as $cat) {
        $generatedPass .= str_shuffle($cat)[0];
    }

    $allChars = implode("", $characters);
    for ($i = 0; $i < 4; $i++) {
        $generatedPass .= str_shuffle($allChars)[0];
    }

    return str_shuffle($generatedPass);
}

// تنظیمات مدرسه (یک ردیف: id = 1)
function getSettings($conn)
{
    $result = $conn->query("SELECT schoolName, academicYear, currentTerm FROM settings WHERE id=1");
    $settings = $result->fetch_assoc();

    if ($settings === null) {
        return ["schoolName" => "", "academicYear" => "", "currentTerm" => "first"];
    }
    return $settings;
}

// نام فارسی برای هر نیم‌سال
function termTitle($term)
{
    if ($term === "first") {
        return "نیم‌سال اول";
    }
    if ($term === "second") {
        return "نیم‌سال دوم";
    }
    return "";
}

// true if the grades of this class are final (approved by the principal) in this term
function isTermApproved($conn, $classId, $term)
{
    $stm = $conn->prepare("SELECT status FROM term_status WHERE classId=? AND term=?");
    $stm->bind_param("is", $classId, $term);
    $stm->execute();
    $row = $stm->get_result()->fetch_assoc();
    $stm->close();

    return ($row !== null && $row["status"] === "approved");
}

// a number like 15.5 or 12 (without useless zeros); empty text if there is no number
function formatScore($value)
{
    if ($value === null) {
        return "";
    }
    return rtrim(rtrim(number_format($value, 2, ".", ""), "0"), ".");
}

// Report card of one student in one term.
// Returns null if the student does not exist or does not have a class yet.
// The result has: student (name, class...), term, approved (final approval of the term),
// rows (course, coefficient, teacher, score), average (weighted), passed, gradedCount, courseCount, complete
function getReportCard($conn, $studentId, $term)
{
    $stm = $conn->prepare("SELECT u.id, u.firstName, u.lastName, u.fatherName, u.nationalCode,
        sp.classId, c.name AS className, g.name AS gradeName
        FROM users u
        JOIN student_profiles sp ON sp.userId = u.id
        JOIN classes c ON c.id = sp.classId
        JOIN grade_levels g ON g.id = c.gradeLevelId
        WHERE u.id=? AND u.role='student'");
    $stm->bind_param("i", $studentId);
    $stm->execute();
    $student = $stm->get_result()->fetch_assoc();
    $stm->close();

    if ($student === null) {
        return null;
    }

    // all courses of the class of the student, with the grade of this term (if there is one)
    $stm = $conn->prepare("SELECT co.name AS courseName, co.coefficient, t.firstName AS teacherFirstName, t.lastName AS teacherLastName, gr.score
        FROM class_courses cc
        JOIN courses co ON co.id = cc.courseId
        LEFT JOIN teachers t ON t.id = cc.teacherId
        LEFT JOIN grades gr ON gr.classCourseId = cc.id AND gr.studentId = ? AND gr.term = ?
        WHERE cc.classId = ?
        ORDER BY co.name");
    $stm->bind_param("isi", $studentId, $term, $student["classId"]);
    $stm->execute();
    $result = $stm->get_result();

    $rows = [];
    $weightedSum = 0;
    $coefficientSum = 0;
    $gradedCount = 0;

    while ($row = $result->fetch_assoc()) {
        $score = ($row["score"] === null) ? null : (float)$row["score"];
        $coefficient = (float)$row["coefficient"];

        $teacherName = "";
        if ($row["teacherFirstName"] !== null) {
            $teacherName = $row["teacherFirstName"] . " " . $row["teacherLastName"];
        }

        // only the courses that have a grade are used for the average
        if ($score !== null) {
            $weightedSum += $score * $coefficient;
            $coefficientSum += $coefficient;
            $gradedCount++;
        }

        $rows[] = [
            "courseName" => $row["courseName"],
            "coefficient" => $coefficient,
            "teacherName" => $teacherName,
            "score" => $score
        ];
    }
    $stm->close();

    $average = null;
    $passed = null;
    if ($coefficientSum > 0) {
        $average = round($weightedSum / $coefficientSum, 2);
        $passed = ($average >= PASS_SCORE);
    }

    return [
        "student" => $student,
        "term" => $term,
        "approved" => isTermApproved($conn, (int)$student["classId"], $term),
        "rows" => $rows,
        "average" => $average,
        "passed" => $passed,
        "gradedCount" => $gradedCount,
        "courseCount" => count($rows),
        "complete" => (count($rows) > 0 && $gradedCount === count($rows))
    ];
}

// date and time (like 2026-12-19 14:30:05) in the Jalali calendar: 1405/09/28 14:30:05
function jalaliDateTime($dateTime)
{
    $date = jalaliDate($dateTime);
    if ($date === "") {
        return "";
    }
    return $date . " " . substr($dateTime, 11, 8);
}

// اجرای کوئری‌های دریافت تعداد ردیف‌ها
function countFrom($conn, $sql)
{
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return (int)$row["total"];
}

// the same, but the query has one "?" for the term ("first" or "second")
function countFromTerm($conn, $sql, $term)
{
    $stm = $conn->prepare($sql);
    $stm->bind_param("s", $term);
    $stm->execute();
    $row = $stm->get_result()->fetch_assoc();
    $stm->close();
    return (int)$row["total"];
}

//========کیمیا==========
// تبدیل تاریخ میلادی (مثل 2026-12-19) به شمسی (مثل 1405/09/28)
function jalaliDate($gregorianDate)
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $gregorianDate, $parts)) {
        return "";
    }
    $gy = (int)$parts[1];
    $gm = (int)$parts[2];
    $gd = (int)$parts[3];

    $daysBeforeMonth = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];

    if ($gy > 1600) {
        $jy = 979;
        $gy -= 1600;
    } else {
        $jy = 0;
        $gy -= 621;
    }

    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) - 80 + $gd + $daysBeforeMonth[$gm - 1];

    $jy += 33 * intdiv($days, 12053);
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;

    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }

    if ($days < 186) {
        $jm = 1 + intdiv($days, 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + intdiv($days - 186, 30);
        $jd = 1 + (($days - 186) % 30);
    }

    return sprintf("%04d/%02d/%02d", $jy, $jm, $jd);
}

// ذخیره پیام (success یا error) تا در صفحه بعد نمایش داده شود
function setFlash($type, $message)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION["flash"] = ["type" => $type, "message" => $message];
}

// گرفتن پیام ذخیره‌شده (فقط یک بار؛ بعد از خواندن پاک می‌شود)
function getFlash()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION["flash"])) {
        return null;
    }
    $flash = $_SESSION["flash"];
    unset($_SESSION["flash"]);
    return $flash;
}
