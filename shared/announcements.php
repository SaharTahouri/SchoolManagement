<?php
require_once "../guard.php";
requireRole(["principal", "academic_vp", "executive_vp", "student"]);

$role = $_SESSION["role"];
$userId = (int)$_SESSION["userId"];

// Who can create, and for which target roles
$canCreate = ($role !== "student");
if ($role === "principal") {
    $allowedTargets = [
        "all" => "همه",
        "academic_vp" => "معاون آموزشی",
        "executive_vp" => "معاون اجرایی",
        "student" => "دانش‌آموزان"
    ];
} else {
    $allowedTargets = ["student" => "دانش‌آموزان"];
}

$errors = [];
$oldTitle = "";
$oldBody = "";
$oldTarget = "";

// ---------- Handle create / delete ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = postValue("action");

    if ($action === "create") {
        if (!$canCreate) {
            setFlash("error", "شما اجازه ثبت اطلاعیه را ندارید.");
            header("location: announcements.php");
            exit;
        }

        $title = postValue("title");
        $body = postValue("body");
        $target = postValue("targetRole");
        $oldTitle = $title;
        $oldBody = $body;
        $oldTarget = $target;

        if (mb_strlen($title) < 3 || mb_strlen($title) > 100) {
            $errors["title"] = "عنوان باید بین ۳ تا ۱۰۰ حرف باشد.";
        }
        if (mb_strlen($body) < 5 || mb_strlen($body) > 2000) {
            $errors["body"] = "متن باید بین ۵ تا ۲۰۰۰ حرف باشد.";
        }
        // Checked on the server, so a changed form cannot widen the target
        if (!isset($allowedTargets[$target])) {
            $errors["targetRole"] = "گروه مخاطب معتبر نیست.";
        }

        if (count($errors) === 0) {
            $stm = $conn->prepare("INSERT INTO announcements (title, body, targetRole, createdBy) VALUES (?, ?, ?, ?)");
            $stm->bind_param("sssi", $title, $body, $target, $userId);
            $stm->execute();
            $stm->close();

            logActivity($conn, "add_announcement", "عنوان: " . $title);
            setFlash("success", "اطلاعیه ثبت شد.");
            header("location: announcements.php");
            exit;
        }
    } elseif ($action === "delete") {
        $announcementId = (int)postValue("announcementId");

        $stm = $conn->prepare("SELECT title, createdBy FROM announcements WHERE id=?");
        $stm->bind_param("i", $announcementId);
        $stm->execute();
        $item = $stm->get_result()->fetch_assoc();
        $stm->close();

        // Only the creator or the principal can delete
        if ($item === null || ($role !== "principal" && (int)$item["createdBy"] !== $userId)) {
            setFlash("error", "اطلاعیه پیدا نشد یا اجازه حذف آن را ندارید.");
        } else {
            $stm = $conn->prepare("DELETE FROM announcements WHERE id=?");
            $stm->bind_param("i", $announcementId);
            $stm->execute();
            $stm->close();
            logActivity($conn, "delete_announcement", "عنوان: " . $item["title"]);
            setFlash("success", "اطلاعیه حذف شد.");
        }
        header("location: announcements.php");
        exit;
    }
}

// ---------- Load announcements ----------
if ($role === "principal") {
    $result = $conn->query("SELECT n.id, n.title, n.body, n.targetRole, n.createdBy, n.createdAt, u.firstName, u.lastName FROM announcements n JOIN users u ON u.id = n.createdBy ORDER BY n.createdAt DESC, n.id DESC");
} else {
    $stm = $conn->prepare("SELECT n.id, n.title, n.body, n.targetRole, n.createdBy, n.createdAt, u.firstName, u.lastName FROM announcements n JOIN users u ON u.id = n.createdBy WHERE n.targetRole='all' OR n.targetRole=? ORDER BY n.createdAt DESC, n.id DESC");
    $stm->bind_param("s", $role);
    $stm->execute();
    $result = $stm->get_result();
}
$items = [];
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}

$targetTitles = [
    "all" => "همه",
    "academic_vp" => "معاون آموزشی",
    "executive_vp" => "معاون اجرایی",
    "student" => "دانش‌آموزان"
];

$pageTitle = "اطلاعیه‌ها";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">اطلاعیه‌ها</h1>

<?php if ($canCreate) { ?>
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h6 mb-3">ثبت اطلاعیه جدید</h2>
            <form method="POST" action="announcements.php">
                <input type="hidden" name="action" value="create">

                <div class="mb-3">
                    <label class="form-label">عنوان</label>
                    <input type="text" name="title" class="<?php echo inputClass($errors, "title"); ?>" value="<?php echo htmlspecialchars($oldTitle); ?>">
                    <?php showError($errors, "title"); ?>
                </div>

                <div class="mb-3">
                    <label class="form-label">متن</label>
                    <textarea name="body" rows="4" class="<?php echo inputClass($errors, "body"); ?>"><?php echo htmlspecialchars($oldBody); ?></textarea>
                    <?php showError($errors, "body"); ?>
                </div>

                <div class="mb-3">
                    <label class="form-label">مخاطب</label>
                    <select name="targetRole" class="form-select w-auto">
                        <?php foreach ($allowedTargets as $key => $title) { ?>
                            <option value="<?php echo $key; ?>" <?php echo ($key === $oldTarget) ? "selected" : ""; ?>><?php echo $title; ?></option>
                        <?php } ?>
                    </select>
                    <?php showError($errors, "targetRole"); ?>
                </div>

                <button type="submit" class="btn btn-primary">ثبت</button>
            </form>
        </div>
    </div>
<?php } ?>

<?php if (count($items) === 0) { ?>
    <p class="text-muted">اطلاعیه‌ای وجود ندارد.</p>
<?php } ?>

<?php foreach ($items as $item) { ?>
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <h2 class="h6 mb-1"><?php echo htmlspecialchars($item["title"]); ?></h2>
                <?php if ($role === "principal" || (int)$item["createdBy"] === $userId) { ?>
                    <form method="POST" action="announcements.php" onsubmit="return confirm('این اطلاعیه حذف شود؟');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="announcementId" value="<?php echo (int)$item["id"]; ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">حذف</button>
                    </form>
                <?php } ?>
            </div>
            <small class="text-muted">
                <?php echo htmlspecialchars($item["firstName"] . " " . $item["lastName"]); ?>
                | <?php echo htmlspecialchars(jalaliDate($item["createdAt"])); ?>
                | مخاطب: <?php echo $targetTitles[$item["targetRole"]]; ?>
            </small>
            <p class="mt-2 mb-0" style="white-space: pre-line;"><?php echo htmlspecialchars($item["body"]); ?></p>
        </div>
    </div>
<?php } ?>

<?php include "../includes/footer.php"; ?>
