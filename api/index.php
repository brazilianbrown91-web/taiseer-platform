<?php
/**
 * نقطة الدخول على Vercel (موجّه الطلبات).
 * Vercel يشغّل PHP فقط من مجلد api، فكل طلب لصفحة .php يمر من هنا،
 * ونحن نحدد الملف المطلوب ونشغّله كما لو كان الطلب وصل له مباشرة.
 * في XAMPP على جهازك هذا الملف غير مستخدم.
 */
$root = realpath(__DIR__ . '/..');
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$path = ltrim($path, '/');
if ($path === '' || str_ends_with($path, '/')) {
    $path .= 'index.php';
}

// ملفات ثابتة (CSS/JS/صور) عند التشغيل المحلي بـ php -S
if (PHP_SAPI === 'cli-server' && !str_ends_with($path, '.php') && is_file($root . '/' . $path)) {
    return false;
}

$file = realpath($root . '/' . $path);
$blocked = ['api', 'config', 'includes', 'database', 'tests'];
$top = explode('/', $path)[0];

if ($file === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)
    || pathinfo($file, PATHINFO_EXTENSION) !== 'php' || in_array($top, $blocked, true)) {
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    exit('<!DOCTYPE html><html lang="ar" dir="rtl"><meta charset="UTF-8"><title>الصفحة غير موجودة</title>'
       . '<body style="font-family:Tahoma;text-align:center;padding:80px">'
       . '<h1>الصفحة غير موجودة</h1><p><a href="/">العودة إلى الرئيسية</a></p></body></html>');
}

// نجعل الصفحة تظن أنها استُدعيت مباشرة (تستخدمها القائمة لمعرفة الصفحة الحالية)
$_SERVER['SCRIPT_NAME'] = '/' . $path;
$_SERVER['PHP_SELF'] = '/' . $path;
$_SERVER['SCRIPT_FILENAME'] = $file;
chdir(dirname($file));
require $file;
