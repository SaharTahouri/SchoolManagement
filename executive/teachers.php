<?php
require_once "../guard.php";
requireRole(["executive_vp", "academic_vp", "principal"]);

// Only the executive VP can change teachers, the others can only view
$canEdit = ($_SESSION["role"] === "executive_vp");

$namePattern = '/^[\x{0600}-\x{06FF}\x{200C}\s]{2,50}$/u';

// find one teacher (null if the id does not exist)
function findTeacher($conn, $teacherId)
{
    $stm = $conn->prepare("SELECT id, firstName, lastName, specialty, phoneNumber FROM teachers WHERE id=?");
    $stm->bind_param("i", $teacherId);
    $stm->execute();
    $teacher = $stm->get_result()->fetch_assoc();
    $stm->close();
    return $teacher;
}

// ---------- Handle form submissions ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // The server rejects every POST from users who cannot edit
    if (!$canEdit) {
        setFlash("error", "شما اجازه تغییر اطلاعات معلمان را ندارید.");
        header("location: teachers.php");
        exit;
    }

    $action = postValue("action");
    $teacherId = (int)postValue("teacherId");

    if ($action === "add" || $action === "edit") {
        $firstName = postValue("firstName");
        $lastName = postValue("lastName");
        $specialty = postValue("specialty");
        $phoneNumber = toEnglishDigits(postValue("phoneNumber"));

        $backUrl = "teachers.php";
        if ($action === "edit") {
            $backUrl = "teachers.php?edit=" . $teacherId;
            if (findTeacher($conn, $teacherId) === null) {
                setFlash("error", "معلم موردنظر پیدا نشد.");
                header("location: teachers.php");
                exit;
            }
        }

        $errors = [];

        if (!preg_match($namePattern, $firstName)) {
            $errors["firstName"] = "نام باید فارسی و بین ۲ تا ۵۰ حرف باشد.";
        }
        if (!preg_match($namePattern, $lastName)) {
            $errors["lastName"] = "نام خانوادگی باید فارسی و بین ۲ تا ۵۰ حرف باشد.";
        }
        if (!preg_match($namePattern, $specialty)) {
            $errors["specialty"] = "تخصص باید فارسی و بین ۲ تا ۵۰ حرف باشد.";
        }
        if (!preg_match('/^09\d{9}$/', $phoneNumber)) {
            $errors["phoneNumber"] = "شماره تلفن باید ۱۱ رقم باشد و با ۰۹ شروع شود.";
        } else {
            // the same phone number must not belong to another teacher
            $excludeId = ($action === "edit") ? $teacherId : 0;
            $stm = $conn->prepare("SELECT id FROM teachers WHERE phoneNumber=? AND id<>?");
            $stm->bind_param("si", $phoneNumber, $excludeId);
            $stm->execute();
            if ($stm->get_result()->num_rows > 0) {
                $errors["phoneNumber"] = "این شماره برای معلم دیگری ثبت شده است.";
            }
            $stm->close();
        }

        if (count($errors) > 0) {
            $_SESSION["teacherErrors"] = $errors;
            $_SESSION["teacherOld"] = [
                "firstName" => $firstName,
                "lastName" => $lastName,
                "specialty" => $specialty,
                "phoneNumber" => $phoneNumber
            ];
            header("location: " . $backUrl);
            exit;
        }

        if ($action === "add") {
            $stm = $conn->prepare("INSERT INTO teachers (firstName, lastName, specialty, phoneNumber) VALUES (?, ?, ?, ?)");
            $stm->bind_param("ssss", $firstName, $lastName, $specialty, $phoneNumber);
            $stm->execute();
            $stm->close();

            logActivity($conn, "add_teacher", $firstName . " " . $lastName . " | " . $specialty);
            setFlash("success", "معلم «" . $firstName . " " . $lastName . "» اضافه شد.");
        } else {
            $stm = $conn->prepare("UPDATE teachers SET firstName=?, lastName=?, specialty=?, phoneNumber=? WHERE id=?");
            $stm->bind_param("ssssi", $firstName, $lastName, $specialty, $phoneNumber, $teacherId);
            $stm->execute();
            $stm->close();

            logActivity($conn, "edit_teacher", $firstName . " " . $lastName . " | " . $specialty);
            setFlash("success", "اطلاعات معلم ویرایش شد.");
        }
    } elseif ($action === "delete") {
        $teacher = findTeacher($conn, $teacherId);

        if ($teacher === null) {
            setFlash("error", "معلم موردنظر پیدا نشد.");
        } else {
            $fullName = $teacher["firstName"] . " " . $teacher["lastName"];

            // A teacher who teaches a course of a class cannot be deleted
            $stm = $conn->prepare("SELECT COUNT(*) AS total FROM class_courses WHERE teacherId=?");
            $stm->bind_param("i", $teacherId);
            $stm->execute();
            $courseCount = (int)$stm->get_result()->fetch_assoc()["total"];
            $stm->close();

            if ($courseCount > 0) {
                setFlash("error", "«" . $fullName . "» در " . $courseCount . " درس کلاس‌ها تدریس می‌کند. ابتدا در صفحه‌ی «تخصیص معلم» معلم دیگری را جایگزین کنید.");
            } else {
                $stm = $conn->prepare("DELETE FROM teachers WHERE id=?");
                $stm->bind_param("i", $teacherId);
                try {
                    $deleted = $stm->execute();
                } catch (mysqli_sql_exception $e) {
                    $deleted = false;
                }
                $stm->close();

                if ($deleted) {
                    logActivity($conn, "delete_teacher", $fullName . " | " . $teacher["specialty"]);
                    setFlash("success", "معلم «" . $fullName . "» حذف شد.");
                } else {
                    setFlash("error", "این معلم در بخش‌های دیگر استفاده شده و حذف نمی‌شود.");
                }
            }
        }
    }

    header("location: teachers.php");
    exit;
}

// ---------- Load data for display ----------
$errors = [];
$old = [];
if (isset($_SESSION["teacherErrors"])) {
    $errors = $_SESSION["teacherErrors"];
    unset($_SESSION["teacherErrors"]);
}
if (isset($_SESSION["teacherOld"])) {
    $old = $_SESSION["teacherOld"];
    unset($_SESSION["teacherOld"]);
}

$teachers = [];
$result = $conn->query("SELECT t.id, t.firstName, t.lastName, t.specialty, t.phoneNumber,
    (SELECT COUNT(*) FROM class_courses cc WHERE cc.teacherId = t.id) AS courseCount
    FROM teachers t
    ORDER BY t.lastName, t.firstName");
while ($row = $result->fetch_assoc()) {
    $teachers[] = $row;
}

// if the edit button was clicked, load that teacher into the form
$editTeacher = null;
if ($canEdit && isset($_GET["edit"])) {
    $editTeacher = findTeacher($conn, (int)$_GET["edit"]);
}

$formValues = ["firstName" => "", "lastName" => "", "specialty" => "", "phoneNumber" => ""];
if ($editTeacher !== null) {
    foreach ($formValues as $key => $value) {
        $formValues[$key] = $editTeacher[$key];
    }
}
// after a validation error, show what the user typed
foreach ($old as $key => $value) {
    $formValues[$key] = $value;
}

$pageTitle = "معلمان";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">معلمان</h1>

<?php if ($canEdit) { ?>
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h6 mb-3"><?php echo $editTeacher ? "ویرایش معلم" : "افزودن معلم جدید"; ?></h2>
            <form method="POST" action="teachers.php" class="row g-3">
                <input type="hidden" name="action" value="<?php echo $editTeacher ? "edit" : "add"; ?>">
                <?php if ($editTeacher) { ?>
                    <input type="hidden" name="teacherId" value="<?php echo (int)$editTeacher["id"]; ?>">
                <?php } ?>

                <div class="col-md-3">
                    <label for="first-name" class="form-label">نام</label>
                    <input type="text" class="<?php echo inputClass($errors, "firstName"); ?>" name="firstName" id="first-name" maxlength="50" value="<?php echo htmlspecialchars($formValues["firstName"]); ?>">
                    <?php showError($errors, "firstName"); ?>
                </div>

                <div class="col-md-3">
                    <label for="last-name" class="form-label">نام خانوادگی</label>
                    <input type="text" class="<?php echo inputClass($errors, "lastName"); ?>" name="lastName" id="last-name" maxlength="50" value="<?php echo htmlspecialchars($formValues["lastName"]); ?>">
                    <?php showError($errors, "lastName"); ?>
                </div>

                <div class="col-md-3">
                    <label for="specialty" class="form-label">تخصص</label>
                    <input type="text" class="<?php echo inputClass($errors, "specialty"); ?>" name="specialty" id="specialty" maxlength="50" placeholder="ریاضی" value="<?php echo htmlspecialchars($formValues["specialty"]); ?>">
                    <?php showError($errors, "specialty"); ?>
                </div>

                <div class="col-md-3">
                    <label for="phone" class="form-label">شماره تلفن</label>
                    <input type="tel" class="<?php echo inputClass($errors, "phoneNumber"); ?>" name="phoneNumber" id="phone" maxlength="11" placeholder="09123456789" value="<?php echo htmlspecialchars($formValues["phoneNumber"]); ?>">
                    <?php showError($errors, "phoneNumber"); ?>
                </div>

                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><?php echo $editTeacher ? "ذخیره تغییرات" : "افزودن معلم"; ?></button>
                    <?php if ($editTeacher) { ?>
                        <a href="teachers.php" class="btn btn-outline-secondary">انصراف</a>
                    <?php } ?>
                </div>
            </form>
        </div>
    </div>
<?php } ?>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>نام و نام خانوادگی</th>
                    <th>تخصص</th>
                    <th>تلفن</th>
                    <th>تعداد درس‌های تدریس‌شده</th>
                    <?php if ($canEdit) { ?>
                        <th>عملیات</th>
                    <?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php if (count($teachers) === 0) { ?>
                    <tr>
                        <td colspan="5" class="text-muted">هنوز معلمی ثبت نشده است.</td>
                    </tr>
                <?php } ?>
                <?php foreach ($teachers as $teacher) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($teacher["firstName"] . " " . $teacher["lastName"]); ?></td>
                        <td><?php echo htmlspecialchars($teacher["specialty"]); ?></td>
                        <td><?php echo htmlspecialchars($teacher["phoneNumber"]); ?></td>
                        <td><?php echo (int)$teacher["courseCount"]; ?></td>
                        <?php if ($canEdit) { ?>
                            <td>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="teachers.php?edit=<?php echo (int)$teacher["id"]; ?>" class="btn btn-sm btn-outline-secondary">ویرایش</a>

                                    <form method="POST" action="teachers.php" onsubmit="return confirm('این معلم حذف شود؟');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="teacherId" value="<?php echo (int)$teacher["id"]; ?>">
                                        <?php if ((int)$teacher["courseCount"] > 0) { ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger" disabled title="این معلم در کلاس‌ها تدریس می‌کند">حذف</button>
                                        <?php } else { ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">حذف</button>
                                        <?php } ?>
                                    </form>
                                </div>
                            </td>
                        <?php } ?>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>