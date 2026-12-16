<?php
require_once __DIR__ . '/../includes/functions.php';

// الخروج عبر POST فقط ومع رمز CSRF، حتى لا يقدر موقع آخر يطلّع المستخدم برابط
if (!is_post()) {
    redirect('index.php');
}
verify_csrf();

$_SESSION = [];
session_destroy();
session_start();
flash(isset($_POST['switch']) ? 'info' : 'success',
      isset($_POST['switch']) ? 'تم تسجيل الخروج. سجّل الدخول بالحساب المطلوب.' : 'تم تسجيل الخروج.');
redirect('auth/login.php');
