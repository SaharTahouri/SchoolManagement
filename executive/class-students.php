<?php
require_once "../guard.php";
requireRole(["executive_vp", "academic_vp", "principal"]);

// The executive VP and the academic VP can assign students, the principal can only view
$canAssign = ($_SESSION["role"] === "executive_vp" || $_SESSION["role"] === "academic_vp");

// The class id comes from the form on POST, from the URL on GET
$classId = 0;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $classId = (int)postValue("classId");
} elseif (isset($_GET["classId"])) {
    $classId = (int)$_GET["classId"];
}

$stm = $conn->prepare("SELECT c.id, c.gradeLevelId, c.name, c.capacity, g.name AS gradeName FROM classes c JOIN grade_levels g ON g.id = c.gradeLevelId WHERE c.id=?");
$stm->bind_param("i", $classId);
$stm->execute();
$class = $stm->get_result()->fetch_assoc();
$stm->close();

if ($class === null) {
    setFlash("error", "کلاس موردنظر پیدا نشد.");
    header("location: classes.php");
    exit;
}

$backUrl = "class-students.php?classId=" . $classId;

// number of students in one class
function studentCount($conn, $classId)
{
    $stm = $conn->prepare("SELECT COUNT(*) AS total FROM student_profiles WHERE classId=?");
    $stm->bind_param("i", $classId);
    $stm->execute();
    $row = $stm->get_result()->fetch_assoc();
    $stm->close();
    return (int)$row["total"];
}

// ---------- Handle form submissions ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // The server rejects every POST from users who cannot assign students
    if (!$canAssign) {
        setFlash("error", "شما اجازه تغییر دانش‌آموزان کلاس را ندارید.");
        header("location: " . $backUrl);
        exit;
    }

    $action = postValue("action");
    $studentId = (int)postValue("studentId");

    if ($action === "add") {
        // The student must be active and must not be in any class yet
        $stm = $conn->prepare("SELECT u.firstName, u.lastName FROM users u JOIN student_profiles sp ON sp.userId = u.id WHERE u.id=? AND u.role='student' AND u.status='active' AND sp.classId IS NULL");
        $stm->bind_param("i", $studentId);
        $stm->execute();
        $student = $stm->get_result()->fetch_assoc();
        $stm->close();

        if ($student === null) {
            setFlash("error", "این دانش‌آموز پیدا نشد یا قبلاً کلاس دارد.");
        } elseif (studentCount($conn, $classId) >= (int)$class["capacity"]) {
            setFlash("error", "ظرفیت این کلاس پر است.");
        } else {
            $stm = $conn->prepare("UPDATE student_profiles SET classId=? WHERE userId=? AND classId IS NULL");
            $stm->bind_param("ii", $classId, $studentId);
            $stm->execute();
            $stm->close();

            $fullName = $student["firstName"] . " " . $student["lastName"];
            logActivity($conn, "assign_student", $fullName . " | کلاس: " . $class["name"]);
            setFlash("success", $fullName . " به کلاس " . $class["name"] . " اضافه شد.");
        }
    } elseif ($action === "transfer") {
        $targetId = (int)postValue("targetClassId");

        // The student must be in this class
        $stm = $conn->prepare("SELECT u.firstName, u.lastName FROM users u JOIN student_profiles sp ON sp.userId = u.id WHERE u.id=? AND u.role='student' AND sp.classId=?");
        $stm->bind_param("ii", $studentId, $classId);
        $stm->execute();
        $student = $stm->get_result()->fetch_assoc();
        $stm->close();

        // The target class must be another class of the same grade level
        $stm = $conn->prepare("SELECT id, name, capacity FROM classes WHERE id=? AND gradeLevelId=? AND id<>?");
        $stm->bind_param("iii", $targetId, $class["gradeLevelId"], $classId);
        $stm->execute();
        $target = $stm->get_result()->fetch_assoc();
        $stm->close();

        if ($student === null) {
            setFlash("error", "این دانش‌آموز در این کلاس نیست.");
        } elseif ($target === null) {
            setFlash("error", "کلاس مقصد معتبر نیست (باید کلاس دیگری از همین پایه باشد).");
        } elseif (studentCount($conn, $targetId) >= (int)$target["capacity"]) {
            setFlash("error", "ظرفیت کلاس مقصد پر است.");
        } else {
            $stm = $conn->prepare("UPDATE student_profiles SET classId=? WHERE userId=? AND classId=?");
            $stm->bind_param("iii", $targetId, $studentId, $classId);
            $stm->execute();
            $stm->close();

            $fullName = $student["firstName"] . " " . $student["lastName"];
            logActivity($conn, "transfer_student", $fullName . " | از " . $class["name"] . " به " . $target["name"]);
            setFlash("success", $fullName . " به کلاس " . $target["name"] . " منتقل شد.");
        }
    }

    header("location: " . $backUrl);
    exit;
}

// ---------- Load data for display ----------
// students of this class
$students = [];
$stm = $conn->prepare("SELECT u.id, u.firstName, u.lastName, u.nationalCode, u.phoneNumber, u.status FROM student_profiles sp JOIN users u ON u.id = sp.userId WHERE sp.classId=? ORDER BY u.lastName, u.firstName");
$stm->bind_param("i", $classId);
$stm->execute();
$result = $stm->get_result();
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}
$stm->close();

// active students who do not have a class yet
$unassigned = [];
$result = $conn->query("SELECT u.id, u.firstName, u.lastName, u.nationalCode FROM users u JOIN student_profiles sp ON sp.userId = u.id WHERE u.role='student' AND u.status='active' AND sp.classId IS NULL ORDER BY u.lastName, u.firstName");
while ($row = $result->fetch_assoc()) {
    $unassigned[] = $row;
}

// other classes of the same grade level (for transfer)
$otherClasses = [];
$stm = $conn->prepare("SELECT c.id, c.name, c.capacity, (SELECT COUNT(*) FROM student_profiles sp WHERE sp.classId = c.id) AS studentCount FROM classes c WHERE c.gradeLevelId=? AND c.id<>? ORDER BY c.name");
$stm->bind_param("ii", $class["gradeLevelId"], $classId);
$stm->execute();
$result = $stm->get_result();
while ($row = $result->fetch_assoc()) {
    $otherClasses[] = $row;
}
$stm->close();

$studentTotal = count($students);
$isFull = ($studentTotal >= (int)$class["capacity"]);

$pageTitle = "دانش‌آموزان کلاس " . $class["name"];
include "../includes/header.php";
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">
        دانش‌آموزان کلاس <?php echo htmlspecialchars($class["name"]); ?>
        <small class="text-muted">(<?php echo htmlspecialchars($class["gradeName"]); ?>)</small>
    </h1>
    <a href="classes.php" class="btn btn-outline-secondary btn-sm">بازگشت به کلاس‌ها</a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <p class="mb-3">
            تعداد دانش‌آموزان: <strong><?php echo $studentTotal; ?></strong> از <strong><?php echo (int)$class["capacity"]; ?></strong>
            <?php if ($isFull) { ?>
                <span class="badge text-bg-warning">ظرفیت پر است</span>
            <?php } ?>
        </p>

        <?php if ($canAssign) { ?>
            <form method="POST" action="class-students.php" class="d-flex flex-wrap gap-2">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="classId" value="<?php echo $classId; ?>">

                <select name="studentId" class="form-select w-auto" <?php echo ($isFull || count($unassigned) === 0) ? "disabled" : ""; ?>>
                    <?php if (count($unassigned) === 0) { ?>
                        <option value="">دانش‌آموز بدون کلاسی وجود ندارد</option>
                    <?php } ?>
                    <?php foreach ($unassigned as $student) { ?>
                        <option value="<?php echo (int)$student["id"]; ?>">
                            <?php echo htmlspecialchars($student["firstName"] . " " . $student["lastName"] . " - " . $student["nationalCode"]); ?>
                        </option>
                    <?php } ?>
                </select>
                <button type="submit" class="btn btn-primary" <?php echo ($isFull || count($unassigned) === 0) ? "disabled" : ""; ?>>افزودن به کلاس</button>
            </form>
        <?php } ?>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>نام و نام خانوادگی</th>
                    <th>کد ملی</th>
                    <th>تلفن</th>
                    <?php if ($canAssign) { ?>
                        <th>انتقال به کلاس دیگر</th>
                    <?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($studentTotal === 0) { ?>
                    <tr>
                        <td colspan="4" class="text-muted">هنوز دانش‌آموزی در این کلاس نیست.</td>
                    </tr>
                <?php } ?>
                <?php foreach ($students as $student) { ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($student["firstName"] . " " . $student["lastName"]); ?>
                            <?php if ($student["status"] !== "active") { ?>
                                <span class="badge text-bg-secondary">غیرفعال</span>
                            <?php } ?>
                        </td>
                        <td><?php echo htmlspecialchars($student["nationalCode"]); ?></td>
                        <td><?php echo htmlspecialchars($student["phoneNumber"]); ?></td>
                        <?php if ($canAssign) { ?>
                            <td>
                                <?php if (count($otherClasses) === 0) { ?>
                                    <span class="text-muted small">کلاس دیگری در این پایه نیست</span>
                                <?php } else { ?>
                                    <form method="POST" action="class-students.php" class="d-flex gap-2">
                                        <input type="hidden" name="action" value="transfer">
                                        <input type="hidden" name="classId" value="<?php echo $classId; ?>">
                                        <input type="hidden" name="studentId" value="<?php echo (int)$student["id"]; ?>">

                                        <select name="targetClassId" class="form-select form-select-sm w-auto">
                                            <?php foreach ($otherClasses as $other) { ?>
                                                <?php $otherFull = ((int)$other["studentCount"] >= (int)$other["capacity"]); ?>
                                                <option value="<?php echo (int)$other["id"]; ?>" <?php echo $otherFull ? "disabled" : ""; ?>>
                                                    <?php echo htmlspecialchars($other["name"]); ?> (<?php echo (int)$other["studentCount"]; ?>/<?php echo (int)$other["capacity"]; ?>)<?php echo $otherFull ? " - پر" : ""; ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary" onclick="return confirm('این دانش‌آموز به کلاس انتخاب‌شده منتقل شود؟');">انتقال</button>
                                    </form>
                                <?php } ?>
                            </td>
                        <?php } ?>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>