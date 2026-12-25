<?php
require_once "../guard.php";
requireRole(["executive_vp", "principal", "academic_vp"]);

// Only the executive VP can change the student file (the others can only view it)
$canEdit = ($_SESSION["role"] === "executive_vp");

$namePattern = '/^[\x{0600}-\x{06FF}\x{200C}\s]{2,100}$/u';

// find one student together with the file and the class (null if the id is not a student)
function findStudent($conn, $studentId)
{
    $stm = $conn->prepare("SELECT u.id, u.firstName, u.lastName, u.fatherName, u.nationalCode, u.phoneNumber, u.status, u.createdAt,
        sp.guardianName, sp.guardianPhone, sp.address, sp.classId, c.name AS className, c.gradeLevelId
        FROM users u
        JOIN student_profiles sp ON sp.userId = u.id
        LEFT JOIN classes c ON c.id = sp.classId
        WHERE u.id=? AND u.role='student'");
    $stm->bind_param("i", $studentId);
    $stm->execute();
    $student = $stm->get_result()->fetch_assoc();
    $stm->close();
    return $student;
}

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

// The student id comes from the form on POST, from the URL on GET
$studentId = 0;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $studentId = (int)postValue("studentId");
} elseif (isset($_GET["id"])) {
    $studentId = (int)$_GET["id"];
}

$student = findStudent($conn, $studentId);
if ($student === null) {
    setFlash("error", "پرونده‌ی دانش‌آموز پیدا نشد.");
    header("location: students.php");
    exit;
}

$currentClassId = ($student["classId"] === null) ? 0 : (int)$student["classId"];
$backUrl = "student-edit.php?id=" . $studentId;

// ---------- Handle form submission ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // The server rejects every POST from users who cannot edit
    if (!$canEdit) {
        setFlash("error", "شما اجازه ویرایش پرونده را ندارید.");
        header("location: " . $backUrl);
        exit;
    }

    $phoneNumber = toEnglishDigits(postValue("phoneNumber"));
    $guardianName = postValue("guardianName");
    $guardianPhone = toEnglishDigits(postValue("guardianPhone"));
    $address = postValue("address");
    $targetClassId = (int)postValue("classId");

    $errors = [];

    if (!preg_match('/^09\d{9}$/', $phoneNumber)) {
        $errors["phoneNumber"] = "شماره تلفن باید ۱۱ رقم باشد و با ۰۹ شروع شود.";
    }
    // the guardian fields can stay empty while the file is not complete
    if ($guardianName !== "" && !preg_match($namePattern, $guardianName)) {
        $errors["guardianName"] = "نام ولی باید فارسی و بین ۲ تا ۱۰۰ حرف باشد.";
    }
    if ($guardianPhone !== "" && !preg_match('/^09\d{9}$/', $guardianPhone)) {
        $errors["guardianPhone"] = "تلفن ولی باید ۱۱ رقم باشد و با ۰۹ شروع شود.";
    }
    if (mb_strlen($address) > 255) {
        $errors["address"] = "آدرس نباید بیشتر از ۲۵۵ حرف باشد.";
    }

    // class: 0 or the same class means "no change"
    $newClass = null;
    if ($targetClassId > 0 && $targetClassId !== $currentClassId) {
        $stm = $conn->prepare("SELECT id, name, capacity, gradeLevelId FROM classes WHERE id=?");
        $stm->bind_param("i", $targetClassId);
        $stm->execute();
        $newClass = $stm->get_result()->fetch_assoc();
        $stm->close();

        if ($newClass === null) {
            $errors["classId"] = "کلاس انتخاب‌شده معتبر نیست.";
        } elseif ($currentClassId > 0 && (int)$newClass["gradeLevelId"] !== (int)$student["gradeLevelId"]) {
            // a student who already has a class can only move inside the same grade level
            $errors["classId"] = "جابه‌جایی فقط بین کلاس‌های همان پایه ممکن است.";
        } elseif (studentCount($conn, $targetClassId) >= (int)$newClass["capacity"]) {
            $errors["classId"] = "ظرفیت کلاس انتخاب‌شده پر است.";
        }
    }

    if (count($errors) > 0) {
        $_SESSION["studentErrors"] = $errors;
        $_SESSION["studentOld"] = [
            "phoneNumber" => $phoneNumber,
            "guardianName" => $guardianName,
            "guardianPhone" => $guardianPhone,
            "address" => $address,
            "classId" => $targetClassId
        ];
        header("location: " . $backUrl);
        exit;
    }

    // the class stays the same unless a new valid class was chosen
    $finalClassId = null;
    if ($newClass !== null) {
        $finalClassId = (int)$newClass["id"];
    } elseif ($currentClassId > 0) {
        $finalClassId = $currentClassId;
    }

    $conn->begin_transaction();

    $stm = $conn->prepare("UPDATE users SET phoneNumber=? WHERE id=? AND role='student'");
    $stm->bind_param("si", $phoneNumber, $studentId);
    $stm->execute();
    $stm->close();

    $stm = $conn->prepare("UPDATE student_profiles SET guardianName=?, guardianPhone=?, address=?, classId=? WHERE userId=?");
    $stm->bind_param("sssii", $guardianName, $guardianPhone, $address, $finalClassId, $studentId);
    $stm->execute();
    $stm->close();

    $conn->commit();

    $details = $student["firstName"] . " " . $student["lastName"] . " | کد ملی: " . $student["nationalCode"];
    if ($newClass !== null) {
        $oldClassName = ($currentClassId > 0) ? $student["className"] : "بدون کلاس";
        $details .= " | کلاس: " . $oldClassName . " ← " . $newClass["name"];
    }
    logActivity($conn, "edit_student", $details);
    setFlash("success", "پرونده‌ی دانش‌آموز ذخیره شد.");

    header("location: " . $backUrl);
    exit;
}

// ---------- Load data for display ----------
$errors = [];
$old = [];
if (isset($_SESSION["studentErrors"])) {
    $errors = $_SESSION["studentErrors"];
    unset($_SESSION["studentErrors"]);
}
if (isset($_SESSION["studentOld"])) {
    $old = $_SESSION["studentOld"];
    unset($_SESSION["studentOld"]);
}

$formValues = [
    "phoneNumber" => $student["phoneNumber"],
    "guardianName" => $student["guardianName"],
    "guardianPhone" => $student["guardianPhone"],
    "address" => $student["address"],
    "classId" => $currentClassId
];
// after a validation error, show what the user typed
foreach ($old as $key => $value) {
    $formValues[$key] = $value;
}

// classes the student can be placed in: only the same grade level if he/she already has a class
$gradeFilter = ($currentClassId > 0) ? (int)$student["gradeLevelId"] : 0;
$classOptions = [];
$stm = $conn->prepare("SELECT c.id, c.name, c.capacity, g.name AS gradeName, (SELECT COUNT(*) FROM student_profiles sp WHERE sp.classId = c.id) AS studentCount FROM classes c JOIN grade_levels g ON g.id = c.gradeLevelId WHERE (? = 0 OR c.gradeLevelId = ?) ORDER BY c.gradeLevelId, c.name");
$stm->bind_param("ii", $gradeFilter, $gradeFilter);
$stm->execute();
$result = $stm->get_result();
while ($row = $result->fetch_assoc()) {
    $classOptions[] = $row;
}
$stm->close();

$pageTitle = "پرونده‌ی " . $student["firstName"] . " " . $student["lastName"];
include "../includes/header.php";
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">پرونده‌ی <?php echo htmlspecialchars($student["firstName"] . " " . $student["lastName"]); ?></h1>
    <a href="students.php" class="btn btn-outline-secondary btn-sm">بازگشت به فهرست</a>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h6 mb-3">اطلاعات ثبت‌نام</h2>
        <div class="row g-3">
            <div class="col-md-3"><span class="text-muted small d-block">نام</span><?php echo htmlspecialchars($student["firstName"]); ?></div>
            <div class="col-md-3"><span class="text-muted small d-block">نام خانوادگی</span><?php echo htmlspecialchars($student["lastName"]); ?></div>
            <div class="col-md-3"><span class="text-muted small d-block">نام پدر</span><?php echo htmlspecialchars($student["fatherName"]); ?></div>
            <div class="col-md-3"><span class="text-muted small d-block">کد ملی</span><?php echo htmlspecialchars($student["nationalCode"]); ?></div>
            <div class="col-md-3"><span class="text-muted small d-block">تاریخ ثبت‌نام</span><?php echo jalaliDate($student["createdAt"]); ?></div>
            <div class="col-md-3">
                <span class="text-muted small d-block">وضعیت حساب</span>
                <?php if ($student["status"] === "active") { ?>
                    <span class="badge text-bg-success">فعال</span>
                <?php } else { ?>
                    <span class="badge text-bg-secondary">غیرفعال</span>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <h2 class="h6 mb-3">اطلاعات پرونده</h2>
        <form method="POST" action="student-edit.php">
            <input type="hidden" name="studentId" value="<?php echo (int)$student["id"]; ?>">

            <fieldset class="row g-3" <?php echo $canEdit ? "" : "disabled"; ?>>
                <div class="col-md-4">
                    <label for="phone" class="form-label">تلفن دانش‌آموز</label>
                    <input type="tel" class="<?php echo inputClass($errors, "phoneNumber"); ?>" name="phoneNumber" id="phone" maxlength="11" placeholder="09123456789" value="<?php echo htmlspecialchars($formValues["phoneNumber"]); ?>">
                    <?php showError($errors, "phoneNumber"); ?>
                </div>

                <div class="col-md-4">
                    <label for="guardian-name" class="form-label">نام ولی</label>
                    <input type="text" class="<?php echo inputClass($errors, "guardianName"); ?>" name="guardianName" id="guardian-name" maxlength="100" value="<?php echo htmlspecialchars($formValues["guardianName"]); ?>">
                    <?php showError($errors, "guardianName"); ?>
                </div>

                <div class="col-md-4">
                    <label for="guardian-phone" class="form-label">تلفن ولی</label>
                    <input type="tel" class="<?php echo inputClass($errors, "guardianPhone"); ?>" name="guardianPhone" id="guardian-phone" maxlength="11" placeholder="09123456789" value="<?php echo htmlspecialchars($formValues["guardianPhone"]); ?>">
                    <?php showError($errors, "guardianPhone"); ?>
                </div>

                <div class="col-md-8">
                    <label for="address" class="form-label">آدرس</label>
                    <textarea class="<?php echo inputClass($errors, "address"); ?>" name="address" id="address" rows="2" maxlength="255"><?php echo htmlspecialchars($formValues["address"]); ?></textarea>
                    <?php showError($errors, "address"); ?>
                </div>

                <div class="col-md-4">
                    <label for="class-id" class="form-label">کلاس</label>
                    <select name="classId" id="class-id" class="form-select<?php echo isset($errors["classId"]) ? " is-invalid" : ""; ?>">
                        <?php if ($currentClassId === 0) { ?>
                            <option value="0">بدون کلاس</option>
                        <?php } ?>
                        <?php foreach ($classOptions as $option) { ?>
                            <?php $optionFull = ((int)$option["studentCount"] >= (int)$option["capacity"]); ?>
                            <?php $optionIsCurrent = ((int)$option["id"] === $currentClassId); ?>
                            <option value="<?php echo (int)$option["id"]; ?>"
                                <?php echo ((int)$option["id"] === (int)$formValues["classId"]) ? "selected" : ""; ?>
                                <?php echo ($optionFull && !$optionIsCurrent) ? "disabled" : ""; ?>>
                                <?php echo htmlspecialchars($option["gradeName"] . " - " . $option["name"]); ?>
                                (<?php echo (int)$option["studentCount"]; ?>/<?php echo (int)$option["capacity"]; ?>)<?php echo ($optionFull && !$optionIsCurrent) ? " - پر" : ""; ?>
                            </option>
                        <?php } ?>
                    </select>
                    <?php showError($errors, "classId"); ?>
                    <?php if ($currentClassId > 0) { ?>
                        <div class="form-text">جابه‌جایی فقط بین کلاس‌های همین پایه ممکن است.</div>
                    <?php } ?>
                </div>
            </fieldset>

            <?php if ($canEdit) { ?>
                <button type="submit" class="btn btn-primary mt-3">ذخیره پرونده</button>
            <?php } ?>
        </form>
    </div>
</div>

<?php include "../includes/footer.php"; ?>