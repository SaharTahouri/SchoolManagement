<?php
require_once "../guard.php";
requireRole(["student"]);

$studentId = (int)$_SESSION["userId"];

$terms = ["first" => "نیم‌سال اول", "second" => "نیم‌سال دوم"];
$settingsRow = $conn->query("SELECT currentTerm FROM settings LIMIT 1")->fetch_assoc();
$term = ($settingsRow !== null) ? $settingsRow["currentTerm"] : "first";
if (isset($_GET["term"]) && is_string($_GET["term"]) && isset($terms[$_GET["term"]])) {
    $term = $_GET["term"];
}

$card = getReportCard($conn, $studentId, $term);

$pageTitle = "نمرات من";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">نمرات من</h1>

<form method="GET" action="grades.php" class="d-flex gap-2 mb-4">
    <select name="term" class="form-select w-auto">
        <?php foreach ($terms as $key => $termTitle) { ?>
            <option value="<?php echo $key; ?>" <?php echo ($key === $term) ? "selected" : ""; ?>><?php echo $termTitle; ?></option>
        <?php } ?>
    </select>
    <button type="submit" class="btn btn-outline-primary">نمایش</button>
</form>

<?php if ($card === null) { ?>
    <p class="text-muted">هنوز کلاسی برای شما تعیین نشده است.</p>
<?php } elseif (!$card["approved"]) { ?>
    <p class="text-muted">نمرات این نیم‌سال هنوز تأیید نشده است.</p>
<?php } else { ?>
    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table align-middle mb-3">
                <thead><tr><th>درس</th><th>ضریب</th><th>نمره</th></tr></thead>
                <tbody>
                    <?php foreach ($card["rows"] as $row) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row["courseName"]); ?></td>
                            <td><?php echo $row["coefficient"]; ?></td>
                            <td><?php echo ($row["score"] !== null) ? $row["score"] : "—"; ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
            <p class="mb-0 fw-bold">
                میانگین: <?php echo ($card["average"] !== null) ? $card["average"] : "—"; ?>
            </p>
        </div>
    </div>
<?php } ?>

<?php include "../includes/footer.php"; ?>
