<?php
/**
 * صفحة 403: المستخدم مسجّل دخول لكن نوع حسابه لا يسمح بالصفحة.
 * نوضّح له الحساب الحالي ونعطيه طريقين: الرجوع للوحته أو الدخول بحساب آخر.
 */
$roleNames = ['hajj' => 'حاج', 'org' => 'جهة', 'admin' => 'مسؤول المنصة'];
$neededRole = $role;          // متغير من الدالة require_role
require __DIR__ . '/header.php';
?>
<section class="state-page">
    <span class="state-icon"><?= icon('shield') ?></span>
    <h1>هذه الصفحة مخصصة لحساب <?= e($roleNames[$neededRole] ?? '') ?></h1>
    <p class="muted">أنت مسجّل الدخول الآن بحساب <strong><?= e($roleNames[$user['user_type']] ?? '') ?></strong>
        (<?= e($user['email']) ?>). لفتح الصفحة سجّل الدخول بحساب <?= e($roleNames[$neededRole] ?? '') ?>.</p>
    <div class="state-actions">
        <form method="post" action="<?= url('auth/logout.php') ?>" class="inline">
            <?= csrf_field() ?>
            <input type="hidden" name="switch" value="1">
            <button class="btn btn-primary" type="submit">الدخول بحساب آخر</button>
        </form>
        <a class="btn btn-ghost" href="<?= url(home_for($user['user_type'])) ?>">الرجوع إلى لوحتي</a>
    </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
