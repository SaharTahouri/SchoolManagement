<?php
require_once "../guard.php";
requireRole(["executive_vp", "academic_vp", "principal"]);

// Only the executive VP can enter grades, the others can only view them
$canEdit = ($_SESSION["role"] === "executive_vp");

$terms = ["first", "second"];
$settings = getSettings($conn);

// find one course of one class (null if the id does not exist)
function findClassCourse($conn, $classCourseId)
{
    $stm = $conn->prepare("SELECT cc.id, cc.classId, c.name AS className, co.name AS courseName, t.firstName AS teacherFirstName, t.lastName AS teacherLastName
        FROM class_courses cc
        JOIN classes c ON c.id = cc.classId
        JOIN courses co ON co.id = cc.courseId
        LEFT JOIN teachers t ON t.id = cc.teacherId
        WHERE cc.id=?");
    $stm->bind_param("i", $classCourseId);
    $stm->execute();
    $classCourse = $stm->get_result()->fetch_assoc();
    $stm->close();
    return $classCourse;
}

// a score from the database ("15.50") is shown as "15.5"
function showScore($score)
{
    if ($score === null) {
        return "";
    }
    return rtrim(rtrim($score, "0"), ".");
}

// The class course and the term come from the form on POST, from the URL on GET.
// The term of the school is the default.
$classCourseId = 0;
$term = $settings["currentTerm"];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $classCourseId = (int)postValue("classCourseId");
    $term = postValue("term");
} else {
    if (isset($_GET["classCourseId"]) && is_string($_GET["classCourseId"])) {
        $classCourseId = (int)$_GET["classCourseId"];
    }
    if (isset($_GET["term"]) && in_array($_GET["term"], $terms, true)) {
        $term = $_GET["term"];
    }
}

// ---------- Handle the form: save the grades ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // The server rejects every POST from users who cannot enter grades
    if (!$canEdit) {
        setFlash("error", "شما اجازه ثبت نمره را ندارید.");
        header("location: grades.php");
        exit;
    }

    $classCourse = findClassCourse($conn, $classCourseId);
    if ($classCourse === null || !in_array($term, $terms, true)) {
        setFlash("error", "درس یا نیم‌سال انتخاب‌شده معتبر نیست.");
        header("location: grades.php");
        exit;
    }

    $backUrl = "grades.php?classCourseId=" . $classCourseId . "&term=" . $term;

    // After the final approval the grades are locked (the server checks it, not only the page)
    if (isTermApproved($conn, (int)$classCourse["classId"], $term)) {
        setFlash("error", "نمرات این کلاس در این نیم‌سال تأیید نهایی شده و قابل تغییر نیست.");
        header("location: " . $backUrl);
        exit;
    }

    // only the active students of this class can get a grade
    $validStudents = [];
    $stm = $conn->prepare("SELECT u.id FROM student_profiles sp JOIN users u ON u.id = sp.userId WHERE sp.classId=? AND u.status='active'");
    $stm->bind_param("i", $classCourse["classId"]);
    $stm->execute();
    $result = $stm->get_result();
    while ($row = $result->fetch_assoc()) {
        $validStudents[(int)$row["id"]] = true;
    }
    $stm->close();

    $submitted = [];
    if (isset($_POST["score"]) && is_array($_POST["score"])) {
        $submitted = $_POST["score"];
    }

    $scores = [];
    $errors = [];
    $old = [];
    $invalidStudent = false;

    foreach ($submitted as $studentId => $text) {
        $studentId = (int)$studentId;

        if (!isset($validStudents[$studentId])) {
            $invalidStudent = true;
            continue;
        }

        if (!is_string($text)) {
            $text = "";
        }
        // Persian digits and Persian decimal separators are accepted
        $text = toEnglishDigits(trim($text));
        $text = str_replace(["٫", ",", "،"], ".", $text);
        $old[$studentId] = $text;

        if ($text === "") {
            // an empty box means: remove the grade
            $scores[$studentId] = null;
        } elseif (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $text) || (float)$text > 20) {
            $errors[$studentId] = "نمره باید عددی بین ۰ تا ۲۰ باشد.";
        } else {
            $scores[$studentId] = $text;
        }
    }

    if ($invalidStudent) {
        setFlash("error", "فهرست دانش‌آموزان کلاس تغییر کرده است. صفحه را دوباره باز کنید.");
        header("location: " . $backUrl);
        exit;
    }

    // nothing is saved if one of the grades is wrong
    if (count($errors) > 0) {
        $_SESSION["gradeErrors"] = $errors;
        $_SESSION["gradeOld"] = $old;
        setFlash("error", "نمره‌های نادرست را اصلاح کنید. هیچ نمره‌ای ذخیره نشد.");
        header("location: " . $backUrl);
        exit;
    }

    $enteredBy = (int)$_SESSION["userId"];
    $oneStudentId = 0;
    $oneScore = "";
    $savedCount = 0;
    $removedCount = 0;

    $conn->begin_transaction();

    $saveStm = $conn->prepare("INSERT INTO grades (studentId, classCourseId, term, score, enteredBy) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE score=VALUES(score), enteredBy=VALUES(enteredBy), recordedAt=NOW()");
    $saveStm->bind_param("iissi", $oneStudentId, $classCourseId, $term, $oneScore, $enteredBy);

    $removeStm = $conn->prepare("DELETE FROM grades WHERE studentId=? AND classCourseId=? AND term=?");
    $removeStm->bind_param("iis", $oneStudentId, $classCourseId, $term);

    foreach ($scores as $oneStudentId => $oneScore) {
        if ($oneScore === null) {
            $removeStm->execute();
            $removedCount += $removeStm->affected_rows;
        } else {
            $saveStm->execute();
            $savedCount++;
        }
    }

    $saveStm->close();
    $removeStm->close();
    $conn->commit();

    logActivity($conn, "save_grades", "کلاس " . $classCourse["className"] . " | " . $classCourse["courseName"] . " | " . termTitle($term) . " | ثبت: " . $savedCount . " | حذف: " . $removedCount);
    setFlash("success", "نمره‌ها ذخیره شد.");

    header("location: " . $backUrl);
    exit;
}

// ---------- Load data for display ----------
$errors = [];
$old = [];
if (isset($_SESSION["gradeErrors"])) {
    $errors = $_SESSION["gradeErrors"];
    unset($_SESSION["gradeErrors"]);
}
if (isset($_SESSION["gradeOld"])) {
    $old = $_SESSION["gradeOld"];
    unset($_SESSION["gradeOld"]);
}

// all courses of all classes for the select box, grouped by class
$optionGroups = [];
$result = $conn->query("SELECT cc.id, c.name AS className, co.name AS courseName
    FROM class_courses cc
    JOIN classes c ON c.id = cc.classId
    JOIN courses co ON co.id = cc.courseId
    ORDER BY c.gradeLevelId, c.name, co.name");
while ($row = $result->fetch_assoc()) {
    $optionGroups[$row["className"]][] = $row;
}

$classCourse = null;
$students = [];
$approved = false;
if ($classCourseId > 0) {
    $classCourse = findClassCourse($conn, $classCourseId);

    if ($classCourse === null) {
        setFlash("error", "درس انتخاب‌شده پیدا نشد.");
        header("location: grades.php");
        exit;
    }

    $approved = isTermApproved($conn, (int)$classCourse["classId"], $term);

    $stm = $conn->prepare("SELECT u.id, u.firstName, u.lastName, u.nationalCode, g.score
        FROM student_profiles sp
        JOIN users u ON u.id = sp.userId
        LEFT JOIN grades g ON g.studentId = u.id AND g.classCourseId = ? AND g.term = ?
        WHERE sp.classId = ? AND u.status = 'active'
        ORDER BY u.lastName, u.firstName");
    $stm->bind_param("isi", $classCourseId, $term, $classCourse["classId"]);
    $stm->execute();
    $result = $stm->get_result();
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
    $stm->close();
}

// the grades can be changed only by the executive VP and only before the final approval
$canSave = ($canEdit && $classCourse !== null && !$approved);

$filledCount = 0;
foreach ($students as $student) {
    if ($student["score"] !== null) {
        $filledCount++;
    }
}

$pageTitle = "ثبت نمرات";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">ثبت نمرات</h1>

<form method="GET" action="grades.php" class="d-flex flex-wrap gap-2 mb-4">
    <select name="classCourseId" class="form-select w-auto" required>
        <option value="">کلاس و درس را انتخاب کنید</option>
        <?php foreach ($optionGroups as $className => $courseRows) { ?>
            <optgroup label="کلاس <?php echo htmlspecialchars($className); ?>">
                <?php foreach ($courseRows as $courseRow) { ?>
                    <option value="<?php echo (int)$courseRow["id"]; ?>" <?php echo ($classCourseId === (int)$courseRow["id"]) ? "selected" : ""; ?>>
                        <?php echo htmlspecialchars($className . " - " . $courseRow["courseName"]); ?>
                    </option>
                <?php } ?>
            </optgroup>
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

<?php if ($classCourse !== null) { ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 mb-1">
                        <?php echo htmlspecialchars($classCourse["courseName"]); ?>
                        - کلاس <?php echo htmlspecialchars($classCourse["className"]); ?>
                        - <?php echo termTitle($term); ?>
                    </h2>
                    <span class="text-muted small">
                        معلم:
                        <?php if ($classCourse["teacherFirstName"] === null) { ?>
                            تعیین نشده
                        <?php } else { ?>
                            <?php echo htmlspecialchars($classCourse["teacherFirstName"] . " " . $classCourse["teacherLastName"]); ?>
                        <?php } ?>
                    </span>
                </div>
                <span class="text-muted small">نمره ثبت‌شده: <?php echo $filledCount; ?> از <?php echo count($students); ?></span>
            </div>

            <?php if ($approved) { ?>
                <div class="alert alert-warning">نمرات این کلاس در این نیم‌سال تأیید نهایی شده و قفل است.</div>
            <?php } elseif (!$canEdit) { ?>
                <div class="alert alert-info">شما فقط می‌توانید نمرات را ببینید.</div>
            <?php } ?>

            <form method="POST" action="grades.php">
                <input type="hidden" name="classCourseId" value="<?php echo $classCourseId; ?>">
                <input type="hidden" name="term" value="<?php echo $term; ?>">

                <fieldset <?php echo $canSave ? "" : "disabled"; ?>>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>نام و نام خانوادگی</th>
                                    <th>کد ملی</th>
                                    <th style="width: 180px;">نمره (۰ تا ۲۰)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($students) === 0) { ?>
                                    <tr>
                                        <td colspan="4" class="text-muted">هنوز دانش‌آموزی در این کلاس نیست.</td>
                                    </tr>
                                <?php } ?>
                                <?php $rowNumber = 0; ?>
                                <?php foreach ($students as $student) { ?>
                                    <?php $rowNumber++; ?>
                                    <?php
                                    $studentId = (int)$student["id"];
                                    // after an error the typed text is shown, otherwise the saved grade
                                    $value = showScore($student["score"]);
                                    if (isset($old[$studentId])) {
                                        $value = $old[$studentId];
                                    }
                                    ?>
                                    <tr>
                                        <td><?php echo $rowNumber; ?></td>
                                        <td><?php echo htmlspecialchars($student["firstName"] . " " . $student["lastName"]); ?></td>
                                        <td><?php echo htmlspecialchars($student["nationalCode"]); ?></td>
                                        <td>
                                            <input type="number" class="form-control<?php echo isset($errors[$studentId]) ? " is-invalid" : ""; ?>" name="score[<?php echo $studentId; ?>]" min="0" max="20" step="0.01" inputmode="decimal" value="<?php echo htmlspecialchars($value); ?>">
                                            <?php showError($errors, $studentId); ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </fieldset>

                <?php if ($canSave && count($students) > 0) { ?>
                    <p class="text-muted small mt-3 mb-2">اگر کادر نمره خالی بماند، نمره‌ی قبلی (در صورت وجود) حذف می‌شود.</p>
                    <button type="submit" class="btn btn-primary">ذخیره نمرات</button>
                <?php } ?>
            </form>
        </div>
    </div>
<?php } ?>

<?php include "../includes/footer.php"; ?>