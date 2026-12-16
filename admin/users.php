<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_role('admin');

if (is_post()) {
    verify_csrf();
    $userId = (int) ($_POST['user_id'] ?? 0);
    if ($userId === (int) $admin['user_id']) {
        flash('error', 'لا يمكنك إيقاف حسابك.');
    } else {
        $stmt = db()->prepare("UPDATE users SET is_active = 1 - is_active WHERE user_id = ? AND user_type <> 'admin'");
        $stmt->execute([$userId]);
        flash($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'تم تحديث حالة الحساب.' : 'لا يمكن تعديل هذا الحساب.');
    }
    redirect('admin/users.php' . (isset($_GET['type']) ? '?type=' . urlencode($_GET['type']) : ''));
}

$types  = ['hajj' => 'حجاج', 'org' => 'جهات', 'admin' => 'مسؤولون'];
$filter = $_GET['type'] ?? '';
if (!isset($types[$filter])) {
    $filter = '';
}
$sql = 'SELECT u.*, (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.user_id) AS bookings FROM users u';
$params = [];
if ($filter !== '') {
    $sql .= ' WHERE u.user_type = ?';
    $params[] = $filter;
}
$sql .= ' ORDER BY u.created_at DESC, u.user_id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'المستخدمون';
require __DIR__ . '/../includes/header.php';
?>
<h1>المستخدمون</h1>
<div class="tabs">
    <a href="?" class="<?= $filter === '' ? 'active' : '' ?>">الكل</a>
    <?php foreach ($types as $k => $label): ?>
        <a href="?type=<?= $k ?>" class="<?= $filter === $k ? 'active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>
<div class="table-wrap card">
    <table class="table">
        <thead><tr><th>الاسم</th><th>البريد</th><th>النوع</th><th>الجنسية</th><th>الحجوزات</th><th>الحالة</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= e($u['full_name']) ?></td>
                <td class="small"><?= e($u['email']) ?></td>
                <td><?= ['hajj' => 'حاج', 'org' => 'جهة', 'admin' => 'مسؤول'][$u['user_type']] ?></td>
                <td><?= e($u['nationality']) ?: '—' ?></td>
                <td><?= (int) $u['bookings'] ?></td>
                <td><?= $u['is_active'] ? '<span class="badge badge-confirmed">نشط</span>' : '<span class="badge badge-cancelled">موقوف</span>' ?></td>
                <td>
                    <?php if ($u['user_type'] !== 'admin'): ?>
                        <form method="post" class="inline"><?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $u['user_id'] ?>">
                            <button class="btn btn-sm <?= $u['is_active'] ? 'btn-danger' : 'btn-primary' ?>"><?= $u['is_active'] ? 'إيقاف' : 'تفعيل' ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
