<?php
require_once "../guard.php";
requireRole(["executive_vp", "principal", "academic_vp"]);

$terms = ["first", "second"];
$settings = getSettings($conn);

// ---------- Read the choices from the URL ----------
$classId = 0;
if (isset($_GET["classId"]) && is_string($_GET["classId"])) {
    $classId = (int)$_GET["classId"];
}
$studentId = 0;
if (isset($_GET["studentId"]) && is_string($_GET["studentId"])) {
    $studentId = (int)$_GET["studentId"];
}
$showAll = (isset($_GET["all"]) && $_GET["all"] === "1");

// the term of the school is the default
$term = $settings["currentTerm"];
if (isset($_GET["term"]) && in_array($_GET["term"], $terms, true)) {
    $term = $_GET["term"];
}

// ---------- Load data ----------
$classes = [];
$result = $conn->query("SELECT c.id, c.name, g.name AS gradeName FROM classes c JOIN grade_levels g ON g.id = c.gradeLevelId ORDER BY c.gradeLevelId, c.name");
while ($row = $result->fetch_assoc()) {
    $classes[] = $row;
}

$selectedClass = null;
foreach ($classes as $class) {
    if ((int)$class["id"] === $classId) {
        $selectedClass = $class;
    }
}
if ($classId > 0 && $selectedClass === null) {
    setFlash("error", "کلاس انتخاب‌شده پیدا نشد.");
    header("location: report-card.php");
    exit;
}

// active students of the selected class
$students = [];
if ($selectedClass !== null) {
    $stm = $conn->prepare("SELECT u.id, u.firstName, u.lastName, u.nationalCode FROM student_profiles sp JOIN users u ON u.id = sp.userId WHERE sp.classId=? AND u.status='active' ORDER BY u.lastName, u.firstName");
    $stm->bind_param("i", $classId);
    $stm->execute();
    $result = $stm->get_result();
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
    $stm->close();
}

// the report cards that will be shown: one student or all students of the class
$cards = [];
$classUrl = "report-card.php?classId=" . $classId . "&term=" . $term;

if ($selectedClass !== null && $showAll) {
    foreach ($students as $student) {
        $card = getReportCard($conn, (int)$student["id"], $term);
        if ($card !== null) {
            $cards[] = $card;
        }
    }
} elseif ($selectedClass !== null && $studentId > 0) {
    // the student must be one of the students of this class
    $inClass = false;
    foreach ($students as $student) {
        if ((int)$student["id"] === $studentId) {
            $inClass = true;
        }
    }

    if (!$inClass) {
        setFlash("error", "این دانش‌آموز در کلاس انتخاب‌شده نیست.");
        header("location: " . $classUrl);
        exit;
    }

    $card = getReportCard($conn, $studentId, $term);
    if ($card !== null) {
        $cards[] = $card;
    }
}

$pageTitle = "کارنامه";
include "../includes/header.php";
?>

<h1 class="h4 mb-4 no-print">کارنامه</h1>

<form method="GET" action="report-card.php" class="d-flex flex-wrap gap-2 mb-4 no-print">
    <select name="classId" class="form-select w-auto" required>
        <option value="">کلاس را انتخاب کنید</option>
        <?php foreach ($classes as $class) { ?>
            <option value="<?php echo (int)$class["id"]; ?>" <?php echo ($classId === (int)$class["id"]) ? "selected" : ""; ?>>
                <?php echo htmlspecialchars($class["gradeName"] . " - " . $class["name"]); ?>
            </option>
        <?php } ?>
    </select>

    <select name="term" class="form-select w-auto">
        <?php foreach ($terms as $termOption) { ?>
            <option value="<?php echo $termOption; ?>" <?php echo ($term === $termOption) ? "selected" : ""; ?>>
                <?php echo termTitle($termOption); ?>
            </option>
        <?php } ?>
    </select>

    <button type="submit" class="btn btn-outline-primary">نمایش</button>
</form>

<?php if ($selectedClass !== null && count($cards) === 0) { ?>
    <div class="card shadow-sm no-print">
        <div class="card-body table-responsive">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <h2 class="h6 mb-0">دانش‌آموزان کلاس <?php echo htmlspecialchars($selectedClass["name"]); ?> - <?php echo termTitle($term); ?></h2>
                <?php if (count($students) > 0) { ?>
                    <a href="report-card.php?classId=<?php echo $classId; ?>&amp;term=<?php echo $term; ?>&amp;all=1" class="btn btn-sm btn-primary">کارنامه‌ی همه‌ی دانش‌آموزان کلاس</a>
                <?php } ?>
            </div>
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>نام و نام خانوادگی</th>
                        <th>کد ملی</th>
                        <th>کارنامه</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($students) === 0) { ?>
                        <tr>
                            <td colspan="3" class="text-muted">هنوز دانش‌آموزی در این کلاس نیست.</td>
                        </tr>
                    <?php } ?>
                    <?php foreach ($students as $student) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student["firstName"] . " " . $student["lastName"]); ?></td>
                            <td><?php echo htmlspecialchars($student["nationalCode"]); ?></td>
                            <td>
                                <a href="report-card.php?classId=<?php echo $classId; ?>&amp;term=<?php echo $term; ?>&amp;studentId=<?php echo (int)$student["id"]; ?>" class="btn btn-sm btn-outline-primary">مشاهده</a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
<?php } ?>

<?php if (count($cards) > 0) { ?>
    <div class="d-flex flex-wrap gap-2 mb-3 no-print">
        <a href="report-card.php?classId=<?php echo $classId; ?>&amp;term=<?php echo $term; ?>" class="btn btn-outline-secondary btn-sm">بازگشت به فهرست کلاس</a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">چاپ</button>
    </div>

    <?php foreach ($cards as $card) { ?>
        <section class="report-card">
            <div class="report-head">
                <h2><?php echo htmlspecialchars($settings["schoolName"]); ?></h2>
                <div>کارنامه‌ی <?php echo termTitle($card["term"]); ?> - سال تحصیلی <?php echo htmlspecialchars($settings["academicYear"]); ?></div>
                <?php if (!$card["approved"]) { ?>
                    <span class="report-draft">پیش‌نویس (تأیید نهایی نشده)</span>
                <?php } ?>
            </div>

            <div class="report-info">
                <div><span>نام و نام خانوادگی: </span><?php echo htmlspecialchars($card["student"]["firstName"] . " " . $card["student"]["lastName"]); ?></div>
                <div><span>نام پدر: </span><?php echo htmlspecialchars($card["student"]["fatherName"]); ?></div>
                <div><span>کد ملی: </span><?php echo htmlspecialchars($card["student"]["nationalCode"]); ?></div>
                <div><span>پایه: </span><?php echo htmlspecialchars($card["student"]["gradeName"]); ?></div>
                <div><span>کلاس: </span><?php echo htmlspecialchars($card["student"]["className"]); ?></div>
            </div>

            <table class="table table-bordered align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 60px;">ردیف</th>
                        <th>درس</th>
                        <th>ضریب</th>
                        <th>معلم</th>
                        <th>نمره</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($card["rows"]) === 0) { ?>
                        <tr>
                            <td colspan="5" class="text-muted">برای کلاس این دانش‌آموز درسی تعریف نشده است.</td>
                        </tr>
                    <?php } ?>
                    <?php $rowNumber = 0; ?>
                    <?php foreach ($card["rows"] as $row) { ?>
                        <?php $rowNumber++; ?>
                        <tr>
                            <td><?php echo $rowNumber; ?></td>
                            <td><?php echo htmlspecialchars($row["courseName"]); ?></td>
                            <td><?php echo formatScore($row["coefficient"]); ?></td>
                            <td><?php echo $row["teacherName"] === "" ? "—" : htmlspecialchars($row["teacherName"]); ?></td>
                            <td>
                                <?php if ($row["score"] === null) { ?>
                                    —
                                <?php } elseif ($row["score"] < PASS_SCORE) { ?>
                                    <span class="text-danger fw-bold"><?php echo formatScore($row["score"]); ?></span>
                                <?php } else { ?>
                                    <?php echo formatScore($row["score"]); ?>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>

            <div class="report-summary">
                <div>
                    میانگین:
                    <?php echo ($card["average"] === null) ? "—" : formatScore($card["average"]); ?>
                </div>
                <div>
                    وضعیت:
                    <?php if ($card["passed"] === null) { ?>
                        نمره‌ای ثبت نشده است
                    <?php } elseif ($card["passed"]) { ?>
                        <span class="text-success">قبول</span>
                    <?php } else { ?>
                        <span class="text-danger">مردود</span>
                    <?php } ?>
                </div>
            </div>

            <?php if ($card["courseCount"] > 0 && !$card["complete"]) { ?>
                <p class="text-muted small mt-2 mb-0">
                    نمره‌ی <?php echo $card["courseCount"] - $card["gradedCount"]; ?> درس هنوز ثبت نشده است؛ میانگین فقط از درس‌های دارای نمره محاسبه شده است.
                </p>
            <?php } ?>
        </section>
    <?php } ?>
<?php } ?>

<?php include "../includes/footer.php"; ?>