<?php
require_once __DIR__ . '/../includes/functions.php';

// مسجّل دخول أصلاً → نوديه للوحته
if ($u = current_user()) {
    redirect(home_for($u['user_type']));
}

$email = '';
$error = '';

if (is_post()) {
    verify_csrf();
    $email = post('email');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT user_id, password_hash, user_type, is_active FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    // password_verify تقارن كلمة المرور المدخلة مع الـ hash المخزن
    if (!$row || !password_verify($password, $row['password_hash'])) {
        $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
    } elseif (!$row['is_active']) {
        $error = 'حسابك موقوف. تواصل مع إدارة المنصة.';
    } else {
        session_regenerate_id(true); // رقم جلسة جديد بعد الدخول (حماية من Session Fixation)
        $_SESSION['user_id'] = (int) $row['user_id'];
        $_SESSION['last_activity'] = time();
        flash('success', 'أهلاً بك في ' . APP_NAME);
        redirect(home_for($row['user_type']));
    }
}

$pageTitle = 'تسجيل الدخول';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-split">
    <section class="auth-form">
        <h1>تسجيل الدخول</h1>
        <p class="muted">ادخل ببريدك الإلكتروني وكلمة المرور لمتابعة حجوزاتك.</p>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="form" novalidate data-validate>
            <?= csrf_field() ?>
            <label>البريد الإلكتروني
                <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="email" placeholder="name@example.com">
            </label>
            <label>كلمة المرور
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button class="btn btn-primary btn-block btn-lg" type="submit">دخول</button>
        </form>
        <p class="muted center">ليس لديك حساب؟ <a href="<?= url('auth/register.php') ?>">أنشئ حساباً مجاناً</a></p>
        <details class="demo">
            <summary>حسابات تجريبية للعرض</summary>
            <table class="table small">
                <tr><th>النوع</th><th>البريد</th><th>كلمة المرور</th></tr>
                <tr><td>حاج</td><td>hajj@taiseer.test</td><td>hajj12345</td></tr>
                <tr><td>جهة</td><td>diyafa@taiseer.test</td><td>org12345</td></tr>
                <tr><td>مسؤول</td><td>admin@taiseer.test</td><td>admin123</td></tr>
            </table>
        </details>
    </section>
    <aside class="auth-aside" aria-hidden="true">
        <div class="auth-aside-inner">
            <h2>رحلتك أسهل حين تعرف أين تجد الخدمة</h2>
            <ul>
                <li><?= icon('check') ?> كل الخدمات المجانية في مكة في صفحة واحدة</li>
                <li><?= icon('check') ?> حجز فوري مع حفظ المقعد</li>
                <li><?= icon('check') ?> إشعار عند قبول الجهة لطلبك</li>
            </ul>
        </div>
    </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
