<?php
require_once "../guard.php";
requireRole(["academic_vp", "principal", "executive_vp"]);

// Only the academic VP can change data, the others can only view
$canEdit = ($_SESSION["role"] === "academic_vp");

// Load all classes with their grade level name
$classes = [];
$result = $conn->query("SELECT cl.id, cl.name, cl.gradeLevelId, g.name AS gradeName FROM classes cl JOIN grade_levels g ON g.id = cl.gradeLevelId ORDER BY g.id, cl.name");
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

// Load all teachers (used for the drop-down lists)
$teachers = [];
$result = $conn->query("SELECT id, firstName, lastName, specialty FROM teachers ORDER BY lastName, firstName");
while ($row = $result->fetch_assoc()) {
    $teachers[] = $row;
}

// ---------- Handle save ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!$canEdit) {
        setFlash("error", "شما اجازه تغییر تخصیص معلمان را ندارید.");
        header("location: assignments.php");
        exit;
    }
    if ($selectedClass === null) {
        setFlash("error", "کلاس انتخاب‌شده معتبر نیست.");
        header("location: assignments.php");
        exit;
    }

    // Teacher ids that really exist
    $validTeacherIds = [];
    foreach ($teachers as $teacher) {
        $validTeacherIds[] = (int)$teacher["id"];
    }

    $submitted = [];
    if (isset($_POST["teacher"]) && is_array($_POST["teacher"])) {
        $submitted = $_POST["teacher"];
    }

    $saved = 0;
    foreach ($submitted as $classCourseId => $teacherValue) {
        $classCourseId = (int)$classCourseId;
        $teacherId = null;

        if ($teacherValue !== "") {
            $teacherId = (int)$teacherValue;
            if (!in_array($teacherId, $validTeacherIds, true)) {
                continue;
            }
        }

        // "AND classId=?" makes sure the row belongs to the selected class
        $stm = $conn->prepare("UPDATE class_courses SET teacherId=? WHERE id=? AND classId=?");
        $stm->bind_param("iii", $teacherId, $classCourseId, $classId);
        $stm->execute();
        $stm->close();
        $saved++;
    }

    logActivity($conn, "assign_teachers", "کلاس: " . $selectedClass["name"]);
    setFlash("success", "تخصیص معلمان ذخیره شد.");
    header("location: assignments.php?classId=" . $classId);
    exit;
}

// ---------- Create missing class_courses rows ----------
// The first time a class is opened, every course of its grade level is added to it
if ($canEdit && $selectedClass !== null) {
    $gradeLevelId = (int)$selectedClass["gradeLevelId"];

    $stm = $conn->prepare("SELECT id FROM courses WHERE gradeLevelId=? AND id NOT IN (SELECT courseId FROM class_courses WHERE classId=?)");
    $stm->bind_param("ii", $gradeLevelId, $classId);
    $stm->execute();
    $missing = $stm->get_result();
    $missingIds = [];
    while ($row = $missing->fetch_assoc()) {
        $missingIds[] = (int)$row["id"];
    }
    $stm->close();

    foreach ($missingIds as $missingCourseId) {
        $stm = $conn->prepare("INSERT INTO class_courses (classId, courseId) VALUES (?, ?)");
        $stm->bind_param("ii", $classId, $missingCourseId);
        $stm->execute();
        $stm->close();
    }
}

// ---------- Load data for display ----------
$rows = [];
if ($selectedClass !== null) {
    $stm = $conn->prepare("SELECT cc.id, c.name, c.coefficient, cc.teacherId FROM class_courses cc JOIN courses c ON c.id = cc.courseId WHERE cc.classId=? ORDER BY c.name");
    $stm->bind_param("i", $classId);
    $stm->execute();
    $result = $stm->get_result();
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stm->close();
}

$pageTitle = "تخصیص معلم به دروس";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">تخصیص معلم به دروس کلاس</h1>

<form method="GET" action="assignments.php" class="d-flex gap-2 mb-4">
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
<?php } else { ?>
    <form method="POST" action="assignments.php">
        <input type="hidden" name="classId" value="<?php echo $classId; ?>">

        <div class="card shadow-sm">
            <div class="card-body">
                <table class="table align-middle mb-3">
                    <thead>
                        <tr>
                            <th>درس</th>
                            <th>ضریب</th>
                            <th>معلم</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($rows) === 0) { ?>
                            <tr><td colspan="3" class="text-muted">برای پایه این کلاس هنوز درسی تعریف نشده است.</td></tr>
                        <?php } ?>
                        <?php foreach ($rows as $row) { ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row["name"]); ?></td>
                                <td><?php echo (float)$row["coefficient"]; ?></td>
                                <td>
                                    <select name="teacher[<?php echo (int)$row["id"]; ?>]" class="form-select" <?php echo $canEdit ? "" : "disabled"; ?>>
                                        <option value="">بدون معلم</option>
                                        <?php foreach ($teachers as $teacher) { ?>
                                            <option value="<?php echo (int)$teacher["id"]; ?>" <?php echo ((int)$row["teacherId"] === (int)$teacher["id"]) ? "selected" : ""; ?>>
                                                <?php echo htmlspecialchars($teacher["firstName"] . " " . $teacher["lastName"] . " (" . $teacher["specialty"] . ")"); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>

                <?php if ($canEdit && count($rows) > 0) { ?>
                    <button type="submit" class="btn btn-primary">ذخیره</button>
                <?php } ?>
            </div>
        </div>
    </form>
<?php } ?>

<?php include "../includes/footer.php"; ?>
