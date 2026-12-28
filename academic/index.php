<?php
require_once "../guard.php";
requireRole(["academic_vp"]);

// Absences recorded for today
$today = date("Y-m-d");
$stm = $conn->prepare("SELECT COUNT(*) AS total FROM attendance WHERE attendanceDate = ? AND status = 'absent'");
$stm->bind_param("s", $today);
$stm->execute();
$todayAbsences = (int)$stm->get_result()->fetch_assoc()["total"];
$stm->close();

// Certificates waiting for review
$pendingCerts = (int)$conn->query("SELECT COUNT(*) AS total FROM absence_justifications WHERE status = 'pending'")->fetch_assoc()["total"];

$classCount = (int)$conn->query("SELECT COUNT(*) AS total FROM classes")->fetch_assoc()["total"];

$pageTitle = "داشبورد معاون آموزشی";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">خوش آمدید، <?php echo htmlspecialchars($_SESSION["fullName"]); ?></h1>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">غیبت‌های امروز</div>
            <div class="h5 mb-0"><?php echo $todayAbsences; ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">گواهی‌های در انتظار</div>
            <div class="h5 mb-2"><?php echo $pendingCerts; ?></div>
            <a href="justifications.php" class="btn btn-sm btn-outline-primary">بررسی</a>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">تعداد کلاس‌ها</div>
            <div class="h5 mb-0"><?php echo $classCount; ?></div>
        </div></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <h2 class="h6 mb-3">دسترسی سریع</h2>
        <div class="d-flex flex-wrap gap-2">
            <a href="courses.php" class="btn btn-outline-primary">دروس</a>
            <a href="assignments.php" class="btn btn-outline-primary">تخصیص معلم</a>
            <a href="schedule.php" class="btn btn-outline-primary">برنامه هفتگی</a>
            <a href="attendance.php" class="btn btn-outline-primary">حضور و غیاب</a>
            <a href="analysis.php" class="btn btn-outline-primary">تحلیل تحصیلی</a>
            <a href="../shared/announcements.php" class="btn btn-outline-primary">اطلاعیه‌ها</a>
        </div>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
