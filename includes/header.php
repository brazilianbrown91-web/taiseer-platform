<?php
/**
 * رأس الصفحة: يُضمَّن في أعلى كل صفحة.
 * قبل التضمين عرّف $pageTitle (عنوان الصفحة).
 */
$user = current_user();
$unread = $user ? unread_count((int) $user['user_id']) : 0;
$current = basename($_SERVER['SCRIPT_NAME']);
$script  = $_SERVER['SCRIPT_NAME'];
// الرابط يكون "نشط" إذا كان مسار الصفحة الحالية ينتهي بنفس المسار (وليس فقط نفس اسم الملف)
$navLink = function (string $path, string $label) use ($script): string {
    $active = str_ends_with($script, '/' . $path) ? ' class="active"' : '';
    return '<a href="' . url($path) . '"' . $active . '>' . $label . '</a>';
};
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(($pageTitle ?? '') ? $pageTitle . ' | ' . APP_NAME : APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Reem+Kufi:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="<?= url('index.php') ?>">
            <span class="brand-mark" aria-hidden="true"><span>ت</span></span>
            <span class="brand-text"><?= APP_NAME ?><small>لخدمات ضيوف الرحمن</small></span>
        </a>
        <button class="menu-toggle" type="button" aria-label="القائمة" data-menu-toggle><?= icon('menu') ?></button>
        <nav class="nav" data-menu>
            <?= $navLink('index.php', 'الرئيسية') ?>
            <?= $navLink('services.php', 'الخدمات') ?>
            <?php if (!$user): ?>
                <?= $navLink('auth/login.php', 'تسجيل الدخول') ?>
                <a class="btn btn-primary btn-sm nav-cta" href="<?= url('auth/register.php') ?>">إنشاء حساب</a>
            <?php else: ?>
                <?php if ($user['user_type'] === 'hajj'): ?>
                    <?= $navLink('hajj/dashboard.php', 'لوحتي') ?>
                    <?= $navLink('hajj/bookings.php', 'حجوزاتي') ?>
                <?php elseif ($user['user_type'] === 'org'): ?>
                    <?= $navLink('organization/dashboard.php', 'لوحة الجهة') ?>
                    <?= $navLink('organization/services.php', 'خدماتنا') ?>
                    <?= $navLink('organization/bookings.php', 'طلبات الحجز') ?>
                    <?= $navLink('organization/profile.php', 'ملف الجهة') ?>
                <?php else: ?>
                    <?= $navLink('admin/dashboard.php', 'لوحة المسؤول') ?>
                    <?= $navLink('admin/organizations.php', 'الجهات') ?>
                    <?= $navLink('admin/users.php', 'المستخدمون') ?>
                    <?= $navLink('admin/services.php', 'كل الخدمات') ?>
                <?php endif; ?>
                <a href="<?= url('notifications.php') ?>" class="bell<?= $current === 'notifications.php' ? ' active' : '' ?>" title="الإشعارات" aria-label="الإشعارات">
                    <?= icon('bell') ?><?php if ($unread): ?><span class="bell-count"><?= $unread ?></span><?php endif; ?>
                </a>
                <span class="user-chip" title="<?= e($user['email']) ?>">
                    <span class="avatar"><?= e(mb_substr($user['full_name'], 0, 1)) ?></span>
                    <span class="user-name"><?= e(explode(' ', $user['full_name'])[0]) ?></span>
                </span>
                <form method="post" action="<?= url('auth/logout.php') ?>" class="inline">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-sm" type="submit" title="تسجيل الخروج"><?= icon('logout') ?> خروج</button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container page">
<?php foreach (take_flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endforeach; ?>
