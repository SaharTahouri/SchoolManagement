<?php
require_once "../guard.php";
requireRole(["academic_vp", "principal", "executive_vp"]);

// Only the academic VP can change data, the others can only view
$canEdit = ($_SESSION["role"] === "academic_vp");

$days = ["شنبه", "یکشنبه", "دوشنبه", "سه‌شنبه", "چهارشنبه"];
$periodCount = 3;

// Load all classes with their grade level name
$classes = [];
$result = $conn->query("SELECT cl.id, cl.name, g.name AS gradeName FROM classes cl JOIN grade_levels g ON g.id = cl.gradeLevelId ORDER BY g.id, cl.name");
while ($row = $result->fetch_assoc()) {
    $classes[] = $row;
}

// Find the selected class (from the form on POST, from the URL on GET)
$requestedId = 0;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $requestedId = (int)postValue("classId");
} elseif (isset($_GET["classId"])) {
    $requestedId = (int)$_GET["classId"];
}

$selectedClass = null;
foreach ($classes as $class) {
    if ((int)$class["id"] === $requestedId) {
        $selectedClass = $class;
    }
}
$classId = ($selectedClass !== null) ? (int)$selectedClass["id"] : 0;

// Load the courses of the selected class (with teacher) to fill the drop-downs
$classCourses = [];
if ($selectedClass !== null) {
    $stm = $conn->prepare("SELECT cc.id, c.name, cc.teacherId FROM class_courses cc JOIN courses c ON c.id = cc.courseId WHERE cc.classId=? ORDER BY c.name");
    $stm->bind_param("i", $classId);
    $stm->execute();
    $result = $stm->get_result();
    while ($row = $result->fetch_assoc()) {
        $classCourses[(int)$row["id"]] = $row;
    }
    $stm->close();
}

// ---------- Handle save ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!$canEdit) {
        setFlash("error", "شما اجازه تغییر برنامه هفتگی را ندارید.");
        header("location: schedule.php");
        exit;
    }
    if ($selectedClass === null) {
        setFlash("error", "کلاس انتخاب‌شده معتبر نیست.");
        header("location: schedule.php");
        exit;
    }

    $submitted = [];
    if (isset($_POST["cell"]) && is_array($_POST["cell"])) {
        $submitted = $_POST["cell"];
    }

    // Build the list of cells: [dayIndex, period, classCourseId]
    $cells = [];
    $error = "";
    for ($d = 0; $d < count($days); $d++) {
        for ($p = 1; $p <= $periodCount; $p++) {
            if (!isset($submitted[$d][$p]) || !is_string($submitted[$d][$p]) || $submitted[$d][$p] === "") {
                continue;
            }
            $classCourseId = (int)$submitted[$d][$p];
            // The course must belong to the selected class
            if (!isset($classCourses[$classCourseId])) {
                $error = "درس انتخاب‌شده برای این کلاس معتبر نیست.";
                break 2;
            }
            $cells[] = [$d, $p, $classCourseId];
        }
    }

    // Teacher conflict check: the same teacher cannot be in two classes at the same time
    if ($error === "") {
        foreach ($cells as $cell) {
            $teacherId = $classCourses[$cell[2]]["teacherId"];
            if ($teacherId === null) {
                continue;
            }
            $teacherId = (int)$teacherId;

            $stm = $conn->prepare("SELECT cl.name FROM schedule s JOIN class_courses cc ON cc.id = s.classCourseId JOIN classes cl ON cl.id = s.classId WHERE cc.teacherId=? AND s.dayOfWeek=? AND s.period=? AND s.classId<>? LIMIT 1");
            $stm->bind_param("iiii", $teacherId, $cell[0], $cell[1], $classId);
            $stm->execute();
            $conflict = $stm->get_result()->fetch_assoc();
            $stm->close();

            if ($conflict !== null) {
                $error = "تداخل معلم: " . $days[$cell[0]] . "، زنگ " . $cell[1] . " این معلم در کلاس «" . $conflict["name"] . "» حضور دارد.";
                break;
            }
        }
    }

    if ($error !== "") {
        setFlash("error", $error);
        header("location: schedule.php?classId=" . $classId);
        exit;
    }

    // Save inside a transaction: delete the old schedule, insert the new one
    $conn->begin_transaction();
    try {
        $stm = $conn->prepare("DELETE FROM schedule WHERE classId=?");
        $stm->bind_param("i", $classId);
        $stm->execute();
        $stm->close();

        $stm = $conn->prepare("INSERT INTO schedule (classId, classCourseId, dayOfWeek, period) VALUES (?, ?, ?, ?)");
        foreach ($cells as $cell) {
            $stm->bind_param("iiii", $classId, $cell[2], $cell[0], $cell[1]);
            $stm->execute();
        }
        $stm->close();

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        setFlash("error", "ذخیره برنامه با خطا مواجه شد.");
        header("location: schedule.php?classId=" . $classId);
        exit;
    }

    logActivity($conn, "save_schedule", "کلاس: " . $selectedClass["name"]);
    setFlash("success", "برنامه هفتگی ذخیره شد.");
    header("location: schedule.php?classId=" . $classId);
    exit;
}

// ---------- Load the saved schedule ----------
$saved = [];
if ($selectedClass !== null) {
    $stm = $conn->prepare("SELECT dayOfWeek, period, classCourseId FROM schedule WHERE classId=?");
    $stm->bind_param("i", $classId);
    $stm->execute();
    $result = $stm->get_result();
    while ($row = $result->fetch_assoc()) {
        $saved[(int)$row["dayOfWeek"]][(int)$row["period"]] = (int)$row["classCourseId"];
    }
    $stm->close();
}

$pageTitle = "برنامه هفتگی";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">برنامه هفتگی کلاس</h1>

<form method="GET" action="schedule.php" class="d-flex gap-2 mb-4">
    <select name="classId" class="form-select w-auto">
        <option value="">انتخاب کلاس...</option>
        <?php foreach ($classes as $class) { ?>
            <option value="<?php echo (int)$class["id"]; ?>" <?php echo ((int)$class["id"] === $classId) ? "selected" : ""; ?>>
                <?php echo htmlspecialchars($class["gradeName"] . " - " . $class["name"]); ?>
            </option>
        <?php } ?>
    </select>
    <button type="submit" class="btn btn-outline-primary">نمایش</button>
</form>

<?php if ($selectedClass === null) { ?>
    <p class="text-muted">یک کلاس انتخاب کنید.</p>
<?php } elseif (count($classCourses) === 0) { ?>
    <p class="text-muted">برای این کلاس هنوز درسی تعریف نشده است. ابتدا در صفحه «تخصیص معلم» این کلاس را باز کنید.</p>
<?php } else { ?>
    <form method="POST" action="schedule.php">
        <input type="hidden" name="classId" value="<?php echo $classId; ?>">

        <div class="card shadow-sm">
            <div class="card-body table-responsive">
                <table class="table table-bordered align-middle text-center mb-3">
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
                                <th><?php echo htmlspecialchars($days[$d]); ?></th>
                                <?php for ($p = 1; $p <= $periodCount; $p++) { ?>
                                    <td>
                                        <?php
                                        $current = isset($saved[$d][$p]) ? $saved[$d][$p] : 0;
                                        if ($canEdit) {
                                        ?>
                                            <select name="cell[<?php echo $d; ?>][<?php echo $p; ?>]" class="form-select form-select-sm">
                                                <option value="">—</option>
                                                <?php foreach ($classCourses as $cc) { ?>
                                                    <option value="<?php echo (int)$cc["id"]; ?>" <?php echo ($current === (int)$cc["id"]) ? "selected" : ""; ?>>
                                                        <?php echo htmlspecialchars($cc["name"]); ?>
                                                    </option>
                                                <?php } ?>
                                            </select>
                                        <?php
                                        } else {
                                            echo ($current !== 0) ? htmlspecialchars($classCourses[$current]["name"]) : "—";
                                        }
                                        ?>
                                    </td>
                                <?php } ?>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>

                <?php if ($canEdit) { ?>
                    <button type="submit" class="btn btn-primary">ذخیره برنامه</button>
                <?php } ?>
            </div>
        </div>
    </form>
<?php } ?>

<?php include "../includes/footer.php"; ?>
