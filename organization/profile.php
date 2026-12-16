<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('org');
$org  = current_org((int) $user['user_id']);

$errors = [];
if (is_post()) {
    verify_csrf();
    foreach (['org_name', 'org_type', 'license_number', 'description', 'address', 'contact_phone'] as $f) {
        $org[$f] = post($f);
    }
    if (mb_strlen($org['org_name']) < 3)              $errors[] = 'اسم الجهة 3 أحرف على الأقل.';
    if (!isset(ORG_TYPES[$org['org_type']]))          $errors[] = 'نوع الجهة غير صحيح.';
    if ($org['license_number'] === '')                $errors[] = 'رقم الترخيص مطلوب.';
    if ($org['contact_phone'] !== '' && !preg_match('/^[0-9+]{9,15}$/', $org['contact_phone'])) {
        $errors[] = 'رقم التواصل غير صحيح.';
    }

    if (!$errors) {
        // جهة مرفوضة تعدّل بياناتها → ترجع للمراجعة
        $newStatus = $org['status'] === 'rejected' ? 'pending' : $org['status'];
        db()->prepare('UPDATE organizations SET org_name = ?, org_type = ?, license_number = ?, description = ?,
                       address = ?, contact_phone = ?, status = ? WHERE org_id = ?')
            ->execute([$org['org_name'], $org['org_type'], $org['license_number'], $org['description'],
                       $org['address'], $org['contact_phone'], $newStatus, $org['org_id']]);
        db()->prepare('UPDATE users SET full_name = ? WHERE user_id = ?')->execute([$org['org_name'], $user['user_id']]);
        flash('success', $newStatus !== $org['status'] ? 'تم حفظ البيانات وإعادة إرسال الجهة للمراجعة.' : 'تم حفظ بيانات الجهة.');
        redirect('organization/profile.php');
    }
}

$pageTitle = 'ملف الجهة';
require __DIR__ . '/../includes/header.php';
?>
<section class="card form-card">
    <h1>ملف الجهة <?= badge($org['status'], ORG_STATUS) ?></h1>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="form" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="grid-2">
            <label>اسم الجهة<input name="org_name" value="<?= e($org['org_name']) ?>" required minlength="3"></label>
            <label>نوع الجهة
                <select name="org_type">
                    <?php foreach (ORG_TYPES as $k => $label): ?>
                        <option value="<?= $k ?>" <?= $org['org_type'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>رقم الترخيص<input name="license_number" value="<?= e($org['license_number']) ?>" required></label>
            <label>رقم التواصل<input name="contact_phone" value="<?= e($org['contact_phone']) ?>"></label>
        </div>
        <label>العنوان<input name="address" value="<?= e($org['address']) ?>"></label>
        <label>نبذة عن الجهة<textarea name="description" rows="4"><?= e($org['description']) ?></textarea></label>
        <p class="hint">البريد الإلكتروني للدخول: <?= e($user['email']) ?></p>
        <button class="btn btn-primary" type="submit">حفظ</button>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
