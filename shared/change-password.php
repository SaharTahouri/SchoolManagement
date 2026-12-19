<?php
require_once "../guard.php";
requireRole(["principal", "academic_vp", "executive_vp", "student"]);

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Passwords are not trimmed, spaces can be part of a password
    $currentPassword = postValue("currentPassword", false);
    $newPassword = postValue("newPassword", false);
    $repeatPassword = postValue("repeatPassword", false);

    // The user id always comes from the session, never from the form
    $userId = (int)$_SESSION["userId"];

    $stm = $conn->prepare("SELECT password FROM users WHERE id=?");
    $stm->bind_param("i", $userId);
    $stm->execute();
    $account = $stm->get_result()->fetch_assoc();
    $stm->close();

    if ($currentPassword === "") {
        $errors["currentPassword"] = "رمز عبور فعلی را وارد کنید.";
    } elseif ($account === null || !password_verify($currentPassword, $account["password"])) {
        $errors["currentPassword"] = "رمز عبور فعلی اشتباه است.";
    }

    if (mb_strlen($newPassword) < 8 ||
        !preg_match('/[a-z]/', $newPassword) ||
        !preg_match('/[A-Z]/', $newPassword) ||
        !preg_match('/\d/', $newPassword) ||
        !preg_match('/[^a-zA-Z\d]/', $newPassword)) {
        $errors["newPassword"] = "رمز عبور باید حداقل ۸ کاراکتر و شامل حرف کوچک، حرف بزرگ، عدد و یک کاراکتر خاص باشد.";
    } elseif ($currentPassword === $newPassword) {
        $errors["newPassword"] = "رمز عبور جدید باید با رمز فعلی متفاوت باشد.";
    }

    if ($newPassword !== $repeatPassword) {
        $errors["repeatPassword"] = "تکرار رمز عبور با رمز عبور جدید یکسان نیست.";
    }

    if (count($errors) === 0) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $stm = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stm->bind_param("si", $hashedPassword, $userId);
        $stm->execute();
        $stm->close();

        logActivity($conn, "change_password", "تغییر رمز عبور");
        setFlash("success", "رمز عبور با موفقیت تغییر کرد.");
        header("location: change-password.php");
        exit;
    }
}

$pageTitle = "تغییر رمز عبور";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">تغییر رمز عبور</h1>

<div class="card shadow-sm" style="max-width: 520px;">
    <div class="card-body p-4">
        <form method="POST" action="change-password.php">
            <div class="mb-3">
                <label for="current-password" class="form-label">رمز عبور فعلی</label>
                <div class="input-wrap">
                    <?php echo icon("lock", "field-icon"); ?>
                    <input type="password" class="<?php echo inputClass($errors, "currentPassword"); ?> has-toggle" name="currentPassword" id="current-password" autocomplete="current-password">
                    <button type="button" class="toggle-pass" data-target="current-password" aria-label="نمایش رمز عبور">
                        <?php echo icon("eye", "eye-on"); ?>
                        <?php echo icon("eye-off", "eye-off d-none"); ?>
                    </button>
                </div>
                <?php showError($errors, "currentPassword"); ?>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">رمز عبور جدید</label>
                <div class="input-wrap">
                    <?php echo icon("lock", "field-icon"); ?>
                    <input type="password" class="<?php echo inputClass($errors, "newPassword"); ?> has-toggle" name="newPassword" id="password" autocomplete="new-password">
                    <button type="button" class="toggle-pass" data-target="password" aria-label="نمایش رمز عبور">
                        <?php echo icon("eye", "eye-on"); ?>
                        <?php echo icon("eye-off", "eye-off d-none"); ?>
                    </button>
                </div>
                <?php showError($errors, "newPassword"); ?>

                <div class="strength"><div id="strength-bar" data-level="0"></div></div>
                <ul class="rules">
                    <li data-rule="length">حداقل ۸ کاراکتر</li>
                    <li data-rule="lower">یک حرف کوچک انگلیسی</li>
                    <li data-rule="upper">یک حرف بزرگ انگلیسی</li>
                    <li data-rule="digit">یک عدد</li>
                    <li data-rule="special">یک کاراکتر خاص</li>
                </ul>
            </div>

            <div class="mb-4">
                <label for="repeat-password" class="form-label">تکرار رمز عبور جدید</label>
                <div class="input-wrap">
                    <?php echo icon("lock", "field-icon"); ?>
                    <input type="password" class="<?php echo inputClass($errors, "repeatPassword"); ?> has-toggle" name="repeatPassword" id="repeat-password" autocomplete="new-password">
                    <button type="button" class="toggle-pass" data-target="repeat-password" aria-label="نمایش تکرار رمز عبور">
                        <?php echo icon("eye", "eye-on"); ?>
                        <?php echo icon("eye-off", "eye-off d-none"); ?>
                    </button>
                </div>
                <?php showError($errors, "repeatPassword"); ?>
            </div>

            <button type="submit" class="btn btn-brand w-100">تغییر رمز عبور</button>
        </form>
    </div>
</div>

<script src="../assets/js/auth.js"></script>

<?php include "../includes/footer.php"; ?>
