<?php
require_once "../guard.php";
requireRole(["student"]);

// The student id always comes from the session
$studentId = (int)$_SESSION["userId"];

// Class of the student
$stm = $conn->prepare("SELECT c.name AS className, g.name AS gradeName
    FROM student_profiles sp
    JOIN classes c ON c.id = sp.classId
    JOIN grade_levels g ON g.id = c.gradeLevelId
    WHERE sp.userId = ?");
$stm->bind_param("i", $studentId);
$stm->execute();
$class = $stm->get_result()->fetch_assoc();
$stm->close();

// Number of absences and lateness
$stm = $conn->prepare("SELECT
        SUM(status = 'absent') AS absences,
        SUM(status = 'late') AS lates
    FROM attendance WHERE studentId = ?");
$stm->bind_param("i", $studentId);
$stm->execute();
$counts = $stm->get_result()->fetch_assoc();
$stm->close();
$absences = (int)$counts["absences"];
$lates = (int)$counts["lates"];

// Last 3 announcements
$stm = $conn->prepare("SELECT title, createdAt FROM announcements
    WHERE targetRole = 'all' OR targetRole = 'student'
    ORDER BY createdAt DESC, id DESC LIMIT 3");
$stm->execute();
$result = $stm->get_result();
$news = [];
while ($row = $result->fetch_assoc()) {
    $news[] = $row;
}
$stm->close();

$pageTitle = "داشبورد دانش‌آموز";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">خوش آمدید، <?php echo htmlspecialchars($_SESSION["fullName"]); ?></h1>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">کلاس</div>
            <div class="h5 mb-0">
                <?php echo ($class !== null) ? htmlspecialchars($class["gradeName"] . " - " . $class["className"]) : "تعیین نشده"; ?>
            </div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">تعداد غیبت</div>
            <div class="h5 mb-0"><?php echo $absences; ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">تعداد تأخیر</div>
            <div class="h5 mb-0"><?php echo $lates; ?></div>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h2 class="h6 mb-3">آخرین اطلاعیه‌ها</h2>
            <?php if (count($news) === 0) { ?>
                <p class="text-muted mb-0">اطلاعیه‌ای وجود ندارد.</p>
            <?php } ?>
            <?php foreach ($news as $item) { ?>
                <div class="mb-2">
                    <?php echo htmlspecialchars($item["title"]); ?>
                    <small class="text-muted">(<?php echo htmlspecialchars(jalaliDate($item["createdAt"])); ?>)</small>
                </div>
            <?php } ?>
            <a href="../shared/announcements.php" class="btn btn-sm btn-outline-primary mt-2">همه اطلاعیه‌ها</a>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm h-100"><div class="card-body">
            <h2 class="h6 mb-3">دسترسی سریع</h2>
            <div class="d-flex flex-wrap gap-2">
                <a href="class.php" class="btn btn-outline-primary">کلاس و برنامه</a>
                <a href="grades.php" class="btn btn-outline-primary">نمرات</a>
                <a href="report-card.php" class="btn btn-outline-primary">کارنامه</a>
                <a href="attendance.php" class="btn btn-outline-primary">غیبت و تأخیر</a>
                <a href="profile.php" class="btn btn-outline-primary">مشخصات</a>
            </div>
        </div></div>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
