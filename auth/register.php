<?php
require_once __DIR__ . '/../includes/functions.php';

if ($u = current_user()) {
    redirect(home_for($u['user_type']));
}

$type = ($_GET['type'] ?? $_POST['user_type'] ?? 'hajj') === 'org' ? 'org' : 'hajj';
$data = ['full_name' => '', 'email' => '', 'phone' => '', 'nationality' => '',
         'org_name' => '', 'org_type' => 'charity', 'license_number' => '', 'address' => '', 'description' => ''];
$errors = [];

if (is_post()) {
    verify_csrf();
    foreach ($data as $key => $_) {
        $data[$key] = post($key);
    }
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    // التحقق من المدخلات على الخادم (خط الدفاع الحقيقي)
    if ($type === 'hajj' && mb_strlen($data['full_name']) < 3) $errors[] = 'الاسم يجب أن يكون 3 أحرف على الأقل.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL))   $errors[] = 'صيغة البريد الإلكتروني غير صحيحة.';
    if (!preg_match('/^[0-9+]{9,15}$/', $data['phone']))      $errors[] = 'رقم الجوال يجب أن يكون من 9 إلى 15 رقماً.';
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'كلمة المرور 8 أحرف على الأقل وتحتوي حروفاً وأرقاماً.';
    }
    if ($password !== $confirm)                               $errors[] = 'كلمتا المرور غير متطابقتين.';
    if ($type === 'org') {
        if (mb_strlen($data['org_name']) < 3)                 $errors[] = 'اكتب اسم الجهة.';
        if ($data['license_number'] === '')                   $errors[] = 'رقم الترخيص مطلوب.';
        if (!isset(ORG_TYPES[$data['org_type']]))             $errors[] = 'نوع الجهة غير صحيح.';
    }

    if (!$errors) {
        $check = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $check->execute([$data['email']]);
        if ($check->fetch()) {
            $errors[] = 'هذا البريد مسجل مسبقاً.';
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction(); // المستخدم والجهة ينحفظون مع بعض أو لا شيء
        try {
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, phone, nationality, password_hash, user_type)
                                   VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $type === 'org' ? $data['org_name'] : $data['full_name'],
                $data['email'], $data['phone'],
                $type === 'hajj' ? ($data['nationality'] ?: null) : null,
                password_hash($password, PASSWORD_DEFAULT), // تشفير bcrypt
                $type,
            ]);
            $userId = (int) $pdo->lastInsertId();

            if ($type === 'org') {
                $stmt = $pdo->prepare('INSERT INTO organizations (user_id, org_name, org_type, license_number, description, address, contact_phone)
                                       VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$userId, $data['org_name'], $data['org_type'], $data['license_number'],
                                $data['description'], $data['address'], $data['phone']]);
                // نبلغ كل المسؤولين بوجود جهة جديدة تنتظر الاعتماد
                foreach ($pdo->query("SELECT user_id FROM users WHERE user_type = 'admin'") as $admin) {
                    notify((int) $admin['user_id'], 'جهة جديدة تنتظر الاعتماد: ' . $data['org_name'], 'admin/organizations.php');
                }
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            error_log($ex->getMessage());
            $errors[] = 'حدث خطأ أثناء إنشاء الحساب، حاول مرة أخرى.';
        }

        if (!$errors) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            flash('success', $type === 'org'
                ? 'تم إنشاء حساب الجهة. يمكنك إضافة الخدمات بعد اعتماد الجهة من إدارة المنصة.'
                : 'تم إنشاء حسابك بنجاح. تصفح الخدمات واحجز ما تحتاجه.');
            redirect(home_for($type));
        }
    }
}

$pageTitle = 'إنشاء حساب';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-split auth-split-wide">
<section class="auth-form">
    <h1>إنشاء حساب</h1>
    <p class="muted">اختر نوع الحساب ثم أكمل بياناتك.</p>
    <div class="segmented" role="tablist">
        <a href="?type=hajj" role="tab" class="<?= $type === 'hajj' ? 'active' : '' ?>"><?= icon('user') ?> حاج</a>
        <a href="?type=org" role="tab" class="<?= $type === 'org' ? 'active' : '' ?>"><?= icon('building') ?> جهة غير ربحية</a>
    </div>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

    <form method="post" class="form" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="user_type" value="<?= $type ?>">

        <?php if ($type === 'org'): ?>
            <div class="grid-2">
                <label>اسم الجهة<input name="org_name" value="<?= e($data['org_name']) ?>" required minlength="3"></label>
                <label>نوع الجهة
                    <select name="org_type">
                        <?php foreach (ORG_TYPES as $k => $label): ?>
                            <option value="<?= $k ?>" <?= $data['org_type'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>رقم الترخيص<input name="license_number" value="<?= e($data['license_number']) ?>" required></label>
                <label>العنوان في مكة المكرمة<input name="address" value="<?= e($data['address']) ?>"></label>
            </div>
            <label>نبذة عن الجهة<textarea name="description" rows="3"><?= e($data['description']) ?></textarea></label>
        <?php else: ?>
            <div class="grid-2">
                <label>الاسم الكامل<input name="full_name" value="<?= e($data['full_name']) ?>" required minlength="3"></label>
                <label>الجنسية<input name="nationality" value="<?= e($data['nationality']) ?>" placeholder="مثال: مصري"></label>
            </div>
        <?php endif; ?>

        <div class="grid-2">
            <label>البريد الإلكتروني<input type="email" name="email" value="<?= e($data['email']) ?>" required></label>
            <label>رقم الجوال<input name="phone" value="<?= e($data['phone']) ?>" required pattern="[0-9+]{9,15}" placeholder="05xxxxxxxx"></label>
            <label>كلمة المرور<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label>تأكيد كلمة المرور<input type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></label>
        </div>
        <p class="hint">كلمة المرور 8 أحرف على الأقل وتحتوي حروفاً وأرقاماً.</p>
        <button class="btn btn-primary btn-block btn-lg" type="submit">إنشاء الحساب</button>
    </form>
    <p class="muted center">لديك حساب؟ <a href="<?= url('auth/login.php') ?>">سجّل الدخول</a></p>
</section>
<aside class="auth-aside" aria-hidden="true">
    <div class="auth-aside-inner">
        <?php if ($type === 'org'): ?>
            <h2>اوصل بخدماتك لمن يحتاجها</h2>
            <ul>
                <li><?= icon('check') ?> مراجعة طلب الجهة من إدارة المنصة</li>
                <li><?= icon('check') ?> أضف خدماتك وحدد المقاعد والمواعيد</li>
                <li><?= icon('check') ?> أدر طلبات الحجز من لوحة واحدة</li>
            </ul>
        <?php else: ?>
            <h2>حساب واحد لكل خدمات رحلتك</h2>
            <ul>
                <li><?= icon('check') ?> مجاني بالكامل</li>
                <li><?= icon('check') ?> احجز من أي جهاز</li>
                <li><?= icon('check') ?> تابع حالة كل طلب لحظة بلحظة</li>
            </ul>
        <?php endif; ?>
    </div>
</aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
