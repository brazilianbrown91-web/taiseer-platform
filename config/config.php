<?php
/**
 * إعدادات المنصة العامة
 * عدّل بيانات قاعدة البيانات هنا فقط إذا اختلفت عن إعدادات XAMPP الافتراضية.
 */

// نوع قاعدة البيانات: mysql (XAMPP على جهازك) أو pgsql (النسخة المنشورة على Supabase)
define('DB_DRIVER', getenv('TAISEER_DB_DRIVER') ?: 'mysql');
define('DB_PORT', getenv('TAISEER_DB_PORT') ?: (DB_DRIVER === 'pgsql' ? '5432' : '3306'));
// في PostgreSQL نضع جداول المنصة في مخطط (schema) خاص بها
define('DB_SCHEMA', getenv('TAISEER_DB_SCHEMA') ?: 'taiseer');

// بيانات الاتصال بقاعدة البيانات (XAMPP: المستخدم root بدون كلمة مرور)
define('DB_HOST', getenv('TAISEER_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('TAISEER_DB_NAME') ?: 'taiseer');
define('DB_USER', getenv('TAISEER_DB_USER') ?: 'root');
define('DB_PASS', getenv('TAISEER_DB_PASS') !== false ? getenv('TAISEER_DB_PASS') : '');

// مسار الموقع داخل htdocs (المجلد اسمه taiseer → الرابط http://localhost/taiseer)
// على Vercel الموقع في جذر النطاق مباشرة، فلا نحتاج /taiseer
define('BASE_URL', getenv('TAISEER_BASE') !== false ? getenv('TAISEER_BASE') : (getenv('VERCEL') ? '' : '/taiseer'));

define('APP_NAME', 'منصة تيسير');

// أين تُحفظ الجلسات: files (الافتراضي في XAMPP) أو db (مطلوب على Vercel لأن كل طلب قد يعمل على خادم مختلف)
define('SESSION_DRIVER', getenv('TAISEER_SESSION_DRIVER') ?: 'files');

// مدة الجلسة: تنتهي بعد 30 دقيقة من آخر نشاط
define('SESSION_TIMEOUT', 30 * 60);

date_default_timezone_set('Asia/Riyadh');
