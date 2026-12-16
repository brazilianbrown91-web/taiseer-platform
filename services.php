<?php
require_once __DIR__ . '/includes/functions.php';

$q        = trim($_GET['q'] ?? '');
$category = $_GET['category'] ?? '';
if (!isset(CATEGORIES[$category])) {
    $category = '';
}

// نبني الاستعلام حسب الفلاتر، وكل قيمة من المستخدم تمر كـ parameter (ما تنكتب داخل SQL مباشرة)
$sql = "SELECT s.*, o.org_name
        FROM services s
        JOIN organizations o ON o.org_id = s.org_id
        WHERE s.is_active = 1 AND o.status = 'approved' AND s.available_to >= NOW()";
$params = [];
if ($q !== '') {
    $sql .= ' AND (s.service_name LIKE ? OR s.description LIKE ? OR o.org_name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($category !== '') {
    $sql .= ' AND s.category = ?';
    $params[] = $category;
}
$sql .= ' ORDER BY s.available_from';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll();

$pageTitle = 'الخدمات';
require __DIR__ . '/includes/header.php';
?>
<h1>الخدمات المتاحة</h1>
<form class="filters card" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="ابحث باسم الخدمة أو الجهة...">
    <select name="category">
        <option value="">كل التصنيفات</option>
        <?php foreach (CATEGORIES as $key => $label): ?>
            <option value="<?= $key ?>" <?= $category === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit">بحث</button>
    <?php if ($q !== '' || $category !== ''): ?><a class="btn btn-ghost" href="<?= url('services.php') ?>">مسح</a><?php endif; ?>
</form>

<p class="muted"><?= count($services) ?> خدمة</p>
<?php if (!$services): ?>
    <p class="empty">لا توجد خدمات تطابق بحثك.</p>
<?php else: ?>
    <div class="cards">
        <?php foreach ($services as $s) { require __DIR__ . '/includes/service_card.php'; } ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
