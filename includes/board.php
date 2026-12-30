<?php
// تخته‌سیاه خوش‌آمدگویی بالای داشبوردها
$weekDays = ["یکشنبه", "دوشنبه", "سه‌شنبه", "چهارشنبه", "پنجشنبه", "جمعه", "شنبه"];
$boardSettings = getSettings($conn);
?>
<section class="board mb-4">
    <div class="board-date"><?php echo $weekDays[(int)date("w")] . "، " . jalaliDate(date("Y-m-d")); ?></div>
    <h1>سلام <?php echo htmlspecialchars($_SESSION["fullName"]); ?>!</h1>
    <p>
        <?php echo htmlspecialchars($boardSettings["schoolName"]); ?>
        · سال تحصیلی <?php echo htmlspecialchars($boardSettings["academicYear"]); ?>
        · <?php echo termTitle($boardSettings["currentTerm"]); ?>
    </p>
    <svg class="board-doodle" viewBox="0 0 120 120" aria-hidden="true">
        <path d="M38 52c0-30 44-30 44 0 0 26 12 34 12 34H26s12-8 12-34zM52 92c2 12 14 12 16 0M60 29v-9M20 40l-10-6M22 62H9M100 40l10-6M98 62h13" />
    </svg>
    <span class="chalk" aria-hidden="true"></span>
</section>
