<?php
require_once "../guard.php";
requireRole(["academic_vp", "principal"]);

// Only the academic VP can review, the principal can only view
$canEdit = ($_SESSION["role"] === "academic_vp");

// Status filter (default: pending)
$filters = ["pending" => "در انتظار", "approved" => "تأییدشده", "rejected" => "ردشده", "all" => "همه"];
$filter = "pending";
if (isset($_GET["status"]) && is_string($_GET["status"]) && isset($filters[$_GET["status"]])) {
    $filter = $_GET["status"];
}
$backUrl = "justifications.php?status=" . $filter;

// ---------- Handle approve / reject ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!$canEdit) {
        setFlash("error", "شما اجازه بررسی گواهی‌ها را ندارید.");
        header("location: " . $backUrl);
        exit;
    }

    $action = postValue("action");
    $justId = (int)postValue("justificationId");
    $reviewerId = (int)$_SESSION["userId"];

    // The certificate must exist and still be pending
    $stm = $conn->prepare("SELECT attendanceId FROM absence_justifications WHERE id=? AND status='pending'");
    $stm->bind_param("i", $justId);
    $stm->execute();
    $cert = $stm->get_result()->fetch_assoc();
    $stm->close();

    if ($cert === null) {
        setFlash("error", "این گواهی پیدا نشد یا قبلاً بررسی شده است.");
        header("location: " . $backUrl);
        exit;
    }

    if ($action === "approve") {
        $conn->begin_transaction();
        try {
            $stm = $conn->prepare("UPDATE absence_justifications SET status='approved', reviewedBy=?, reviewNote=NULL WHERE id=? AND status='pending'");
            $stm->bind_param("ii", $reviewerId, $justId);
            $stm->execute();
            $stm->close();

            $stm = $conn->prepare("UPDATE attendance SET justified=1 WHERE id=?");
            $stm->bind_param("i", $cert["attendanceId"]);
            $stm->execute();
            $stm->close();

            $conn->commit();
        } catch (Exception $e) {
            $conn->rollback();
            setFlash("error", "تأیید گواهی با خطا مواجه شد.");
            header("location: " . $backUrl);
            exit;
        }
        logActivity($conn, "approve_certificate", "گواهی شماره: " . $justId);
        setFlash("success", "گواهی تأیید و غیبت موجه شد.");
    } elseif ($action === "reject") {
        $note = postValue("reviewNote");
        if (mb_strlen($note) < 5 || mb_strlen($note) > 255) {
            setFlash("error", "دلیل رد باید بین ۵ تا ۲۵۵ حرف باشد.");
            header("location: " . $backUrl);
            exit;
        }
        $stm = $conn->prepare("UPDATE absence_justifications SET status='rejected', reviewedBy=?, reviewNote=? WHERE id=? AND status='pending'");
        $stm->bind_param("isi", $reviewerId, $note, $justId);
        $stm->execute();
        $stm->close();
        logActivity($conn, "reject_certificate", "گواهی شماره: " . $justId);
        setFlash("success", "گواهی رد شد.");
    }

    header("location: " . $backUrl);
    exit;
}

// ---------- Load certificates ----------
$sql = "SELECT j.id, j.status, j.description, j.originalName, j.reviewNote,
               a.attendanceDate, u.firstName, u.lastName
        FROM absence_justifications j
        JOIN attendance a ON a.id = j.attendanceId
        JOIN users u ON u.id = a.studentId";
if ($filter !== "all") {
    $sql .= " WHERE j.status = ?";
}
$sql .= " ORDER BY j.createdAt DESC";

$stm = $conn->prepare($sql);
if ($filter !== "all") {
    $stm->bind_param("s", $filter);
}
$stm->execute();
$result = $stm->get_result();
$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}
$stm->close();

$statusTitles = ["pending" => "در انتظار", "approved" => "تأییدشده", "rejected" => "ردشده"];

$pageTitle = "بررسی گواهی‌ها";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">بررسی گواهی‌های غیبت</h1>

<form method="GET" action="justifications.php" class="d-flex gap-2 mb-4">
    <select name="status" class="form-select w-auto">
        <?php foreach ($filters as $key => $title) { ?>
            <option value="<?php echo $key; ?>" <?php echo ($key === $filter) ? "selected" : ""; ?>><?php echo $title; ?></option>
        <?php } ?>
    </select>
    <button type="submit" class="btn btn-outline-primary">نمایش</button>
</form>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>دانش‌آموز</th>
                    <th>تاریخ غیبت</th>
                    <th>توضیح</th>
                    <th>فایل</th>
                    <th>وضعیت</th>
                    <?php if ($canEdit) { ?><th>عملیات</th><?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows) === 0) { ?>
                    <tr><td colspan="6" class="text-muted">گواهی‌ای پیدا نشد.</td></tr>
                <?php } ?>
                <?php foreach ($rows as $row) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row["firstName"] . " " . $row["lastName"]); ?></td>
                        <td><?php echo htmlspecialchars(jalaliDate($row["attendanceDate"])); ?></td>
                        <td><?php echo htmlspecialchars($row["description"]); ?></td>
                        <td>
                            <a href="../shared/download.php?id=<?php echo (int)$row["id"]; ?>" target="_blank">
                                <?php echo htmlspecialchars($row["originalName"]); ?>
                            </a>
                        </td>
                        <td>
                            <?php echo $statusTitles[$row["status"]]; ?>
                            <?php if ($row["status"] === "rejected" && $row["reviewNote"] !== null) { ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($row["reviewNote"]); ?></small>
                            <?php } ?>
                        </td>
                        <?php if ($canEdit) { ?>
                            <td>
                                <?php if ($row["status"] === "pending") { ?>
                                    <form method="POST" action="justifications.php?status=<?php echo $filter; ?>" class="d-inline">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="justificationId" value="<?php echo (int)$row["id"]; ?>">
                                        <button type="submit" class="btn btn-sm btn-success mb-1">تأیید</button>
                                    </form>
                                    <form method="POST" action="justifications.php?status=<?php echo $filter; ?>" class="d-flex gap-1">
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="justificationId" value="<?php echo (int)$row["id"]; ?>">
                                        <input type="text" name="reviewNote" class="form-control form-control-sm" placeholder="دلیل رد" style="min-width: 140px;">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">رد</button>
                                    </form>
                                <?php } else { ?>
                                    <span class="text-muted">—</span>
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
