<?php
require_once "../guard.php";
requireRole(["principal"]);

// ---------- Handle form submission ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $schoolName = postValue("schoolName");
    $academicYear = str_replace("/", "-", toEnglishDigits(postValue("academicYear")));
    $currentTerm = postValue("currentTerm");

    $error = "";

    if (mb_strlen($schoolName) < 2 || mb_strlen($schoolName) > 100) {
        $error = "نام مدرسه باید بین ۲ تا ۱۰۰ حرف باشد.";
    } elseif (!preg_match('/^(\d{4})-(\d{4})$/', $academicYear, $parts) || (int)$parts[2] !== (int)$parts[1] + 1) {
        $error = "سال تحصیلی باید مثل 1405-1406 باشد (سال دوم یکی بیشتر از سال اول).";
    } elseif (!in_array($currentTerm, ["first", "second"], true)) {
        $error = "نیم‌سال انتخاب‌شده معتبر نیست.";
    }

    if ($error !== "") {
        setFlash("error", $error);
    } else {
        // The settings table has only one row (id = 1): it is created if it doesn't exist
        $stm = $conn->prepare("INSERT INTO settings (id, schoolName, academicYear, currentTerm) VALUES (1, ?, ?, ?) ON DUPLICATE KEY UPDATE schoolName=VALUES(schoolName), academicYear=VALUES(academicYear), currentTerm=VALUES(currentTerm)");
        $stm->bind_param("sss", $schoolName, $academicYear, $currentTerm);
        $stm->execute();
        $stm->close();

        logActivity($conn, "update_settings", $academicYear . " | " . termTitle($currentTerm));
        setFlash("success", "تنظیمات مدرسه ذخیره شد.");
    }

    header("location: settings.php");
    exit;
}

// ---------- Load data for display ----------
$settings = getSettings($conn);

$pageTitle = "تنظیمات مدرسه";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">تنظیمات مدرسه</h1>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST" action="settings.php" class="row g-3">
            <div class="col-md-6">
                <label for="school-name" class="form-label">نام مدرسه</label>
                <input type="text" class="form-control" name="schoolName" id="school-name" value="<?php echo htmlspecialchars($settings["schoolName"]); ?>">
            </div>

            <div class="col-md-3">
                <label for="academic-year" class="form-label">سال تحصیلی</label>
                <input type="text" class="form-control" name="academicYear" id="academic-year" maxlength="9" placeholder="1405-1406" value="<?php echo htmlspecialchars($settings["academicYear"]); ?>">
            </div>

            <div class="col-md-3">
                <label for="current-term" class="form-label">نیم‌سال جاری</label>
                <select name="currentTerm" id="current-term" class="form-select">
                    <?php foreach (["first", "second"] as $term) { ?>
                        <option value="<?php echo $term; ?>" <?php echo ($settings["currentTerm"] === $term) ? "selected" : ""; ?>>
                            <?php echo termTitle($term); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary">ذخیره تنظیمات</button>
            </div>
        </form>
    </div>
</div>

<?php include "../includes/footer.php"; ?>