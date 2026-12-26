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

$pageTitle = "کارنامه";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">کارنامه</h1>

<form method="GET" action="report-card.php" class="d-flex gap-2 mb-4 d-print-none">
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
    <p class="text-muted">کارنامه این نیم‌سال هنوز تأیید نشده است.</p>
<?php } else { ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <h2 class="h6 mb-1">
                <?php echo htmlspecialchars($card["student"]["firstName"] . " " . $card["student"]["lastName"]); ?>
                (فرزند <?php echo htmlspecialchars($card["student"]["fatherName"]); ?>)
            </h2>
            <p class="text-muted">
                <?php echo htmlspecialchars($card["student"]["gradeName"] . " - " . $card["student"]["className"]); ?>
                | <?php echo $terms[$term]; ?>
            </p>

            <table class="table align-middle mb-3">
                <thead><tr><th>درس</th><th>ضریب</th><th>معلم</th><th>نمره</th></tr></thead>
                <tbody>
                    <?php foreach ($card["rows"] as $row) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row["courseName"]); ?></td>
                            <td><?php echo $row["coefficient"]; ?></td>
                            <td><?php echo ($row["teacherName"] !== "") ? htmlspecialchars($row["teacherName"]) : "—"; ?></td>
                            <td><?php echo ($row["score"] !== null) ? $row["score"] : "—"; ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>

            <p class="fw-bold mb-1">میانگین: <?php echo ($card["average"] !== null) ? $card["average"] : "—"; ?></p>
            <p class="fw-bold mb-3">
                وضعیت:
                <?php
                if ($card["passed"] === null) {
                    echo "—";
                } elseif ($card["complete"]) {
                    echo $card["passed"] ? "قبول" : "مردود";
                } else {
                    echo "نمرات ناقص است";
                }
                ?>
            </p>

            <button type="button" class="btn btn-outline-secondary d-print-none" onclick="window.print()">چاپ</button>
        </div>
    </div>
<?php } ?>

<?php include "../includes/footer.php"; ?>
