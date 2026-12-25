<?php
// Side menu. Each item: [link, title, icon]
// Pages that are not built yet will show a 404 until someone creates them.
$menus = [
    "principal" => [
        ["principal/index.php", "داشبورد", "chart"],
        ["shared/approvals.php", "تأیید ثبت‌نام", "check"],
        ["executive/students.php", "پرونده دانش‌آموزان", "id"],
        ["executive/teachers.php", "معلمان", "user"],
        ["executive/grades.php", "نمرات", "cap"],
        ["executive/report-card.php", "کارنامه", "check"],
        ["principal/staff.php", "حساب معاونان", "users"],
        ["principal/term-status.php", "تأیید نهایی نمرات", "lock"],
        ["principal/settings.php", "تنظیمات مدرسه", "shield"],
        ["principal/activity-log.php", "گزارش فعالیت", "id"],
        ["academic/analysis.php", "تحلیل تحصیلی", "chart"],
        ["shared/announcements.php", "اطلاعیه‌ها", "alert"],
        ["shared/change-password.php", "تغییر رمز عبور", "lock"]
    ],
    "executive_vp" => [
        ["executive/index.php", "داشبورد", "chart"],
        ["shared/approvals.php", "تأیید ثبت‌نام", "check"],
        ["executive/classes.php", "کلاس‌ها", "users"],
        ["executive/students.php", "پرونده دانش‌آموزان", "id"],
        ["executive/teachers.php", "معلمان", "user"],
        ["executive/grades.php", "ثبت نمرات", "cap"],
        ["executive/report-card.php", "کارنامه", "check"],
        ["academic/analysis.php", "تحلیل تحصیلی", "chart"],
        ["shared/announcements.php", "اطلاعیه‌ها", "alert"],
        ["shared/change-password.php", "تغییر رمز عبور", "lock"]
    ],
    "academic_vp" => [
        ["academic/index.php", "داشبورد", "chart"],
        ["academic/courses.php", "دروس", "cap"],
        ["academic/assignments.php", "تخصیص معلم", "user"],
        ["academic/schedule.php", "برنامه هفتگی", "id"],
        ["academic/attendance.php", "حضور و غیاب", "users"],
        ["academic/justifications.php", "بررسی گواهی‌ها", "check"],
        ["academic/analysis.php", "تحلیل تحصیلی", "chart"],
        ["executive/classes.php", "کلاس‌ها", "users"],
        ["executive/students.php", "پرونده دانش‌آموزان", "id"],
        ["executive/teachers.php", "معلمان", "user"],
        ["executive/grades.php", "نمرات", "cap"],
        ["executive/report-card.php", "کارنامه", "check"],
        ["shared/announcements.php", "اطلاعیه‌ها", "alert"],
        ["shared/change-password.php", "تغییر رمز عبور", "lock"]
    ],
    "student" => [
        ["student/index.php", "داشبورد", "chart"],
        ["student/profile.php", "مشخصات من", "user"],
        ["student/class.php", "کلاس و برنامه", "id"],
        ["student/grades.php", "نمرات", "cap"],
        ["student/report-card.php", "کارنامه", "check"],
        ["student/attendance.php", "غیبت و تأخیر", "users"],
        ["student/justify.php", "ارسال گواهی غیبت", "shield"],
        ["shared/announcements.php", "اطلاعیه‌ها", "alert"],
        ["shared/change-password.php", "تغییر رمز عبور", "lock"]
    ]
];

$menuItems = [];
if (isset($menus[$_SESSION["role"]])) {
    $menuItems = $menus[$_SESSION["role"]];
}

// Current page like "principal/staff.php", used to highlight the active link
$currentPage = basename(dirname($_SERVER["SCRIPT_NAME"])) . "/" . basename($_SERVER["SCRIPT_NAME"]);
?>
<aside class="app-sidebar">
    <div class="menu-title"><?php echo roleTitle($_SESSION["role"]); ?></div>
    <nav class="menu-list">
        <?php foreach ($menuItems as $item) { ?>
            <a href="<?php echo $baseUrl . $item[0]; ?>" class="menu-link<?php echo ($currentPage === $item[0]) ? ' active' : ''; ?>">
                <?php echo icon($item[2]); ?>
                <span><?php echo htmlspecialchars($item[1]); ?></span>
            </a>
        <?php } ?>
    </nav>
</aside>
