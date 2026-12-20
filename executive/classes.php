<?php
require_once "../guard.php";
requireRole(["executive_vp", "principal", "academic_vp"]);

// Only the executive VP can change classes, the others can only view
$canEdit = ($_SESSION["role"] === "executive_vp");

// Load all grade levels
$gradeLevels = [];
$result = $conn->query("SELECT id, name FROM grade_levels ORDER BY id");
while ($row = $result->fetch_assoc()) {
    $gradeLevels[] = $row;
}

// number of students, grades and weekly schedule rows of one class
// (used by the rules of edit and delete)
function classCounts($conn, $classId)
{
    $stm = $conn->prepare("SELECT
        (SELECT COUNT(*) FROM student_profiles WHERE classId=?) AS studentCount,
        (SELECT COUNT(*) FROM grades g JOIN class_courses cc ON cc.id = g.classCourseId WHERE cc.classId=?) AS gradeCount,
        (SELECT COUNT(*) FROM schedule WHERE classId=?) AS scheduleCount");
    $stm->bind_param("iii", $classId, $classId, $classId);
    $stm->execute();
    $counts = $stm->get_result()->fetch_assoc();
    $stm->close();
    return $counts;
}

// ---------- Handle form submissions ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // The server rejects every POST from users who cannot edit
    if (!$canEdit) {
        setFlash("error", "شما اجازه تغییر کلاس‌ها را ندارید.");
        header("location: classes.php");
        exit;
    }

    $action = postValue("action");
    $classId = (int)postValue("classId");
    $backUrl = "classes.php";

    if ($action === "add" || $action === "edit") {
        $name = postValue("name");
        $capacityText = toEnglishDigits(postValue("capacity"));
        $gradeLevelId = (int)postValue("gradeLevelId");
        $error = "";

        if ($action === "edit") {
            $backUrl = "classes.php?edit=" . $classId;

            // The grade level of a class never changes, so it is read from the database
            $stm = $conn->prepare("SELECT gradeLevelId FROM classes WHERE id=?");
            $stm->bind_param("i", $classId);
            $stm->execute();
            $oldClass = $stm->get_result()->fetch_assoc();
            $stm->close();

            if ($oldClass === null) {
                $error = "کلاس موردنظر پیدا نشد.";
            } else {
                $gradeLevelId = (int)$oldClass["gradeLevelId"];
            }
        }

        if ($error === "") {
            $gradeExists = false;
            foreach ($gradeLevels as $level) {
                if ((int)$level["id"] === $gradeLevelId) {
                    $gradeExists = true;
                }
            }

            if (!$gradeExists) {
                $error = "پایه انتخاب‌شده معتبر نیست.";
            } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 9) {
                $error = "نام کلاس باید بین ۲ تا ۹ نویسه باشد.";
            } elseif (!preg_match('/^\d{1,2}$/', $capacityText) || (int)$capacityText < 1 || (int)$capacityText > 60) {
                $error = "ظرفیت باید عددی بین ۱ تا ۶۰ باشد.";
            }
        }

        if ($error === "") {
            $capacity = (int)$capacityText;

            // The same class name must not exist twice in one grade level
            $excludeId = ($action === "edit") ? $classId : 0;
            $stm = $conn->prepare("SELECT id FROM classes WHERE gradeLevelId=? AND name=? AND id<>?");
            $stm->bind_param("isi", $gradeLevelId, $name, $excludeId);
            $stm->execute();
            if ($stm->get_result()->num_rows > 0) {
                $error = "در این پایه کلاسی با این نام وجود دارد.";
            }
            $stm->close();
        }

        if ($error === "" && $action === "edit") {
            // The capacity cannot be less than the number of students already in the class
            $counts = classCounts($conn, $classId);
            if ($capacity < (int)$counts["studentCount"]) {
                $error = "ظرفیت نمی‌تواند کمتر از تعداد دانش‌آموزان فعلی کلاس (" . (int)$counts["studentCount"] . " نفر) باشد.";
            }
        }

        if ($error !== "") {
            setFlash("error", $error);
            header("location: " . $backUrl);
            exit;
        }

        if ($action === "add") {
            $stm = $conn->prepare("INSERT INTO classes (gradeLevelId, name, capacity) VALUES (?, ?, ?)");
            $stm->bind_param("isi", $gradeLevelId, $name, $capacity);
            $stm->execute();
            $stm->close();

            logActivity($conn, "add_class", $name . " | ظرفیت: " . $capacity);
            setFlash("success", "کلاس «" . $name . "» ساخته شد.");
        } else {
            $stm = $conn->prepare("UPDATE classes SET name=?, capacity=? WHERE id=?");
            $stm->bind_param("sii", $name, $capacity, $classId);
            $stm->execute();
            $stm->close();

            logActivity($conn, "edit_class", $name . " | ظرفیت: " . $capacity);
            setFlash("success", "کلاس ویرایش شد.");
        }
    } elseif ($action === "delete") {
        $stm = $conn->prepare("SELECT name FROM classes WHERE id=?");
        $stm->bind_param("i", $classId);
        $stm->execute();
        $class = $stm->get_result()->fetch_assoc();
        $stm->close();

        if ($class === null) {
            setFlash("error", "کلاس موردنظر پیدا نشد.");
        } else {
            $counts = classCounts($conn, $classId);

            if ((int)$counts["studentCount"] > 0) {
                setFlash("error", "کلاس «" . $class["name"] . "» دانش‌آموز دارد و حذف نمی‌شود.");
            } elseif ((int)$counts["gradeCount"] > 0) {
                setFlash("error", "برای کلاس «" . $class["name"] . "» نمره ثبت شده است و حذف نمی‌شود.");
            } elseif ((int)$counts["scheduleCount"] > 0) {
                setFlash("error", "کلاس «" . $class["name"] . "» برنامه هفتگی دارد. ابتدا برنامه‌ی آن را خالی کنید.");
            } else {
                // The courses of the class are only links to the grade courses (and a teacher),
                // so they are removed together with the class
                $deleted = false;
                $conn->begin_transaction();
                try {
                    $stm = $conn->prepare("DELETE FROM class_courses WHERE classId=?");
                    $stm->bind_param("i", $classId);
                    $firstDone = $stm->execute();
                    $stm->close();

                    $stm = $conn->prepare("DELETE FROM classes WHERE id=?");
                    $stm->bind_param("i", $classId);
                    $secondDone = $stm->execute();
                    $stm->close();

                    if ($firstDone && $secondDone) {
                        $conn->commit();
                        $deleted = true;
                    } else {
                        $conn->rollback();
                    }
                } catch (mysqli_sql_exception $e) {
                    // the class is used in another table (for example a term status)
                    $conn->rollback();
                }

                if ($deleted) {
                    logActivity($conn, "delete_class", $class["name"]);
                    setFlash("success", "کلاس «" . $class["name"] . "» حذف شد.");
                } else {
                    setFlash("error", "این کلاس در بخش‌های دیگر استفاده شده و حذف نمی‌شود.");
                }
            }
        }
    }

    header("location: classes.php");
    exit;
}

// ---------- Load data for display ----------
$classes = [];
$result = $conn->query("SELECT c.id, c.name, c.capacity, g.name AS gradeName,
    (SELECT COUNT(*) FROM student_profiles sp WHERE sp.classId = c.id) AS studentCount,
    (SELECT COUNT(*) FROM class_courses cc WHERE cc.classId = c.id) AS courseCount,
    (SELECT COUNT(*) FROM grades gr JOIN class_courses cc2 ON cc2.id = gr.classCourseId WHERE cc2.classId = c.id) AS gradeCount,
    (SELECT COUNT(*) FROM schedule sc WHERE sc.classId = c.id) AS scheduleCount
    FROM classes c
    JOIN grade_levels g ON g.id = c.gradeLevelId
    ORDER BY c.gradeLevelId, c.name");
while ($row = $result->fetch_assoc()) {
    $classes[] = $row;
}

// if the edit button was clicked, load that class into the form
$editClass = null;
if ($canEdit && isset($_GET["edit"])) {
    $stm = $conn->prepare("SELECT id, gradeLevelId, name, capacity FROM classes WHERE id=?");
    $editId = (int)$_GET["edit"];
    $stm->bind_param("i", $editId);
    $stm->execute();
    $editClass = $stm->get_result()->fetch_assoc();
    $stm->close();
}

$pageTitle = "کلاس‌ها";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">کلاس‌ها</h1>

<?php if ($canEdit) { ?>
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h6 mb-3"><?php echo $editClass ? "ویرایش کلاس" : "افزودن کلاس جدید"; ?></h2>
            <form method="POST" action="classes.php" class="row g-3">
                <input type="hidden" name="action" value="<?php echo $editClass ? "edit" : "add"; ?>">
                <?php if ($editClass) { ?>
                    <input type="hidden" name="classId" value="<?php echo (int)$editClass["id"]; ?>">
                <?php } ?>

                <div class="col-md-4">
                    <label for="grade-level" class="form-label">پایه</label>
                    <select name="gradeLevelId" id="grade-level" class="form-select" <?php echo $editClass ? "disabled" : ""; ?>>
                        <?php foreach ($gradeLevels as $level) { ?>
                            <option value="<?php echo (int)$level["id"]; ?>" <?php echo ($editClass && (int)$editClass["gradeLevelId"] === (int)$level["id"]) ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($level["name"]); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="class-name" class="form-label">نام کلاس</label>
                    <input type="text" class="form-control" name="name" id="class-name" maxlength="9" placeholder="701" value="<?php echo $editClass ? htmlspecialchars($editClass["name"]) : ""; ?>">
                </div>

                <div class="col-md-4">
                    <label for="capacity" class="form-label">ظرفیت</label>
                    <input type="tel" class="form-control" name="capacity" id="capacity" maxlength="2" placeholder="30" value="<?php echo $editClass ? (int)$editClass["capacity"] : ""; ?>">
                </div>

                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?php echo $editClass ? "ذخیره تغییرات" : "ساخت کلاس"; ?></button>
                    <?php if ($editClass) { ?>
                        <a href="classes.php" class="btn btn-outline-secondary">انصراف</a>
                    <?php } ?>
                </div>
            </form>
            <?php if ($editClass) { ?>
                <p class="text-muted small mt-3 mb-0">پایه‌ی یک کلاس بعد از ساخته شدن تغییر نمی‌کند.</p>
            <?php } ?>
        </div>
    </div>
<?php } ?>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>پایه</th>
                    <th>نام کلاس</th>
                    <th>دانش‌آموزان</th>
                    <th>ظرفیت</th>
                    <th>تعداد دروس</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($classes) === 0) { ?>
                    <tr>
                        <td colspan="6" class="text-muted">هنوز کلاسی ساخته نشده است.</td>
                    </tr>
                <?php } ?>
                <?php foreach ($classes as $class) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($class["gradeName"]); ?></td>
                        <td><?php echo htmlspecialchars($class["name"]); ?></td>
                        <td>
                            <?php echo (int)$class["studentCount"]; ?>
                            <?php if ((int)$class["studentCount"] >= (int)$class["capacity"]) { ?>
                                <span class="badge text-bg-warning">پر</span>
                            <?php } ?>
                        </td>
                        <td><?php echo (int)$class["capacity"]; ?></td>
                        <td><?php echo (int)$class["courseCount"]; ?></td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="class-students.php?classId=<?php echo (int)$class["id"]; ?>" class="btn btn-sm btn-outline-primary">دانش‌آموزان</a>

                                <?php if ($canEdit) { ?>
                                    <a href="classes.php?edit=<?php echo (int)$class["id"]; ?>" class="btn btn-sm btn-outline-secondary">ویرایش</a>

                                    <form method="POST" action="classes.php" onsubmit="return confirm('این کلاس حذف شود؟');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="classId" value="<?php echo (int)$class["id"]; ?>">
                                        <?php if ((int)$class["studentCount"] > 0 || (int)$class["gradeCount"] > 0 || (int)$class["scheduleCount"] > 0) { ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger" disabled title="کلاس دانش‌آموز، نمره یا برنامه هفتگی دارد">حذف</button>
                                        <?php } else { ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">حذف</button>
                                        <?php } ?>
                                    </form>
                                <?php } ?>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>