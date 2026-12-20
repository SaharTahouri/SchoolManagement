<?php
require_once "../guard.php";
requireRole(["principal", "executive_vp"]);

// ---------- Handle form submissions ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = postValue("action");
    $studentId = (int)postValue("studentId");

    if ($action === "approve" || $action === "reject") {
        // Only a student who is still waiting for approval can be approved or rejected
        $stm = $conn->prepare("SELECT firstName, lastName, nationalCode FROM users WHERE id=? AND role='student' AND status='pending'");
        $stm->bind_param("i", $studentId);
        $stm->execute();
        $student = $stm->get_result()->fetch_assoc();
        $stm->close();

        if ($student === null) {
            setFlash("error", "این ثبت‌نام پیدا نشد یا قبلاً بررسی شده است.");
        } else {
            $fullName = $student["firstName"] . " " . $student["lastName"];
            $details = $fullName . " | کد ملی: " . $student["nationalCode"];

            if ($action === "approve") {
                // Activate the account and create the empty student file in one step
                $conn->begin_transaction();

                $stm = $conn->prepare("UPDATE users SET status='active' WHERE id=? AND role='student' AND status='pending'");
                $stm->bind_param("i", $studentId);
                $stm->execute();
                $stm->close();

                $stm = $conn->prepare("INSERT IGNORE INTO student_profiles (userId) VALUES (?)");
                $stm->bind_param("i", $studentId);
                $stm->execute();
                $stm->close();

                $conn->commit();

                logActivity($conn, "approve_student", $details);
                setFlash("success", "ثبت‌نام " . $fullName . " تأیید شد.");
            } else {
                $stm = $conn->prepare("UPDATE users SET status='rejected' WHERE id=? AND role='student' AND status='pending'");
                $stm->bind_param("i", $studentId);
                $stm->execute();
                $stm->close();

                logActivity($conn, "reject_student", $details);
                setFlash("success", "ثبت‌نام " . $fullName . " رد شد.");
            }
        }
    }

    header("location: approvals.php");
    exit;
}

// ---------- Load data for display ----------
$pendingList = [];
$result = $conn->query("SELECT id, firstName, lastName, fatherName, nationalCode, phoneNumber, createdAt FROM users WHERE role='student' AND status='pending' ORDER BY createdAt, id");
while ($row = $result->fetch_assoc()) {
    $pendingList[] = $row;
}

$pageTitle = "تأیید ثبت‌نام";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">تأیید ثبت‌نام دانش‌آموزان</h1>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>نام و نام خانوادگی</th>
                    <th>نام پدر</th>
                    <th>کد ملی</th>
                    <th>تلفن</th>
                    <th>تاریخ ثبت‌نام</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($pendingList) === 0) { ?>
                    <tr>
                        <td colspan="6" class="text-muted">ثبت‌نامی در انتظار تأیید نیست.</td>
                    </tr>
                <?php } ?>
                <?php foreach ($pendingList as $student) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($student["firstName"] . " " . $student["lastName"]); ?></td>
                        <td><?php echo htmlspecialchars($student["fatherName"]); ?></td>
                        <td><?php echo htmlspecialchars($student["nationalCode"]); ?></td>
                        <td><?php echo htmlspecialchars($student["phoneNumber"]); ?></td>
                        <td><?php echo jalaliDate($student["createdAt"]); ?></td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <form method="POST" action="approvals.php">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="studentId" value="<?php echo (int)$student["id"]; ?>">
                                    <button type="submit" class="btn btn-sm btn-success">تأیید</button>
                                </form>

                                <form method="POST" action="approvals.php" onsubmit="return confirm('این ثبت‌نام رد شود؟');">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="studentId" value="<?php echo (int)$student["id"]; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">رد</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/footer.php"; ?>