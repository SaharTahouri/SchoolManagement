<?php
require_once "../guard.php";
requireRole(["principal"]);

$perPage = 50;

// Persian names of the actions that are written by logActivity()
$actionLabels = [
    "activate_staff" => "فعال‌سازی حساب معاون",
    "add_announcement" => "افزودن اطلاعیه",
    "add_class" => "افزودن کلاس",
    "add_course" => "افزودن درس",
    "add_staff" => "ساخت حساب معاون",
    "add_teacher" => "افزودن معلم",
    "approve_certificate" => "تأیید گواهی غیبت",
    "approve_student" => "تأیید ثبت‌نام دانش‌آموز",
    "approve_term" => "تأیید نهایی نمرات",
    "assign_student" => "تخصیص دانش‌آموز به کلاس",
    "assign_teachers" => "تخصیص معلم به درس‌ها",
    "change_password" => "تغییر رمز عبور",
    "deactivate_staff" => "غیرفعال‌سازی حساب معاون",
    "delete_announcement" => "حذف اطلاعیه",
    "delete_class" => "حذف کلاس",
    "delete_course" => "حذف درس",
    "delete_teacher" => "حذف معلم",
    "edit_class" => "ویرایش کلاس",
    "edit_course" => "ویرایش درس",
    "edit_staff" => "ویرایش حساب معاون",
    "edit_student" => "ویرایش پرونده دانش‌آموز",
    "edit_teacher" => "ویرایش معلم",
    "reject_certificate" => "رد گواهی غیبت",
    "reject_student" => "رد ثبت‌نام دانش‌آموز",
    "reopen_term" => "بازکردن نمرات",
    "reset_staff_password" => "بازنشانی رمز معاون",
    "save_attendance" => "ثبت غیبت و تأخیر",
    "save_grades" => "ثبت نمرات",
    "save_schedule" => "ثبت برنامه هفتگی",
    "submit_certificate" => "ارسال گواهی غیبت",
    "transfer_student" => "انتقال دانش‌آموز",
    "update_settings" => "تغییر تنظیمات مدرسه"
];

// the Persian name of an action (the code itself if it is not in the list)
function actionLabel($actionLabels, $action)
{
    if (isset($actionLabels[$action])) {
        return $actionLabels[$action];
    }
    return $action;
}

// true if the text is a real date like 2026-12-19
function isValidDate($text)
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text, $parts)) {
        return false;
    }
    return checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]);
}

// ---------- Read the filters from the URL ----------
$filterUserId = 0;
if (isset($_GET["userId"]) && is_string($_GET["userId"]) && preg_match('/^\d+$/', $_GET["userId"])) {
    $filterUserId = (int)$_GET["userId"];
}

$filterAction = "";
if (isset($_GET["action"]) && is_string($_GET["action"])) {
    $filterAction = $_GET["action"];
}

$dateFrom = "";
if (isset($_GET["from"]) && is_string($_GET["from"]) && isValidDate($_GET["from"])) {
    $dateFrom = $_GET["from"];
}
$dateTo = "";
if (isset($_GET["to"]) && is_string($_GET["to"]) && isValidDate($_GET["to"])) {
    $dateTo = $_GET["to"];
}

$page = 1;
if (isset($_GET["page"]) && is_string($_GET["page"]) && preg_match('/^\d+$/', $_GET["page"]) && (int)$_GET["page"] > 0) {
    $page = (int)$_GET["page"];
}

// ---------- Load the lists of the filters ----------
$users = [];
$result = $conn->query("SELECT DISTINCT u.id, u.firstName, u.lastName, u.role FROM activity_log l JOIN users u ON u.id = l.userId ORDER BY u.lastName, u.firstName");
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

$actions = [];
$result = $conn->query("SELECT DISTINCT action FROM activity_log ORDER BY action");
while ($row = $result->fetch_assoc()) {
    $actions[] = $row["action"];
}

// ---------- Load the records ----------
// "? = 0" and "? = ''" mean that the filter is off. When a date filter is off a harmless
// date is sent, because the database compares it only when the filter is on.
$fromOn = ($dateFrom !== "") ? 1 : 0;
$fromValue = ($dateFrom !== "") ? $dateFrom : "2000-01-01";
$toOn = ($dateTo !== "") ? 1 : 0;
$toValue = "2000-01-01";
if ($dateTo !== "") {
    // the records of the last day are included: createdAt < the next day
    $toValue = date("Y-m-d", strtotime($dateTo . " +1 day"));
}

$fromWhere = "FROM activity_log l
    LEFT JOIN users u ON u.id = l.userId
    WHERE (? = 0 OR l.userId = ?)
    AND (? = '' OR l.action = ?)
    AND (? = 0 OR l.createdAt >= ?)
    AND (? = 0 OR l.createdAt < ?)";

$stm = $conn->prepare("SELECT COUNT(*) AS total " . $fromWhere);
$stm->bind_param("iissisis", $filterUserId, $filterUserId, $filterAction, $filterAction, $fromOn, $fromValue, $toOn, $toValue);
$stm->execute();
$total = (int)$stm->get_result()->fetch_assoc()["total"];
$stm->close();

$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$records = [];
$stm = $conn->prepare("SELECT l.id, l.action, l.details, l.createdAt, u.firstName, u.lastName, u.role " . $fromWhere . " ORDER BY l.createdAt DESC, l.id DESC LIMIT ? OFFSET ?");
$stm->bind_param("iissisisii", $filterUserId, $filterUserId, $filterAction, $filterAction, $fromOn, $fromValue, $toOn, $toValue, $perPage, $offset);
$stm->execute();
$result = $stm->get_result();
while ($row = $result->fetch_assoc()) {
    $records[] = $row;
}
$stm->close();

// the filters are kept in the page links
$filterQuery = htmlspecialchars(http_build_query([
    "userId" => $filterUserId,
    "action" => $filterAction,
    "from" => $dateFrom,
    "to" => $dateTo
]));

$pageTitle = "گزارش فعالیت";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">گزارش فعالیت کاربران</h1>

<form method="GET" action="activity-log.php" class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <label for="user-id" class="form-label">کاربر</label>
                <select name="userId" id="user-id" class="form-select">
                    <option value="0">همه‌ی کاربران</option>
                    <?php foreach ($users as $logUser) { ?>
                        <option value="<?php echo (int)$logUser["id"]; ?>" <?php echo ($filterUserId === (int)$logUser["id"]) ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($logUser["firstName"] . " " . $logUser["lastName"] . " (" . roleTitle($logUser["role"]) . ")"); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="action" class="form-label">عمل</label>
                <select name="action" id="action" class="form-select">
                    <option value="">همه‌ی عمل‌ها</option>
                    <?php foreach ($actions as $actionCode) { ?>
                        <option value="<?php echo htmlspecialchars($actionCode); ?>" <?php echo ($filterAction === $actionCode) ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars(actionLabel($actionLabels, $actionCode)); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-md-2">
                <label for="from" class="form-label">از تاریخ</label>
                <input type="date" name="from" id="from" class="form-control" value="<?php echo htmlspecialchars($dateFrom); ?>">
                <?php if ($dateFrom !== "") { ?>
                    <div class="form-text"><?php echo jalaliDate($dateFrom); ?></div>
                <?php } ?>
            </div>

            <div class="col-md-2">
                <label for="to" class="form-label">تا تاریخ</label>
                <input type="date" name="to" id="to" class="form-control" value="<?php echo htmlspecialchars($dateTo); ?>">
                <?php if ($dateTo !== "") { ?>
                    <div class="form-text"><?php echo jalaliDate($dateTo); ?></div>
                <?php } ?>
            </div>

            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-outline-primary">فیلتر</button>
                <a href="activity-log.php" class="btn btn-outline-secondary">حذف فیلتر</a>
            </div>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <p class="text-muted small"><?php echo $total; ?> رکورد پیدا شد.</p>
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>تاریخ و ساعت</th>
                    <th>کاربر</th>
                    <th>عمل</th>
                    <th>توضیحات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($records) === 0) { ?>
                    <tr>
                        <td colspan="4" class="text-muted">رکوردی پیدا نشد.</td>
                    </tr>
                <?php } ?>
                <?php foreach ($records as $record) { ?>
                    <tr>
                        <td class="text-nowrap"><?php echo jalaliDateTime($record["createdAt"]); ?></td>
                        <td>
                            <?php if ($record["firstName"] === null) { ?>
                                —
                            <?php } else { ?>
                                <?php echo htmlspecialchars($record["firstName"] . " " . $record["lastName"]); ?>
                                <div class="text-muted small"><?php echo roleTitle($record["role"]); ?></div>
                            <?php } ?>
                        </td>
                        <td>
                            <?php echo htmlspecialchars(actionLabel($actionLabels, $record["action"])); ?>
                            <div class="text-muted small" dir="ltr"><?php echo htmlspecialchars($record["action"]); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars((string)$record["details"]); ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1) { ?>
            <nav class="mt-3">
                <ul class="pagination justify-content-center mb-0">
                    <li class="page-item <?php echo ($page <= 1) ? "disabled" : ""; ?>">
                        <a class="page-link" href="activity-log.php?<?php echo $filterQuery; ?>&amp;page=<?php echo $page - 1; ?>">قبلی</a>
                    </li>

                    <?php $lastShown = 0; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++) { ?>
                        <?php if ($p === 1 || $p === $totalPages || abs($p - $page) <= 2) { ?>
                            <?php if ($p - $lastShown > 1) { ?>
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            <?php } ?>
                            <li class="page-item <?php echo ($p === $page) ? "active" : ""; ?>">
                                <a class="page-link" href="activity-log.php?<?php echo $filterQuery; ?>&amp;page=<?php echo $p; ?>"><?php echo $p; ?></a>
                            </li>
                            <?php $lastShown = $p; ?>
                        <?php } ?>
                    <?php } ?>

                    <li class="page-item <?php echo ($page >= $totalPages) ? "disabled" : ""; ?>">
                        <a class="page-link" href="activity-log.php?<?php echo $filterQuery; ?>&amp;page=<?php echo $page + 1; ?>">بعدی</a>
                    </li>
                </ul>
            </nav>
        <?php } ?>
    </div>
</div>

<?php include "../includes/footer.php"; ?>