<?php
require_once "../guard.php";
requireRole(["student"]);

$studentId = (int)$_SESSION["userId"];

$stm = $conn->prepare("SELECT u.firstName, u.lastName, u.fatherName, u.nationalCode, u.phoneNumber,
        sp.guardianName, sp.guardianPhone, sp.address, c.name AS className, g.name AS gradeName
    FROM users u
    LEFT JOIN student_profiles sp ON sp.userId = u.id
    LEFT JOIN classes c ON c.id = sp.classId
    LEFT JOIN grade_levels g ON g.id = c.gradeLevelId
    WHERE u.id = ?");
$stm->bind_param("i", $studentId);
$stm->execute();
$me = $stm->get_result()->fetch_assoc();
$stm->close();

function showValue($value)
{
    if ($value === null || $value === "") {
        return "—";
    }
    return htmlspecialchars($value);
}

$pageTitle = "مشخصات من";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">مشخصات من</h1>

<div class="card shadow-sm" style="max-width: 640px;">
    <div class="card-body">
        <table class="table mb-0">
            <tr><th>نام و نام خانوادگی</th><td><?php echo showValue($me["firstName"] . " " . $me["lastName"]); ?></td></tr>
            <tr><th>نام پدر</th><td><?php echo showValue($me["fatherName"]); ?></td></tr>
            <tr><th>کد ملی</th><td><?php echo showValue($me["nationalCode"]); ?></td></tr>
            <tr><th>شماره تلفن</th><td><?php echo showValue($me["phoneNumber"]); ?></td></tr>
            <tr><th>پایه</th><td><?php echo showValue($me["gradeName"]); ?></td></tr>
            <tr><th>کلاس</th><td><?php echo showValue($me["className"]); ?></td></tr>
            <tr><th>نام ولی</th><td><?php echo showValue($me["guardianName"]); ?></td></tr>
            <tr><th>تلفن ولی</th><td><?php echo showValue($me["guardianPhone"]); ?></td></tr>
            <tr><th>آدرس</th><td><?php echo showValue($me["address"]); ?></td></tr>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>
