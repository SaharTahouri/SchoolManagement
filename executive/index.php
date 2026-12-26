<?php
require_once "../guard.php";
requireRole(["executive_vp"]);

$settings = getSettings($conn);
$term = $settings["currentTerm"];

// ---------- Numbers of the cards ----------
$studentCount = countFrom($conn, "SELECT COUNT(*) AS total FROM users WHERE role='student' AND status='active'");
$noClassCount = countFrom($conn, "SELECT COUNT(*) AS total FROM users u JOIN student_profiles sp ON sp.userId = u.id WHERE u.role='student' AND u.status='active' AND sp.classId IS NULL");
$pendingCount = countFrom($conn, "SELECT COUNT(*) AS total FROM users WHERE role='student' AND status='pending'");
$classCount = countFrom($conn, "SELECT COUNT(*) AS total FROM classes");
$fullClassCount = countFrom($conn, "SELECT COUNT(*) AS total FROM classes c WHERE (SELECT COUNT(*) FROM student_profiles sp WHERE sp.classId = c.id) >= c.capacity");
$teacherCount = countFrom($conn, "SELECT COUNT(*) AS total FROM teachers");
$noTeacherCount = countFrom($conn, "SELECT COUNT(*) AS total FROM class_courses WHERE teacherId IS NULL");
$gradeCount = countFromTerm($conn, "SELECT COUNT(*) AS total FROM grades WHERE term=?", $term);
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
        "title" => "دانش‌آموزان بدون کلاس",
        "value" => $noClassCount,
        "note" => ($noClassCount > 0) ? "تعیین کلاس" : "همه کلاس دارند",
        "link" => "executive/students.php?classId=none",
        "color" => ($noClassCount > 0) ? "warning" : "success",
        "icon" => "alert"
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
        "title" => "کلاس‌ها",
        "value" => $classCount,
        "note" => "کلاس‌های پر: " . $fullClassCount,
        "link" => "executive/classes.php",
        "color" => "info",
        "icon" => "users"
    ],
    [
        "title" => "معلمان",
        "value" => $teacherCount,
        "note" => "درس‌های بدون معلم: " . $noTeacherCount,
        "link" => "executive/teachers.php",
        "color" => ($noTeacherCount > 0) ? "warning" : "secondary",
        "icon" => "user"
    ],
    [
        "title" => "نمره‌های ثبت‌شده",
        "value" => $gradeCount,
        "note" => termTitle($term) . " - کلاس‌های تأیید نهایی‌شده: " . $approvedClasses . " از " . $classCount,
        "link" => "executive/grades.php",
        "color" => "success",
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