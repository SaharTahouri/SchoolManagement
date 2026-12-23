<?php
require_once "../guard.php";
requireRole(["academic_vp", "principal", "executive_vp"]);

// Only the academic VP can change data, the others can only view
$canEdit = ($_SESSION["role"] === "academic_vp");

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

// Find the selected date (default: today, future dates are not allowed)
$today = date("Y-m-d");
$date = $today;
$requestedDate = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $requestedDate = postValue("date");
} elseif (isset($_GET["date"]) && is_string($_GET["date"])) {
    $requestedDate = trim($_GET["date"]);
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $requestedDate)) {
    $parts = explode("-", $requestedDate);
    if (checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0])) {
        $date = $requestedDate;
    }
}
$dateIsFuture = ($date > $today);

// Load the active students of the selected class
$students = [];
if ($selectedClass !== null) {
    $stm = $conn->prepare("SELECT u.id, u.firstName, u.lastName FROM users u JOIN student_profiles sp ON sp.userId = u.id WHERE sp.classId=? AND u.status='active' AND u.role='student' ORDER BY u.lastName, u.firstName");
    $stm->bind_param("i", $classId);
    $stm->execute();
    $result = $stm->get_result();
    while ($row = $result->fetch_assoc()) {
        $students[(int)$row["id"]] = $row;
    }
    $stm->close();
}

$backUrl = "attendance.php?classId=" . $classId . "&date=" . $date;

// ---------- Handle save ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!$canEdit) {
        setFlash("error", "شما اجازه ثبت غیبت را ندارید.");
        header("location: attendance.php");
        exit;
    }
    if ($selectedClass === null) {
        setFlash("error", "کلاس انتخاب‌شده معتبر نیست.");
        header("location: attendance.php");
        exit;
    }
    if ($dateIsFuture) {
        setFlash("error", "ثبت غیبت برای تاریخ آینده ممکن نیست.");
        header("location: " . $backUrl);
        exit;
    }

    $submitted = [];
    if (isset($_POST["status"]) && is_array($_POST["status"])) {
        $submitted = $_POST["status"];
    }
    $submittedMinutes = [];
    if (isset($_POST["minutes"]) && is_array($_POST["minutes"])) {
        $submittedMinutes = $_POST["minutes"];
    }

    $recordedBy = (int)$_SESSION["userId"];
    $allowed = ["present", "absent", "late"];

    // Validate everything first, so nothing is saved if one value is wrong
    $items = [];
    $error = "";
    foreach ($submitted as $studentId => $value) {
        $studentId = (int)$studentId;

        // The student must really belong to the selected class
        if (!isset($students[$studentId])) {
            continue;
        }
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            continue;
        }

        $minutes = null;
        if ($value === "late") {
            $rawMinutes = "";
            if (isset($submittedMinutes[$studentId]) && is_string($submittedMinutes[$studentId])) {
                $rawMinutes = trim(toEnglishDigits($submittedMinutes[$studentId]));
            }
            if (!preg_match('/^\d{1,3}$/', $rawMinutes) || (int)$rawMinutes < 1 || (int)$rawMinutes > 120) {
                $error = "مدت تأخیر «" . $students[$studentId]["firstName"] . " " . $students[$studentId]["lastName"] . "» باید عددی بین ۱ تا ۱۲۰ دقیقه باشد.";
                break;
            }
            $minutes = (int)$rawMinutes;
        }

        $items[] = [$studentId, $value, $minutes];
    }

    if ($error !== "") {
        setFlash("error", $error);
        header("location: " . $backUrl);
        exit;
    }

    $conn->begin_transaction();
    try {
        foreach ($items as $item) {
            $studentId = $item[0];
            $value = $item[1];
            $minutes = $item[2];

            if ($value === "present") {
                // Present = no row
                $stm = $conn->prepare("DELETE FROM attendance WHERE studentId=? AND attendanceDate=?");
                $stm->bind_param("is", $studentId, $date);
                $stm->execute();
                $stm->close();
            } else {
                // Absent or late: insert, or update if a row already exists
                // (minutes is NULL for absent)
                $stm = $conn->prepare("INSERT INTO attendance (studentId, attendanceDate, status, lateMinutes, recordedBy) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status=VALUES(status), lateMinutes=VALUES(lateMinutes), recordedBy=VALUES(recordedBy)");
                $stm->bind_param("issii", $studentId, $date, $value, $minutes, $recordedBy);
                $stm->execute();
                $stm->close();
            }
        }
        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        setFlash("error", "ذخیره غیبت با خطا مواجه شد.");
        header("location: " . $backUrl);
        exit;
    }

    logActivity($conn, "save_attendance", "کلاس: " . $selectedClass["name"] . " - تاریخ: " . $date);
    setFlash("success", "حضور و غیاب ذخیره شد.");
    header("location: " . $backUrl);
    exit;
}

// ---------- Load saved attendance of this date ----------
$saved = [];
$savedMinutes = [];
if ($selectedClass !== null && count($students) > 0) {
    $stm = $conn->prepare("SELECT a.studentId, a.status, a.lateMinutes FROM attendance a JOIN student_profiles sp ON sp.userId = a.studentId WHERE sp.classId=? AND a.attendanceDate=?");
    $stm->bind_param("is", $classId, $date);
    $stm->execute();
    $result = $stm->get_result();
    while ($row = $result->fetch_assoc()) {
        $saved[(int)$row["studentId"]] = $row["status"];
        $savedMinutes[(int)$row["studentId"]] = $row["lateMinutes"];
    }
    $stm->close();
}

$pageTitle = "حضور و غیاب";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">ثبت حضور و غیاب</h1>

<form method="GET" action="attendance.php" class="row g-2 align-items-end mb-4">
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
        <label class="form-label">تاریخ (شمسی: <?php echo htmlspecialchars(jalaliDate($date)); ?>)</label>
        <input type="date" name="date" class="form-control" max="<?php echo $today; ?>" value="<?php echo htmlspecialchars($date); ?>">
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-primary">نمایش</button>
    </div>
</form>

<?php if ($selectedClass === null) { ?>
    <p class="text-muted">یک کلاس انتخاب کنید.</p>
<?php } elseif ($dateIsFuture) { ?>
    <p class="text-danger">ثبت غیبت برای تاریخ آینده ممکن نیست.</p>
<?php } elseif (count($students) === 0) { ?>
    <p class="text-muted">برای این کلاس دانش‌آموز فعالی ثبت نشده است.</p>
<?php } else { ?>
    <form method="POST" action="attendance.php">
        <input type="hidden" name="classId" value="<?php echo $classId; ?>">
        <input type="hidden" name="date" value="<?php echo htmlspecialchars($date); ?>">

        <div class="card shadow-sm">
            <div class="card-body">
                <table class="table align-middle mb-3">
                    <thead>
                        <tr>
                            <th>دانش‌آموز</th>
                            <th>وضعیت</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student) {
                            $id = (int)$student["id"];
                            $current = isset($saved[$id]) ? $saved[$id] : "present";
                            $currentMinutes = (isset($savedMinutes[$id]) && $savedMinutes[$id] !== null) ? (int)$savedMinutes[$id] : "";
                            $disabled = $canEdit ? "" : "disabled";
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student["firstName"] . " " . $student["lastName"]); ?></td>
                                <td>
                                    <div class="d-flex gap-3 align-items-center flex-wrap">
                                        <label>
                                            <input type="radio" class="status-radio" name="status[<?php echo $id; ?>]" value="present" <?php echo ($current === "present") ? "checked" : ""; ?> <?php echo $disabled; ?>> حاضر
                                        </label>
                                        <label>
                                            <input type="radio" class="status-radio" name="status[<?php echo $id; ?>]" value="absent" <?php echo ($current === "absent") ? "checked" : ""; ?> <?php echo $disabled; ?>> غایب
                                        </label>
                                        <label>
                                            <input type="radio" class="status-radio" name="status[<?php echo $id; ?>]" value="late" <?php echo ($current === "late") ? "checked" : ""; ?> <?php echo $disabled; ?>> تأخیر
                                        </label>
                                        <input type="text" inputmode="numeric" maxlength="3" dir="ltr" placeholder="دقیقه"
                                               class="form-control form-control-sm minutes-input" style="width: 90px;"
                                               name="minutes[<?php echo $id; ?>]"
                                               value="<?php echo $currentMinutes; ?>"
                                               <?php echo ($current === "late" && $canEdit) ? "" : "disabled"; ?>>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>

                <?php if ($canEdit) { ?>
                    <button type="submit" class="btn btn-primary">ذخیره</button>
                <?php } ?>
            </div>
        </div>
    </form>

    <?php if ($canEdit) { ?>
        <script>
            // Enable the minutes box only when "late" is selected
            document.querySelectorAll(".status-radio").forEach(function (radio) {
                radio.addEventListener("change", function () {
                    var row = radio.closest("td");
                    var box = row.querySelector(".minutes-input");
                    var isLate = row.querySelector(".status-radio[value='late']").checked;
                    box.disabled = !isLate;
                    if (!isLate) {
                        box.value = "";
                    }
                });
            });
        </script>
    <?php } ?>
<?php } ?>

<?php include "../includes/footer.php"; ?>
