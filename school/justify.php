<?php
require_once "../guard.php";
requireRole(["student"]);

// The student id always comes from the session
$studentId = (int)$_SESSION["userId"];

$attendanceId = 0;
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $attendanceId = (int)postValue("attendanceId");
} elseif (isset($_GET["attendanceId"])) {
    $attendanceId = (int)$_GET["attendanceId"];
}

// 1) The absence must belong to this student (and be an absence, not a lateness)
$stm = $conn->prepare("SELECT id, attendanceDate FROM attendance WHERE id=? AND studentId=? AND status='absent'");
$stm->bind_param("ii", $attendanceId, $studentId);
$stm->execute();
$absence = $stm->get_result()->fetch_assoc();
$stm->close();

if ($absence === null) {
    setFlash("error", "این غیبت پیدا نشد.");
    header("location: attendance.php");
    exit;
}

// 2) Existing certificate: only a rejected one can be replaced
$stm = $conn->prepare("SELECT id, status, storedName FROM absence_justifications WHERE attendanceId=?");
$stm->bind_param("i", $attendanceId);
$stm->execute();
$existing = $stm->get_result()->fetch_assoc();
$stm->close();

if ($existing !== null && $existing["status"] !== "rejected") {
    setFlash("error", "برای این غیبت قبلاً گواهی ارسال شده است.");
    header("location: attendance.php");
    exit;
}

$errors = [];
$oldDescription = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $description = postValue("description");
    $oldDescription = $description;

    if (mb_strlen($description) < 5 || mb_strlen($description) > 255) {
        $errors["description"] = "توضیح باید بین ۵ تا ۲۵۵ حرف باشد.";
    }

    $maxSize = 2 * 1024 * 1024;
    $allowedTypes = [
        "pdf" => "application/pdf",
        "jpg" => "image/jpeg",
        "jpeg" => "image/jpeg",
        "png" => "image/png"
    ];
    $ext = "";

    // 3) File checks, in this order
    if (!isset($_FILES["certificate"]) || $_FILES["certificate"]["error"] !== UPLOAD_ERR_OK) {
        $errors["certificate"] = "فایل گواهی را انتخاب کنید (حداکثر ۲ مگابایت).";
    } elseif ($_FILES["certificate"]["size"] > $maxSize) {
        $errors["certificate"] = "حجم فایل نباید بیشتر از ۲ مگابایت باشد.";
    } else {
        $originalName = basename($_FILES["certificate"]["name"]);
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!isset($allowedTypes[$ext])) {
            $errors["certificate"] = "فقط فایل‌های pdf، jpg و png مجاز است.";
        } else {
            // Real type of the file content (an extension can be faked)
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $realType = finfo_file($finfo, $_FILES["certificate"]["tmp_name"]);
            finfo_close($finfo);

            if ($realType !== $allowedTypes[$ext]) {
                $errors["certificate"] = "محتوای فایل با نوع آن مطابقت ندارد.";
            }
        }
    }

    if (count($errors) === 0) {
        // Random stored name; the original name is kept only for display
        $storedName = bin2hex(random_bytes(16)) . "." . $ext;
        $folder = __DIR__ . "/../uploads/certificates/";

        if (!move_uploaded_file($_FILES["certificate"]["tmp_name"], $folder . $storedName)) {
            $errors["certificate"] = "ذخیره فایل ناموفق بود. دوباره تلاش کنید.";
        } else {
            if ($existing === null) {
                $stm = $conn->prepare("INSERT INTO absence_justifications (attendanceId, status, description, storedName, originalName) VALUES (?, 'pending', ?, ?, ?)");
                $stm->bind_param("isss", $attendanceId, $description, $storedName, $originalName);
            } else {
                // Rejected before: replace the row and delete the old file
                $oldFile = $folder . $existing["storedName"];
                if (is_file($oldFile)) {
                    unlink($oldFile);
                }
                $stm = $conn->prepare("UPDATE absence_justifications SET status='pending', description=?, storedName=?, originalName=?, reviewNote=NULL, reviewedBy=NULL WHERE attendanceId=?");
                $stm->bind_param("sssi", $description, $storedName, $originalName, $attendanceId);
            }
            $stm->execute();
            $stm->close();

            logActivity($conn, "submit_certificate", "غیبت: " . $absence["attendanceDate"]);
            setFlash("success", "گواهی ارسال شد و پس از بررسی نتیجه اعلام می‌شود.");
            header("location: attendance.php");
            exit;
        }
    }
}

$pageTitle = "ارسال گواهی";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">ارسال گواهی برای غیبت <?php echo htmlspecialchars(jalaliDate($absence["attendanceDate"])); ?></h1>

<div class="card shadow-sm" style="max-width: 560px;">
    <div class="card-body p-4">
        <form method="POST" action="justify.php" enctype="multipart/form-data">
            <input type="hidden" name="attendanceId" value="<?php echo $attendanceId; ?>">

            <div class="mb-3">
                <label class="form-label">توضیح</label>
                <textarea name="description" rows="3" class="<?php echo inputClass($errors, "description"); ?>"><?php echo htmlspecialchars($oldDescription); ?></textarea>
                <?php showError($errors, "description"); ?>
            </div>

            <div class="mb-4">
                <label class="form-label">فایل گواهی (pdf, jpg, png - حداکثر ۲ مگابایت)</label>
                <input type="file" name="certificate" class="<?php echo inputClass($errors, "certificate"); ?>" accept=".pdf,.jpg,.jpeg,.png">
                <?php showError($errors, "certificate"); ?>
            </div>

            <button type="submit" class="btn btn-primary">ارسال</button>
            <a href="attendance.php" class="btn btn-outline-secondary">انصراف</a>
        </form>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
