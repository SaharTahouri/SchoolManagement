<?php
require_once "../guard.php";
requireRole(["academic_vp", "principal", "executive_vp"]);

// Load all classes with their grade level name
$classes = [];
$result = $conn->query("SELECT cl.id, cl.name, g.name AS gradeName FROM classes cl JOIN grade_levels g ON g.id = cl.gradeLevelId ORDER BY g.id, cl.name");
while ($row = $result->fetch_assoc()) {
    $classes[] = $row;
}

// Selected class
$requestedId = isset($_GET["classId"]) ? (int)$_GET["classId"] : 0;
$selectedClass = null;
foreach ($classes as $class) {
    if ((int)$class["id"] === $requestedId) {
        $selectedClass = $class;
    }
}
$classId = ($selectedClass !== null) ? (int)$selectedClass["id"] : 0;

// Selected term (default: the current term of the school)
$terms = ["first" => "نیم‌سال اول", "second" => "نیم‌سال دوم"];
$settingsRow = $conn->query("SELECT currentTerm FROM settings LIMIT 1")->fetch_assoc();
$term = ($settingsRow !== null) ? $settingsRow["currentTerm"] : "first";
if (isset($_GET["term"]) && is_string($_GET["term"]) && isset($terms[$_GET["term"]])) {
    $term = $_GET["term"];
}

$courseStats = [];
$weakStudents = [];
$studentCount = 0;

if ($selectedClass !== null) {
    // Average, max and min of every course of the class
    $stm = $conn->prepare("SELECT co.name, co.coefficient, AVG(gr.score) AS avgScore, MAX(gr.score) AS maxScore, MIN(gr.score) AS minScore, COUNT(gr.id) AS total
        FROM class_courses cc
        JOIN courses co ON co.id = cc.courseId
        LEFT JOIN grades gr ON gr.classCourseId = cc.id AND gr.term = ?
        WHERE cc.classId = ?
        GROUP BY cc.id, co.name, co.coefficient
        ORDER BY co.name");
    $stm->bind_param("si", $term, $classId);
    $stm->execute();
    $result = $stm->get_result();
    while ($row = $result->fetch_assoc()) {
        $courseStats[] = $row;
    }
    $stm->close();

    // Weighted average and absences of every active student of the class
    $stm = $conn->prepare("SELECT u.id, u.firstName, u.lastName,
            SUM(gr.score * co.coefficient) / SUM(co.coefficient) AS average,
            (SELECT COUNT(*) FROM attendance a WHERE a.studentId = u.id AND a.status = 'absent') AS absences
        FROM users u
        JOIN student_profiles sp ON sp.userId = u.id
        LEFT JOIN grades gr ON gr.studentId = u.id AND gr.term = ?
        LEFT JOIN class_courses cc ON cc.id = gr.classCourseId AND cc.classId = sp.classId
        LEFT JOIN courses co ON co.id = cc.courseId
        WHERE sp.classId = ? AND u.status = 'active' AND u.role = 'student'
        GROUP BY u.id, u.firstName, u.lastName
        ORDER BY average ASC, u.lastName");
    $stm->bind_param("si", $term, $classId);
    $stm->execute();
    $result = $stm->get_result();
    while ($row = $result->fetch_assoc()) {
        $studentCount++;
        if ($row["average"] !== null && (float)$row["average"] < WEAK_AVERAGE) {
            $weakStudents[] = $row;
        }
    }
    $stm->close();
}

$pageTitle = "تحلیل وضعیت تحصیلی";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">تحلیل وضعیت تحصیلی</h1>

<form method="GET" action="analysis.php" class="row g-2 align-items-end mb-4">
    <div class="col-auto">
        <label class="form-label">کلاس</label>
        <select name="classId" class="form-select">
            <option value="">انتخاب کلاس...</option>
            <?php foreach ($classes as $class) { ?>
                <option value="<?php echo (int)$class["id"]; ?>" <?php echo ((int)$class["id"] === $classId) ? "selected" : ""; ?>>
                    <?php echo htmlspecialchars($class["gradeName"] . " - " . $class["name"]); ?>
                </option>
            <?php } ?>
        </select>
    </div>
    <div class="col-auto">
        <label class="form-label">نیم‌سال</label>
        <select name="term" class="form-select">
            <?php foreach ($terms as $key => $termTitle) { ?>
                <option value="<?php echo $key; ?>" <?php echo ($key === $term) ? "selected" : ""; ?>><?php echo $termTitle; ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-primary">نمایش</button>
    </div>
</form>

<?php if ($selectedClass === null) { ?>
    <p class="text-muted">یک کلاس انتخاب کنید.</p>
<?php } else { ?>
    <div class="card shadow-sm mb-4">
        <div class="card-body table-responsive">
            <h2 class="h6 mb-3">آمار دروس (<?php echo $studentCount; ?> دانش‌آموز)</h2>
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>درس</th>
                        <th>ضریب</th>
                        <th>تعداد نمره</th>
                        <th>میانگین</th>
                        <th>بیشترین</th>
                        <th>کمترین</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($courseStats) === 0) { ?>
                        <tr><td colspan="6" class="text-muted">برای این کلاس درسی تعریف نشده است.</td></tr>
                    <?php } ?>
                    <?php foreach ($courseStats as $stat) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($stat["name"]); ?></td>
                            <td><?php echo (float)$stat["coefficient"]; ?></td>
                            <td><?php echo (int)$stat["total"]; ?></td>
                            <?php if ((int)$stat["total"] > 0) { ?>
                                <td><?php echo round((float)$stat["avgScore"], 2); ?></td>
                                <td><?php echo (float)$stat["maxScore"]; ?></td>
                                <td><?php echo (float)$stat["minScore"]; ?></td>
                            <?php } else { ?>
                                <td colspan="3" class="text-muted">نمره‌ای ثبت نشده</td>
                            <?php } ?>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <h2 class="h6 mb-3">دانش‌آموزان ضعیف (میانگین کمتر از <?php echo WEAK_AVERAGE; ?>)</h2>
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>دانش‌آموز</th>
                        <th>میانگین</th>
                        <th>تعداد غیبت</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($weakStudents) === 0) { ?>
                        <tr><td colspan="3" class="text-muted">دانش‌آموز ضعیفی پیدا نشد.</td></tr>
                    <?php } ?>
                    <?php foreach ($weakStudents as $student) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student["firstName"] . " " . $student["lastName"]); ?></td>
                            <td><?php echo round((float)$student["average"], 2); ?></td>
                            <td><?php echo (int)$student["absences"]; ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
<?php } ?>

<?php include "../includes/footer.php"; ?>
