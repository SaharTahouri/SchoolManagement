<?php
require_once "../guard.php";
requireRole(["academic_vp", "principal", "executive_vp"]);

// Only the academic VP can change data, the others can only view
$canEdit = ($_SESSION["role"] === "academic_vp");

// Load all grade levels
$gradeLevels = [];
$result = $conn->query("SELECT id, name FROM grade_levels ORDER BY id");
while ($row = $result->fetch_assoc()) {
    $gradeLevels[] = $row;
}

// Find the selected grade level (from the form on POST, from the URL on GET)
$requestedId = 0;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $requestedId = (int)postValue("gradeLevelId");
} elseif (isset($_GET["gradeLevelId"])) {
    $requestedId = (int)$_GET["gradeLevelId"];
}

$gradeLevelId = 0;
foreach ($gradeLevels as $level) {
    if ((int)$level["id"] === $requestedId) {
        $gradeLevelId = $requestedId;
    }
}
if ($gradeLevelId === 0 && count($gradeLevels) > 0) {
    $gradeLevelId = (int)$gradeLevels[0]["id"];
}

$backUrl = "courses.php?gradeLevelId=" . $gradeLevelId;

// ---------- Handle form submissions ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // The server rejects every POST from users who cannot edit
    if (!$canEdit) {
        setFlash("error", "شما اجازه تغییر دروس را ندارید.");
        header("location: " . $backUrl);
        exit;
    }

    $action = postValue("action");
    $courseId = (int)postValue("courseId");
    $name = postValue("name");
    $coefficient = str_replace(",", ".", toEnglishDigits(postValue("coefficient")));

    if ($action === "add" || $action === "edit") {
        $error = "";

        if (mb_strlen($name) < 2 || mb_strlen($name) > 50) {
            $error = "نام درس باید بین ۲ تا ۵۰ حرف باشد.";
        } elseif (!is_numeric($coefficient) || $coefficient < 1 || $coefficient > 4) {
            $error = "ضریب باید عددی بین ۱ تا ۴ باشد.";
        } else {
            // The same course name must not exist twice in one grade level
            $excludeId = ($action === "edit") ? $courseId : 0;
            $stm = $conn->prepare("SELECT id FROM courses WHERE gradeLevelId=? AND name=? AND id<>?");
            $stm->bind_param("isi", $gradeLevelId, $name, $excludeId);
            $stm->execute();
            if ($stm->get_result()->num_rows > 0) {
                $error = "این درس قبلاً برای این پایه ثبت شده است.";
            }
            $stm->close();
        }

        if ($error !== "") {
            setFlash("error", $error);
            header("location: " . $backUrl);
            exit;
        }

        $coefficient = (float)$coefficient;

        if ($action === "add") {
            $stm = $conn->prepare("INSERT INTO courses (gradeLevelId, name, coefficient) VALUES (?, ?, ?)");
            $stm->bind_param("isd", $gradeLevelId, $name, $coefficient);
            $stm->execute();
            $stm->close();
            logActivity($conn, "add_course", "درس: " . $name);
            setFlash("success", "درس با موفقیت اضافه شد.");
        } else {
            $stm = $conn->prepare("UPDATE courses SET name=?, coefficient=? WHERE id=? AND gradeLevelId=?");
            $stm->bind_param("sdii", $name, $coefficient, $courseId, $gradeLevelId);
            $stm->execute();
            $stm->close();
            logActivity($conn, "edit_course", "درس: " . $name);
            setFlash("success", "درس با موفقیت ویرایش شد.");
        }
    } elseif ($action === "delete") {
        // The course must belong to the selected grade level
        $stm = $conn->prepare("SELECT name FROM courses WHERE id=? AND gradeLevelId=?");
        $stm->bind_param("ii", $courseId, $gradeLevelId);
        $stm->execute();
        $course = $stm->get_result()->fetch_assoc();
        $stm->close();

        if ($course === null) {
            setFlash("error", "درس پیدا نشد.");
        } else {
            // A course is "in use" only when grades or weekly schedule rows exist for it.
            // The empty links to classes (only a teacher assignment) are removed with the course.
            $stm = $conn->prepare("SELECT
                (SELECT COUNT(*) FROM grades g JOIN class_courses cc ON cc.id = g.classCourseId WHERE cc.courseId=?) AS gradeCount,
                (SELECT COUNT(*) FROM schedule s JOIN class_courses cc ON cc.id = s.classCourseId WHERE cc.courseId=?) AS scheduleCount");
            $stm->bind_param("ii", $courseId, $courseId);
            $stm->execute();
            $used = $stm->get_result()->fetch_assoc();
            $stm->close();

            if ((int)$used["gradeCount"] > 0) {
                setFlash("error", "برای درس «" . $course["name"] . "» نمره ثبت شده و قابل حذف نیست.");
            } elseif ((int)$used["scheduleCount"] > 0) {
                setFlash("error", "درس «" . $course["name"] . "» در برنامه هفتگی کلاس‌ها استفاده شده است. ابتدا آن را از برنامه بردارید.");
            } else {
                $deleted = false;
                $conn->begin_transaction();
                try {
                    $stm = $conn->prepare("DELETE FROM class_courses WHERE courseId=?");
                    $stm->bind_param("i", $courseId);
                    $firstDone = $stm->execute();
                    $stm->close();

                    $stm = $conn->prepare("DELETE FROM courses WHERE id=? AND gradeLevelId=?");
                    $stm->bind_param("ii", $courseId, $gradeLevelId);
                    $secondDone = $stm->execute();
                    $stm->close();

                    if ($firstDone && $secondDone) {
                        $conn->commit();
                        $deleted = true;
                    } else {
                        $conn->rollback();
                    }
                } catch (mysqli_sql_exception $e) {
                    $conn->rollback();
                }

                if ($deleted) {
                    logActivity($conn, "delete_course", "درس: " . $course["name"]);
                    setFlash("success", "درس حذف شد.");
                } else {
                    setFlash("error", "این درس در بخش‌های دیگر استفاده شده و حذف نمی‌شود.");
                }
            }
        }
    }

    header("location: " . $backUrl);
    exit;
}

// ---------- Load data for display ----------
$courses = [];
$stm = $conn->prepare("SELECT id, name, coefficient FROM courses WHERE gradeLevelId=? ORDER BY name");
$stm->bind_param("i", $gradeLevelId);
$stm->execute();
$result = $stm->get_result();
while ($row = $result->fetch_assoc()) {
    $courses[] = $row;
}
$stm->close();

// If the edit button was clicked, load that course into the form
$editCourse = null;
if ($canEdit && isset($_GET["edit"])) {
    $editId = (int)$_GET["edit"];
    $stm = $conn->prepare("SELECT id, name, coefficient FROM courses WHERE id=? AND gradeLevelId=?");
    $stm->bind_param("ii", $editId, $gradeLevelId);
    $stm->execute();
    $editCourse = $stm->get_result()->fetch_assoc();
    $stm->close();
}

$pageTitle = "مدیریت دروس";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">مدیریت دروس هر پایه</h1>

<form method="GET" action="courses.php" class="d-flex gap-2 mb-4">
    <select name="gradeLevelId" class="form-select w-auto">
        <?php foreach ($gradeLevels as $level) { ?>
            <option value="<?php echo (int)$level["id"]; ?>" <?php echo ((int)$level["id"] === $gradeLevelId) ? "selected" : ""; ?>>
                <?php echo htmlspecialchars($level["name"]); ?>
            </option>
        <?php } ?>
    </select>
    <button type="submit" class="btn btn-outline-primary">نمایش</button>
</form>

<?php if ($canEdit) { ?>
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h6 mb-3"><?php echo $editCourse ? "ویرایش درس" : "افزودن درس"; ?></h2>
            <form method="POST" action="courses.php" class="row g-2 align-items-end">
                <input type="hidden" name="action" value="<?php echo $editCourse ? "edit" : "add"; ?>">
                <input type="hidden" name="gradeLevelId" value="<?php echo $gradeLevelId; ?>">
                <?php if ($editCourse) { ?>
                    <input type="hidden" name="courseId" value="<?php echo (int)$editCourse["id"]; ?>">
                <?php } ?>

                <div class="col-md-6">
                    <label class="form-label">نام درس</label>
                    <input type="text" name="name" class="form-control" value="<?php echo $editCourse ? htmlspecialchars($editCourse["name"]) : ""; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">ضریب (۱ تا ۴)</label>
                    <input type="text" name="coefficient" class="form-control" dir="ltr" value="<?php echo $editCourse ? (float)$editCourse["coefficient"] : "1"; ?>">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?php echo $editCourse ? "ذخیره" : "افزودن"; ?></button>
                    <?php if ($editCourse) { ?>
                        <a href="<?php echo $backUrl; ?>" class="btn btn-outline-secondary">انصراف</a>
                    <?php } ?>
                </div>
            </form>
        </div>
    </div>
<?php } ?>

<div class="card shadow-sm">
    <div class="card-body">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>نام درس</th>
                    <th>ضریب</th>
                    <?php if ($canEdit) { ?><th>عملیات</th><?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php if (count($courses) === 0) { ?>
                    <tr><td colspan="3" class="text-muted">برای این پایه هنوز درسی ثبت نشده است.</td></tr>
                <?php } ?>
                <?php foreach ($courses as $course) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($course["name"]); ?></td>
                        <td><?php echo (float)$course["coefficient"]; ?></td>
                        <?php if ($canEdit) { ?>
                            <td class="d-flex gap-2">
                                <a href="<?php echo $backUrl; ?>&edit=<?php echo (int)$course["id"]; ?>" class="btn btn-sm btn-outline-primary">ویرایش</a>
                                <form method="POST" action="courses.php" onsubmit="return confirm('این درس حذف شود؟');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="gradeLevelId" value="<?php echo $gradeLevelId; ?>">
                                    <input type="hidden" name="courseId" value="<?php echo (int)$course["id"]; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">حذف</button>
                                </form>
                            </td>
                        <?php } ?>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
