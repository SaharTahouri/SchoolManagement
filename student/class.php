<?php
require_once "../guard.php";
requireRole(["student"]);

$studentId = (int)$_SESSION["userId"];
$days = ["شنبه", "یکشنبه", "دوشنبه", "سه‌شنبه", "چهارشنبه"];
$periodCount = 3;

$stm = $conn->prepare("SELECT sp.classId, c.name AS className, g.name AS gradeName
    FROM student_profiles sp
    JOIN classes c ON c.id = sp.classId
    JOIN grade_levels g ON g.id = c.gradeLevelId
    WHERE sp.userId = ?");
$stm->bind_param("i", $studentId);
$stm->execute();
$class = $stm->get_result()->fetch_assoc();
$stm->close();

$courses = [];
$schedule = [];

if ($class !== null) {
    $classId = (int)$class["classId"];

    $stm = $conn->prepare("SELECT co.name, co.coefficient, t.firstName, t.lastName
        FROM class_courses cc
        JOIN courses co ON co.id = cc.courseId
        LEFT JOIN teachers t ON t.id = cc.teacherId
        WHERE cc.classId = ?
        ORDER BY co.name");
    $stm->bind_param("i", $classId);
    $stm->execute();
    $result = $stm->get_result();
    while ($row = $result->fetch_assoc()) {
        $courses[] = $row;
    }
    $stm->close();

    $stm = $conn->prepare("SELECT s.dayOfWeek, s.period, co.name
        FROM schedule s
        JOIN class_courses cc ON cc.id = s.classCourseId
        JOIN courses co ON co.id = cc.courseId
        WHERE s.classId = ?");
    $stm->bind_param("i", $classId);
    $stm->execute();
    $result = $stm->get_result();
    while ($row = $result->fetch_assoc()) {
        $schedule[(int)$row["dayOfWeek"]][(int)$row["period"]] = $row["name"];
    }
    $stm->close();
}

$pageTitle = "کلاس من";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">کلاس من</h1>

<?php if ($class === null) { ?>
    <p class="text-muted">هنوز کلاسی برای شما تعیین نشده است.</p>
<?php } else { ?>
    <p class="mb-4"><?php echo htmlspecialchars($class["gradeName"] . " - " . $class["className"]); ?></p>

    <div class="card shadow-sm mb-4">
        <div class="card-body table-responsive">
            <h2 class="h6 mb-3">دروس و معلمان</h2>
            <table class="table align-middle mb-0">
                <thead><tr><th>درس</th><th>ضریب</th><th>معلم</th></tr></thead>
                <tbody>
                    <?php if (count($courses) === 0) { ?>
                        <tr><td colspan="3" class="text-muted">درسی ثبت نشده است.</td></tr>
                    <?php } ?>
                    <?php foreach ($courses as $course) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($course["name"]); ?></td>
                            <td><?php echo (float)$course["coefficient"]; ?></td>
                            <td><?php echo ($course["firstName"] !== null) ? htmlspecialchars($course["firstName"] . " " . $course["lastName"]) : "—"; ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <h2 class="h6 mb-3">برنامه هفتگی</h2>
            <table class="table table-bordered text-center align-middle mb-0">
                <thead>
                    <tr>
                        <th>روز</th>
                        <?php for ($p = 1; $p <= $periodCount; $p++) { ?>
                            <th>زنگ <?php echo $p; ?></th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($d = 0; $d < count($days); $d++) { ?>
                        <tr>
                            <th><?php echo $days[$d]; ?></th>
                            <?php for ($p = 1; $p <= $periodCount; $p++) { ?>
                                <td><?php echo isset($schedule[$d][$p]) ? htmlspecialchars($schedule[$d][$p]) : "—"; ?></td>
                            <?php } ?>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
<?php } ?>

<?php include "../includes/footer.php"; ?>
