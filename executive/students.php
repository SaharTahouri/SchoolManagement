<?php
require_once "../guard.php";
requireRole(["executive_vp", "principal", "academic_vp"]);

// Only the executive VP can change student files (the others can only view them)
$canEdit = ($_SESSION["role"] === "executive_vp");

$perPage = 10;

// ---------- Read the filters from the URL ----------
// search text (a national code typed with Persian digits is also found)
$search = "";
if (isset($_GET["q"]) && is_string($_GET["q"])) {
    $search = toEnglishDigits(trim($_GET["q"]));
}

// class filter: "" = all classes, "none" = students without a class, or a class id
$classFilter = "";
$classFilterId = 0;
$onlyNoClass = 0;
if (isset($_GET["classId"]) && is_string($_GET["classId"])) {
    if ($_GET["classId"] === "none") {
        $classFilter = "none";
        $onlyNoClass = 1;
    } elseif (preg_match('/^\d+$/', $_GET["classId"]) && (int)$_GET["classId"] > 0) {
        $classFilter = $_GET["classId"];
        $classFilterId = (int)$_GET["classId"];
    }
}

$page = 1;
if (isset($_GET["page"]) && is_string($_GET["page"]) && preg_match('/^\d+$/', $_GET["page"]) && (int)$_GET["page"] > 0) {
    $page = (int)$_GET["page"];
}

// ---------- Load data ----------
// classes for the filter list
$classes = [];
$result = $conn->query("SELECT c.id, c.name, g.name AS gradeName FROM classes c JOIN grade_levels g ON g.id = c.gradeLevelId ORDER BY c.gradeLevelId, c.name");
while ($row = $result->fetch_assoc()) {
    $classes[] = $row;
}

// The same conditions are used to count the students and to load one page of them.
// "? = ''" and "? = 0" mean that the filter is off.
$like = "%" . addcslashes($search, "%_\\") . "%";
$fromWhere = "FROM users u
    JOIN student_profiles sp ON sp.userId = u.id
    LEFT JOIN classes c ON c.id = sp.classId
    WHERE u.role='student' AND u.status='active'
    AND (? = '' OR CONCAT(u.firstName, ' ', u.lastName) LIKE ? OR u.nationalCode LIKE ?)
    AND (? = 0 OR sp.classId = ?)
    AND (? = 0 OR sp.classId IS NULL)";

$stm = $conn->prepare("SELECT COUNT(*) AS total " . $fromWhere);
$stm->bind_param("sssiii", $search, $like, $like, $classFilterId, $classFilterId, $onlyNoClass);
$stm->execute();
$total = (int)$stm->get_result()->fetch_assoc()["total"];
$stm->close();

$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$students = [];
$stm = $conn->prepare("SELECT u.id, u.firstName, u.lastName, u.nationalCode, u.phoneNumber, c.name AS className " . $fromWhere . " ORDER BY u.lastName, u.firstName, u.id LIMIT ? OFFSET ?");
$stm->bind_param("sssiiiii", $search, $like, $like, $classFilterId, $classFilterId, $onlyNoClass, $perPage, $offset);
$stm->execute();
$result = $stm->get_result();
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}
$stm->close();

// the filters are kept in the page links
$filterQuery = htmlspecialchars(http_build_query(["q" => $search, "classId" => $classFilter]));

$pageTitle = "پرونده دانش‌آموزان";
include "../includes/header.php";
?>

<h1 class="h4 mb-4">پرونده دانش‌آموزان</h1>

<form method="GET" action="students.php" class="d-flex flex-wrap gap-2 mb-3">
    <input type="text" name="q" class="form-control w-auto" placeholder="نام یا کد ملی" value="<?php echo htmlspecialchars($search); ?>">

    <select name="classId" class="form-select w-auto">
        <option value="">همه کلاس‌ها</option>
        <option value="none" <?php echo ($classFilter === "none") ? "selected" : ""; ?>>بدون کلاس</option>
        <?php foreach ($classes as $class) { ?>
            <option value="<?php echo (int)$class["id"]; ?>" <?php echo ($classFilterId === (int)$class["id"]) ? "selected" : ""; ?>>
                <?php echo htmlspecialchars($class["gradeName"] . " - " . $class["name"]); ?>
            </option>
        <?php } ?>
    </select>

    <button type="submit" class="btn btn-outline-primary">جستجو</button>
    <a href="students.php" class="btn btn-outline-secondary">حذف فیلتر</a>
</form>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <p class="text-muted small"><?php echo $total; ?> دانش‌آموز پیدا شد.</p>
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>نام و نام خانوادگی</th>
                    <th>کد ملی</th>
                    <th>کلاس</th>
                    <th>تلفن</th>
                    <th>پرونده</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($students) === 0) { ?>
                    <tr>
                        <td colspan="5" class="text-muted">دانش‌آموزی پیدا نشد.</td>
                    </tr>
                <?php } ?>
                <?php foreach ($students as $student) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($student["firstName"] . " " . $student["lastName"]); ?></td>
                        <td><?php echo htmlspecialchars($student["nationalCode"]); ?></td>
                        <td>
                            <?php if ($student["className"] === null) { ?>
                                <span class="badge text-bg-warning">بدون کلاس</span>
                            <?php } else { ?>
                                <?php echo htmlspecialchars($student["className"]); ?>
                            <?php } ?>
                        </td>
                        <td><?php echo htmlspecialchars($student["phoneNumber"]); ?></td>
                        <td>
                            <a href="student-edit.php?id=<?php echo (int)$student["id"]; ?>" class="btn btn-sm btn-outline-primary">
                                <?php echo $canEdit ? "مشاهده و ویرایش" : "مشاهده"; ?>
                            </a>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1) { ?>
            <nav class="mt-3">
                <ul class="pagination justify-content-center mb-0">
                    <li class="page-item <?php echo ($page <= 1) ? "disabled" : ""; ?>">
                        <a class="page-link" href="students.php?<?php echo $filterQuery; ?>&amp;page=<?php echo $page - 1; ?>">قبلی</a>
                    </li>

                    <?php $lastShown = 0; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++) { ?>
                        <?php if ($p === 1 || $p === $totalPages || abs($p - $page) <= 2) { ?>
                            <?php if ($p - $lastShown > 1) { ?>
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            <?php } ?>
                            <li class="page-item <?php echo ($p === $page) ? "active" : ""; ?>">
                                <a class="page-link" href="students.php?<?php echo $filterQuery; ?>&amp;page=<?php echo $p; ?>"><?php echo $p; ?></a>
                            </li>
                            <?php $lastShown = $p; ?>
                        <?php } ?>
                    <?php } ?>

                    <li class="page-item <?php echo ($page >= $totalPages) ? "disabled" : ""; ?>">
                        <a class="page-link" href="students.php?<?php echo $filterQuery; ?>&amp;page=<?php echo $page + 1; ?>">بعدی</a>
                    </li>
                </ul>
            </nav>
        <?php } ?>
    </div>
</div>

<?php include "../includes/footer.php"; ?>