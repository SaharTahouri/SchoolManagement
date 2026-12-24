<?php
require_once "../guard.php";
requireRole(["student"]);

// The student id always comes from the session, never from the URL or a form
$studentId = (int)$_SESSION["userId"];

$stm = $conn->prepare("
    SELECT a.id, a.attendanceDate, a.status, a.lateMinutes, a.justified,
           j.status AS certStatus, j.reviewNote
    FROM attendance a
    LEFT JOIN absence_justifications j ON j.attendanceId = a.id
    WHERE a.studentId = ?
    ORDER BY a.attendanceDate DESC
");
$stm->bind_param("i", $studentId);
$stm->execute();
$result = $stm->get_result();
$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}
$stm->close();

$pageTitle = "غیبت و تأخیر من";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">غیبت و تأخیر من</h1>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>تاریخ</th>
                    <th>وضعیت</th>
                    <th>گواهی</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($rows) === 0) { ?>
                    <tr><td colspan="3" class="text-muted">غیبت یا تأخیری ثبت نشده است.</td></tr>
                <?php } ?>
                <?php foreach ($rows as $row) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars(jalaliDate($row["attendanceDate"])); ?></td>
                        <td>
                            <?php
                            if ($row["status"] === "absent") {
                                echo "غایب";
                            } else {
                                echo "تأخیر";
                                if ($row["lateMinutes"] !== null) {
                                    echo " (" . (int)$row["lateMinutes"] . " دقیقه)";
                                }
                            }
                            ?>
                        </td>
                        <td>
                            <?php
                            if ($row["status"] === "late") {
                                echo '<span class="text-muted">—</span>';
                            } elseif ($row["certStatus"] === null) {
                                echo '<a href="justify.php?attendanceId=' . (int)$row["id"] . '" class="btn btn-sm btn-outline-primary">ارسال گواهی</a>';
                            } elseif ($row["certStatus"] === "pending") {
                                echo '<span class="badge text-bg-warning">در انتظار بررسی</span>';
                            } elseif ($row["certStatus"] === "approved") {
                                echo '<span class="badge text-bg-success">تأییدشده (موجه)</span>';
                            } else {
                                echo '<span class="badge text-bg-danger">ردشده</span> ';
                                echo '<small class="text-muted">' . htmlspecialchars((string)$row["reviewNote"]) . '</small> ';
                                echo '<a href="justify.php?attendanceId=' . (int)$row["id"] . '" class="btn btn-sm btn-outline-primary">ارسال مجدد</a>';
                            }
                            ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
