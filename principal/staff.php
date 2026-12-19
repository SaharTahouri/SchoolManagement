<?php
require_once "../guard.php";
requireRole(["principal"]);

// Only these two roles are managed on this page
$staffRoles = ["academic_vp", "executive_vp"];
$namePattern = '/^[\x{0600}-\x{06FF}\x{200C}\s]{2,50}$/u';

// find one vice principal by id (returns null if the id belongs to someone else)
function findStaff($conn, $staffId)
{
    $stm = $conn->prepare("SELECT id, nationalCode, firstName, lastName, fatherName, phoneNumber, role, status FROM users WHERE id=? AND role IN ('academic_vp', 'executive_vp')");
    $stm->bind_param("i", $staffId);
    $stm->execute();
    $staff = $stm->get_result()->fetch_assoc();
    $stm->close();
    return $staff;
}

// ---------- Handle form submissions ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = postValue("action");
    $staffId = (int)postValue("staffId");

    if ($action === "add" || $action === "edit") {
        $firstName = postValue("firstName");
        $lastName = postValue("lastName");
        $fatherName = postValue("fatherName");
        $phoneNumber = toEnglishDigits(postValue("phoneNumber"));
        $nationalCode = toEnglishDigits(postValue("nationalCode"));
        $role = postValue("role");

        $backUrl = "staff.php";
        if ($action === "edit") {
            $backUrl = "staff.php?edit=" . $staffId;
            if (findStaff($conn, $staffId) === null) {
                setFlash("error", "حساب موردنظر پیدا نشد.");
                header("location: staff.php");
                exit;
            }
        }

        $errors = [];

        if (!preg_match($namePattern, $firstName)) {
            $errors["firstName"] = "نام باید فارسی و بین ۲ تا ۵۰ حرف باشد.";
        }
        if (!preg_match($namePattern, $lastName)) {
            $errors["lastName"] = "نام خانوادگی باید فارسی و بین ۲ تا ۵۰ حرف باشد.";
        }
        if (!preg_match($namePattern, $fatherName)) {
            $errors["fatherName"] = "نام پدر باید فارسی و بین ۲ تا ۵۰ حرف باشد.";
        }
        if (!preg_match('/^09\d{9}$/', $phoneNumber)) {
            $errors["phoneNumber"] = "شماره تلفن باید ۱۱ رقم باشد و با ۰۹ شروع شود.";
        }

        // national code and role can only be set when creating the account
        if ($action === "add") {
            if (!isValidNationalCode($nationalCode)) {
                $errors["nationalCode"] = "کد ملی نامعتبر است.";
            } else {
                $stm = $conn->prepare("SELECT id FROM users WHERE nationalCode=?");
                $stm->bind_param("s", $nationalCode);
                $stm->execute();
                if ($stm->get_result()->num_rows > 0) {
                    $errors["nationalCode"] = "این کد ملی قبلاً ثبت شده است.";
                }
                $stm->close();
            }

            // the principal role can never be created here
            if (!in_array($role, $staffRoles, true)) {
                $errors["role"] = "نقش انتخاب‌شده معتبر نیست.";
            }
        }

        if (count($errors) > 0) {
            $_SESSION["staffErrors"] = $errors;
            $_SESSION["staffOld"] = [
                "firstName" => $firstName,
                "lastName" => $lastName,
                "fatherName" => $fatherName,
                "phoneNumber" => $phoneNumber
            ];
            if ($action === "add") {
                $_SESSION["staffOld"]["nationalCode"] = $nationalCode;
                $_SESSION["staffOld"]["role"] = $role;
            }
            header("location: " . $backUrl);
            exit;
        }

        if ($action === "add") {
            // random password, shown to the principal only once
            $newPassword = generatePassword();
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            $stm = $conn->prepare("INSERT INTO users (nationalCode, firstName, lastName, fatherName, phoneNumber, password, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
            $stm->bind_param("sssssss", $nationalCode, $firstName, $lastName, $fatherName, $phoneNumber, $hashedPassword, $role);
            $stm->execute();
            $stm->close();

            logActivity($conn, "add_staff", roleTitle($role) . " | کد ملی: " . $nationalCode);
            $_SESSION["newPassword"] = ["name" => $firstName . " " . $lastName, "password" => $newPassword];
            setFlash("success", "حساب " . roleTitle($role) . " با موفقیت ساخته شد.");
        } else {
            $stm = $conn->prepare("UPDATE users SET firstName=?, lastName=?, fatherName=?, phoneNumber=? WHERE id=? AND role IN ('academic_vp', 'executive_vp')");
            $stm->bind_param("ssssi", $firstName, $lastName, $fatherName, $phoneNumber, $staffId);
            $stm->execute();
            $stm->close();

            logActivity($conn, "edit_staff", $firstName . " " . $lastName);
            setFlash("success", "اطلاعات حساب ویرایش شد.");
        }
    } elseif ($action === "toggle" || $action === "reset") {
        $staff = findStaff($conn, $staffId);

        if ($staff === null) {
            setFlash("error", "حساب موردنظر پیدا نشد.");
        } elseif ($staffId === (int)$_SESSION["userId"]) {
            setFlash("error", "شما نمی‌توانید حساب خودتان را تغییر دهید.");
        } elseif ($action === "toggle") {
            $newStatus = ($staff["status"] === "active") ? "inactive" : "active";

            $stm = $conn->prepare("UPDATE users SET status=? WHERE id=? AND role IN ('academic_vp', 'executive_vp')");
            $stm->bind_param("si", $newStatus, $staffId);
            $stm->execute();
            $stm->close();

            if ($newStatus === "active") {
                logActivity($conn, "activate_staff", $staff["firstName"] . " " . $staff["lastName"]);
                setFlash("success", "حساب فعال شد.");
            } else {
                logActivity($conn, "deactivate_staff", $staff["firstName"] . " " . $staff["lastName"]);
                setFlash("success", "حساب غیرفعال شد.");
            }
        } else {
            // reset password: new random password, shown only once
            $newPassword = generatePassword();
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            $stm = $conn->prepare("UPDATE users SET password=? WHERE id=? AND role IN ('academic_vp', 'executive_vp')");
            $stm->bind_param("si", $hashedPassword, $staffId);
            $stm->execute();
            $stm->close();

            logActivity($conn, "reset_staff_password", $staff["firstName"] . " " . $staff["lastName"]);
            $_SESSION["newPassword"] = ["name" => $staff["firstName"] . " " . $staff["lastName"], "password" => $newPassword];
            setFlash("success", "رمز عبور جدید ساخته شد.");
        }
    }

    header("location: staff.php");
    exit;
}

// ---------- Load data for display ----------
$errors = [];
$old = [];
if (isset($_SESSION["staffErrors"])) {
    $errors = $_SESSION["staffErrors"];
    unset($_SESSION["staffErrors"]);
}
if (isset($_SESSION["staffOld"])) {
    $old = $_SESSION["staffOld"];
    unset($_SESSION["staffOld"]);
}

// the temporary password is read once and removed from the session
$passwordBox = null;
if (isset($_SESSION["newPassword"])) {
    $passwordBox = $_SESSION["newPassword"];
    unset($_SESSION["newPassword"]);
}

// filters (only values from the allowed lists are accepted)
$filterRole = "";
if (isset($_GET["role"]) && in_array($_GET["role"], $staffRoles, true)) {
    $filterRole = $_GET["role"];
}
$filterStatus = "";
if (isset($_GET["status"]) && in_array($_GET["status"], ["active", "inactive"], true)) {
    $filterStatus = $_GET["status"];
}

$staffList = [];
$stm = $conn->prepare("SELECT id, nationalCode, firstName, lastName, phoneNumber, role, status, createdAt FROM users WHERE role IN ('academic_vp', 'executive_vp') AND (? = '' OR role = ?) AND (? = '' OR status = ?) ORDER BY createdAt DESC, id DESC");
$stm->bind_param("ssss", $filterRole, $filterRole, $filterStatus, $filterStatus);
$stm->execute();
$result = $stm->get_result();
while ($row = $result->fetch_assoc()) {
    $staffList[] = $row;
}
$stm->close();

// if the edit button was clicked, load that account into the form
$editStaff = null;
if (isset($_GET["edit"])) {
    $editStaff = findStaff($conn, (int)$_GET["edit"]);
}

$formValues = [
    "firstName" => "",
    "lastName" => "",
    "fatherName" => "",
    "phoneNumber" => "",
    "nationalCode" => "",
    "role" => ""
];
if ($editStaff !== null) {
    foreach ($formValues as $key => $value) {
        $formValues[$key] = $editStaff[$key];
    }
}
// after a validation error, show what the user typed
foreach ($old as $key => $value) {
    $formValues[$key] = $value;
}

$pageTitle = "مدیریت حساب معاونان";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">مدیریت حساب معاونان</h1>

<?php if ($passwordBox !== null) { ?>
    <div class="card border-success mb-4">
        <div class="card-body">
            <h2 class="h6">رمز عبور موقت برای <?php echo htmlspecialchars($passwordBox["name"]); ?></h2>
            <p class="text-muted small mb-2">این رمز فقط همین یک‌بار نمایش داده می‌شود. آن را به صاحب حساب بدهید.</p>
            <code dir="ltr" class="fs-5 user-select-all"><?php echo htmlspecialchars($passwordBox["password"]); ?></code>
        </div>
    </div>
<?php } ?>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h6 mb-3"><?php echo $editStaff ? "ویرایش حساب" : "افزودن معاون جدید"; ?></h2>
        <form method="POST" action="staff.php" class="row g-3">
            <input type="hidden" name="action" value="<?php echo $editStaff ? "edit" : "add"; ?>">
            <?php if ($editStaff) { ?>
                <input type="hidden" name="staffId" value="<?php echo (int)$editStaff["id"]; ?>">
            <?php } ?>

            <div class="col-md-4">
                <label for="first-name" class="form-label">نام</label>
                <input type="text" class="<?php echo inputClass($errors, "firstName"); ?>" name="firstName" id="first-name" value="<?php echo htmlspecialchars($formValues["firstName"]); ?>">
                <?php showError($errors, "firstName"); ?>
            </div>

            <div class="col-md-4">
                <label for="last-name" class="form-label">نام خانوادگی</label>
                <input type="text" class="<?php echo inputClass($errors, "lastName"); ?>" name="lastName" id="last-name" value="<?php echo htmlspecialchars($formValues["lastName"]); ?>">
                <?php showError($errors, "lastName"); ?>
            </div>

            <div class="col-md-4">
                <label for="father-name" class="form-label">نام پدر</label>
                <input type="text" class="<?php echo inputClass($errors, "fatherName"); ?>" name="fatherName" id="father-name" value="<?php echo htmlspecialchars($formValues["fatherName"]); ?>">
                <?php showError($errors, "fatherName"); ?>
            </div>

            <div class="col-md-4">
                <label for="national-code" class="form-label">کد ملی</label>
                <?php if ($editStaff) { ?>
                    <input type="text" class="form-control" id="national-code" value="<?php echo htmlspecialchars($editStaff["nationalCode"]); ?>" disabled>
                <?php } else { ?>
                    <input type="tel" class="<?php echo inputClass($errors, "nationalCode"); ?>" name="nationalCode" id="national-code" maxlength="10" placeholder="1234567890" value="<?php echo htmlspecialchars($formValues["nationalCode"]); ?>">
                    <?php showError($errors, "nationalCode"); ?>
                <?php } ?>
            </div>

            <div class="col-md-4">
                <label for="phone" class="form-label">شماره تلفن</label>
                <input type="tel" class="<?php echo inputClass($errors, "phoneNumber"); ?>" name="phoneNumber" id="phone" maxlength="11" placeholder="09123456789" value="<?php echo htmlspecialchars($formValues["phoneNumber"]); ?>">
                <?php showError($errors, "phoneNumber"); ?>
            </div>

            <div class="col-md-4">
                <label for="role" class="form-label">نقش</label>
                <?php if ($editStaff) { ?>
                    <input type="text" class="form-control" id="role" value="<?php echo roleTitle($editStaff["role"]); ?>" disabled>
                <?php } else { ?>
                    <select name="role" id="role" class="form-select<?php echo isset($errors["role"]) ? " is-invalid" : ""; ?>">
                        <option value="">انتخاب کنید</option>
                        <?php foreach ($staffRoles as $staffRole) { ?>
                            <option value="<?php echo $staffRole; ?>" <?php echo ($formValues["role"] === $staffRole) ? "selected" : ""; ?>>
                                <?php echo roleTitle($staffRole); ?>
                            </option>
                        <?php } ?>
                    </select>
                    <?php showError($errors, "role"); ?>
                <?php } ?>
            </div>

            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><?php echo $editStaff ? "ذخیره تغییرات" : "ساخت حساب"; ?></button>
                <?php if ($editStaff) { ?>
                    <a href="staff.php" class="btn btn-outline-secondary">انصراف</a>
                <?php } ?>
            </div>
        </form>
        <?php if (!$editStaff) { ?>
            <p class="text-muted small mt-3 mb-0">رمز عبور به‌صورت تصادفی ساخته می‌شود و بعد از ساخت حساب به شما نمایش داده می‌شود.</p>
        <?php } ?>
    </div>
</div>

<form method="GET" action="staff.php" class="d-flex flex-wrap gap-2 mb-3">
    <select name="role" class="form-select w-auto">
        <option value="">همه نقش‌ها</option>
        <?php foreach ($staffRoles as $staffRole) { ?>
            <option value="<?php echo $staffRole; ?>" <?php echo ($filterRole === $staffRole) ? "selected" : ""; ?>>
                <?php echo roleTitle($staffRole); ?>
            </option>
        <?php } ?>
    </select>
    <select name="status" class="form-select w-auto">
        <option value="">همه وضعیت‌ها</option>
        <option value="active" <?php echo ($filterStatus === "active") ? "selected" : ""; ?>>فعال</option>
        <option value="inactive" <?php echo ($filterStatus === "inactive") ? "selected" : ""; ?>>غیرفعال</option>
    </select>
    <button type="submit" class="btn btn-outline-primary">فیلتر</button>
    <a href="staff.php" class="btn btn-outline-secondary">حذف فیلتر</a>
</form>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>نام و نام خانوادگی</th>
                    <th>کد ملی</th>
                    <th>نقش</th>
                    <th>تلفن</th>
                    <th>وضعیت</th>
                    <th>تاریخ ایجاد</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($staffList) === 0) { ?>
                    <tr>
                        <td colspan="7" class="text-muted">حسابی پیدا نشد.</td>
                    </tr>
                <?php } ?>
                <?php foreach ($staffList as $staff) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($staff["firstName"] . " " . $staff["lastName"]); ?></td>
                        <td><?php echo htmlspecialchars($staff["nationalCode"]); ?></td>
                        <td><?php echo roleTitle($staff["role"]); ?></td>
                        <td><?php echo htmlspecialchars($staff["phoneNumber"]); ?></td>
                        <td>
                            <?php if ($staff["status"] === "active") { ?>
                                <span class="badge text-bg-success">فعال</span>
                            <?php } else { ?>
                                <span class="badge text-bg-secondary">غیرفعال</span>
                            <?php } ?>
                        </td>
                        <td><?php echo jalaliDate($staff["createdAt"]); ?></td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="staff.php?edit=<?php echo (int)$staff["id"]; ?>" class="btn btn-sm btn-outline-primary">ویرایش</a>

                                <form method="POST" action="staff.php" onsubmit="return confirm('وضعیت این حساب تغییر کند؟');">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="staffId" value="<?php echo (int)$staff["id"]; ?>">
                                    <?php if ($staff["status"] === "active") { ?>
                                        <button type="submit" class="btn btn-sm btn-outline-warning">غیرفعال‌سازی</button>
                                    <?php } else { ?>
                                        <button type="submit" class="btn btn-sm btn-outline-success">فعال‌سازی</button>
                                    <?php } ?>
                                </form>

                                <form method="POST" action="staff.php" onsubmit="return confirm('رمز عبور جدید ساخته شود؟ رمز قبلی از کار می‌افتد.');">
                                    <input type="hidden" name="action" value="reset">
                                    <input type="hidden" name="staffId" value="<?php echo (int)$staff["id"]; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">بازنشانی رمز</button>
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