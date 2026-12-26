<?php
require_once "../guard.php";
requireRole(["principal"]);

$settings = getSettings($conn);
$term = $settings["currentTerm"];

// ---------- Numbers of the cards ----------
$studentCount = countFrom($conn, "SELECT COUNT(*) AS total FROM users WHERE role='student' AND status='active'");
$classCount = countFrom($conn, "SELECT COUNT(*) AS total FROM classes");
$pendingCount = countFrom($conn, "SELECT COUNT(*) AS total FROM users WHERE role='student' AND status='pending'");
$absentToday = countFrom($conn, "SELECT COUNT(*) AS total FROM attendance WHERE attendanceDate = CURDATE() AND status='absent'");
$lateToday = countFrom($conn, "SELECT COUNT(*) AS total FROM attendance WHERE attendanceDate = CURDATE() AND status='late'");
$pendingCertificates = countFrom($conn, "SELECT COUNT(*) AS total FROM absence_justifications WHERE status='pending'");
$staffCount = countFrom($conn, "SELECT COUNT(*) AS total FROM users WHERE role IN ('academic_vp', 'executive_vp') AND status='active'");
$approvedClasses = countFromTerm($conn, "SELECT COUNT(*) AS total FROM term_status WHERE term=? AND status='approved'", $term);

// every card: title, number, small note, link, color, icon
$cards = [
    [
        "title" => "دانش‌آموزان فعال",
        "value" => $studentCount,
        "note" => "مشاهده‌ی پرونده‌ها",
        "link" => "executive/students.php",
        "color" => "primary",
        "icon" => "id"
    ],
    [
        "title" => "کلاس‌ها",
        "value" => $classCount,
        "note" => "مشاهده‌ی کلاس‌ها",
        "link" => "executive/classes.php",
        "color" => "info",
        "icon" => "users"
    ],
    [
        "title" => "ثبت‌نام در انتظار تأیید",
        "value" => $pendingCount,
        "note" => ($pendingCount > 0) ? "بررسی و تأیید" : "موردی در انتظار نیست",
        "link" => "shared/approvals.php",
        "color" => ($pendingCount > 0) ? "warning" : "success",
        "icon" => "check"
    ],
    [
        "title" => "غیبت‌های امروز",
        "value" => $absentToday,
        "note" => "تأخیر امروز: " . $lateToday,
        "link" => "academic/attendance.php",
        "color" => ($absentToday > 0) ? "danger" : "secondary",
        "icon" => "alert"
    ],
    [
        "title" => "گواهی‌های در انتظار بررسی",
        "value" => $pendingCertificates,
        "note" => "گواهی‌های ارسال‌شده برای غیبت",
        "link" => "academic/justifications.php",
        "color" => ($pendingCertificates > 0) ? "warning" : "secondary",
        "icon" => "alert"
    ],
    [
        "title" => "حساب‌های معاون فعال",
        "value" => $staffCount,
        "note" => "مدیریت حساب‌ها",
        "link" => "principal/staff.php",
        "color" => "secondary",
        "icon" => "shield"
    ],
    [
        "title" => "نمرات تأیید نهایی‌شده",
        "value" => $approvedClasses . " از " . $classCount,
        "note" => "کلاس در " . termTitle($term),
        "link" => "principal/term-status.php",
        "color" => ($classCount > 0 && $approvedClasses === $classCount) ? "success" : "warning",
        "icon" => "cap"
    ]
];

$pageTitle = "داشبورد";
include "../includes/header.php";
?>

<section class="hero-card gradient-surface mb-4">
    <p class="mb-1 opacity-75">خوش آمدید</p>
    <h1 class="fw-bold mb-0"><?php echo htmlspecialchars($_SESSION["fullName"]); ?></h1>
    <span class="role-badge"><?php echo roleTitle($_SESSION["role"]); ?></span>
    <p class="mt-3 mb-0 opacity-75">
        <?php echo htmlspecialchars($settings["schoolName"]); ?>
        - سال تحصیلی <?php echo htmlspecialchars($settings["academicYear"]); ?>
        - <?php echo termTitle($term); ?>
    </p>
</section>

<div class="row g-3">
    <?php foreach ($cards as $card) { ?>
        <div class="col-sm-6 col-xl-4">
            <a href="<?php echo BASE_URL . $card["link"]; ?>" class="text-decoration-none text-reset d-block h-100">
                <div class="card shadow-sm h-100" style="border-inline-start: 4px solid var(--bs-<?php echo $card["color"]; ?>);">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <span class="text-muted small"><?php echo htmlspecialchars($card["title"]); ?></span>
                            <span class="text-<?php echo $card["color"]; ?>"><?php echo icon($card["icon"]); ?></span>
                        </div>
                        <div class="display-6 fw-bold my-1"><?php echo htmlspecialchars((string)$card["value"]); ?></div>
                        <div class="text-muted small"><?php echo htmlspecialchars($card["note"]); ?></div>
                    </div>
                </div>
            </a>
        </div>
    <?php } ?>
</div>

<?php include "../includes/footer.php"; ?>