<?php
require_once "../guard.php";
requireRole(["principal"]);

$terms = ["first", "second"];
$settings = getSettings($conn);

// The term comes from the form on POST, from the URL on GET. The term of the school is the default.
$term = $settings["currentTerm"];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $term = postValue("term");
} elseif (isset($_GET["term"]) && in_array($_GET["term"], $terms, true)) {
    $term = $_GET["term"];
}

// Classes with the numbers needed for the approval of one term.
// $onlyClassId = 0 returns all classes, otherwise only that class.
function loadClasses($conn, $term, $onlyClassId)
{
    $stm = $conn->prepare("SELECT c.id, c.name, g.name AS gradeName, ts.status,
        (SELECT COUNT(*) FROM student_profiles sp JOIN users u ON u.id = sp.userId
            WHERE sp.classId = c.id AND u.status = 'active') AS studentCount,
        (SELECT COUNT(*) FROM class_courses cc WHERE cc.classId = c.id) AS courseCount,
        (SELECT COUNT(*) FROM grades gr
            JOIN class_courses cc2 ON cc2.id = gr.classCourseId
            JOIN student_profiles sp2 ON sp2.userId = gr.studentId
            JOIN users u2 ON u2.id = gr.studentId
            WHERE cc2.classId = c.id AND sp2.classId = c.id AND u2.status = 'active' AND gr.term = ?) AS gradeCount
        FROM classes c
        JOIN grade_levels g ON g.id = c.gradeLevelId
        LEFT JOIN term_status ts ON ts.classId = c.id AND ts.term = ?
        WHERE (? = 0 OR c.id = ?)
        ORDER BY c.gradeLevelId, c.name");
    $stm->bind_param("ssii", $term, $term, $onlyClassId, $onlyClassId);
    $stm->execute();
    $result = $stm->get_result();

    $classes = [];
    while ($row = $result->fetch_assoc()) {
        // every active student needs a grade in every course of the class
        $row["expected"] = (int)$row["studentCount"] * (int)$row["courseCount"];
        $row["missing"] = max(0, $row["expected"] - (int)$row["gradeCount"]);
        $row["approved"] = ($row["status"] === "approved");
        $classes[] = $row;
    }
    $stm->close();
    return $classes;
}

// save the status of one class in one term (the row is created if it does not exist)
function saveStatus($conn, $classId, $term, $status)
{
    $userId = (int)$_SESSION["userId"];
    $stm = $conn->prepare("INSERT INTO term_status (classId, term, status, updatedBy) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE status=VALUES(status), updatedBy=VALUES(updatedBy)");
    $stm->bind_param("issi", $classId, $term, $status, $userId);
    $stm->execute();
    $stm->close();
}

// ---------- Handle form submissions ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = postValue("action");
    $classId = (int)postValue("classId");

    if (!in_array($term, $terms, true)) {
        setFlash("error", "نیم‌سال انتخاب‌شده معتبر نیست.");
        header("location: term-status.php");
        exit;
    }

    $rows = loadClasses($conn, $term, $classId);
    $class = null;
    if ($classId > 0 && count($rows) === 1) {
        $class = $rows[0];
    }

    if ($class === null) {
        setFlash("error", "کلاس موردنظر پیدا نشد.");
    } elseif ($action === "approve") {
        if ($class["approved"]) {
            setFlash("error", "نمرات کلاس " . $class["name"] . " قبلاً تأیید نهایی شده است.");
        } elseif ((int)$class["studentCount"] === 0) {
            setFlash("error", "کلاس " . $class["name"] . " دانش‌آموز فعال ندارد.");
        } elseif ((int)$class["courseCount"] === 0) {
            setFlash("error", "برای کلاس " . $class["name"] . " درسی تعریف نشده است.");
        } elseif ($class["missing"] > 0) {
            setFlash("error", "برای کلاس " . $class["name"] . " هنوز " . $class["missing"] . " نمره از " . $class["expected"] . " نمره ثبت نشده است. ابتدا نمرات را کامل کنید.");
        } else {
            saveStatus($conn, $classId, $term, "approved");

            logActivity($conn, "approve_term", "کلاس " . $class["name"] . " | " . termTitle($term));
            setFlash("success", "نمرات کلاس " . $class["name"] . " (" . termTitle($term) . ") تأیید نهایی و قفل شد.");
        }
    } elseif ($action === "reopen") {
        if (!$class["approved"]) {
            setFlash("error", "نمرات کلاس " . $class["name"] . " تأیید نهایی نشده است.");
        } else {
            saveStatus($conn, $classId, $term, "open");

            logActivity($conn, "reopen_term", "کلاس " . $class["name"] . " | " . termTitle($term));
            setFlash("success", "نمرات کلاس " . $class["name"] . " (" . termTitle($term) . ") دوباره باز شد.");
        }
    }

    header("location: term-status.php?term=" . $term);
    exit;
}

// ---------- Load data for display ----------
$classes = loadClasses($conn, $term, 0);

$pageTitle = "تأیید نهایی نمرات";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">تأیید نهایی نمرات</h1>

<form method="GET" action="term-status.php" class="d-flex flex-wrap gap-2 mb-3">
    <select name="term" class="form-select w-auto">
        <?php foreach ($terms as $termOption) { ?>
            <option value="<?php echo $termOption; ?>" <?php echo ($term === $termOption) ? "selected" : ""; ?>>
                <?php echo termTitle($termOption); ?>
            </option>
        <?php } ?>
    </select>
    <button type="submit" class="btn btn-outline-primary">نمایش</button>
</form>

<div class="alert alert-info">
    با تأیید نهایی، نمرات آن کلاس در این نیم‌سال قفل می‌شود و دانش‌آموزان نمره‌ها و کارنامه را می‌بینند.
    فقط وقتی می‌توان تأیید کرد که همه‌ی دانش‌آموزان فعال کلاس در همه‌ی درس‌ها نمره داشته باشند.
</div>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>پایه</th>
                    <th>کلاس</th>
                    <th>دانش‌آموزان</th>
                    <th>دروس</th>
                    <th>نمره‌های ثبت‌شده</th>
                    <th>وضعیت</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($classes) === 0) { ?>
                    <tr>
                        <td colspan="7" class="text-muted">هنوز کلاسی ساخته نشده است.</td>
                    </tr>
                <?php } ?>
                <?php foreach ($classes as $class) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($class["gradeName"]); ?></td>
                        <td><?php echo htmlspecialchars($class["name"]); ?></td>
                        <td><?php echo (int)$class["studentCount"]; ?></td>
                        <td><?php echo (int)$class["courseCount"]; ?></td>
                        <td>
                            <?php echo (int)$class["gradeCount"]; ?> از <?php echo $class["expected"]; ?>
                            <?php if ($class["missing"] > 0) { ?>
                                <span class="badge text-bg-warning">ناقص: <?php echo $class["missing"]; ?></span>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if ($class["approved"]) { ?>
                                <span class="badge text-bg-success">تأیید نهایی</span>
                            <?php } else { ?>
                                <span class="badge text-bg-secondary">باز</span>
                            <?php } ?>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <?php if ($class["approved"]) { ?>
                                    <form method="POST" action="term-status.php" onsubmit="return confirm('نمرات دوباره باز شود؟ دانش‌آموزان تا تأیید بعدی کارنامه را نمی‌بینند.');">
                                        <input type="hidden" name="action" value="reopen">
                                        <input type="hidden" name="classId" value="<?php echo (int)$class["id"]; ?>">
                                        <input type="hidden" name="term" value="<?php echo $term; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-warning">بازکردن</button>
                                    </form>
                                <?php } else { ?>
                                    <form method="POST" action="term-status.php" onsubmit="return confirm('نمرات این کلاس تأیید نهایی و قفل شود؟');">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="classId" value="<?php echo (int)$class["id"]; ?>">
                                        <input type="hidden" name="term" value="<?php echo $term; ?>">
                                        <?php if ($class["missing"] > 0 || (int)$class["expected"] === 0) { ?>
                                            <button type="submit" class="btn btn-sm btn-success" disabled title="نمره‌ها کامل نیست">تأیید نهایی و قفل</button>
                                        <?php } else { ?>
                                            <button type="submit" class="btn btn-sm btn-success">تأیید نهایی و قفل</button>
                                        <?php } ?>
                                    </form>
                                <?php } ?>

                                <a href="../executive/grades.php?term=<?php echo $term; ?>" class="btn btn-sm btn-outline-secondary">نمرات</a>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>